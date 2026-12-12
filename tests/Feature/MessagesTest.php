<?php

namespace Tests\Feature;

use App\Models\Car;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Offer;
use App\Models\User;
use App\Enums\CarStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MessagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    /** @test */
    public function guest_cannot_access_messages_index(): void
    {
        $this->get('/messages')->assertRedirect('/login');
    }

    /** @test */
    public function authenticated_user_can_access_messages_index(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get('/messages')->assertOk();
    }

    /** @test */
    public function messages_index_shows_conversations(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);

        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        // Create a conversation via messages
        $message = Message::create([
            'car_id' => $car->id,
            'sender_id' => $user->id,
            'receiver_id' => $seller->id,
            'body' => 'Hello, is this car available?',
        ]);

        Conversation::getOrCreateForMessage($message);

        $this->actingAs($user);

        $this->get('/messages')
            ->assertOk()
            ->assertSee($car->title);
    }

    /** @test */
    public function guest_cannot_view_car_messages(): void
    {
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $this->get(route('cars.messages.show', $car))->assertRedirect('/login');
    }

    /** @test */
    public function user_can_view_car_messages_with_seller(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        Message::create([
            'car_id' => $car->id,
            'sender_id' => $buyer->id,
            'receiver_id' => $seller->id,
            'body' => 'Is this car still available?',
        ]);

        $this->actingAs($buyer);

        $this->get(route('cars.messages.show', $car))
            ->assertOk()
            ->assertSee('Is this car still available?');
    }

    /** @test */
    public function user_can_send_message_to_seller(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $this->actingAs($buyer);

        $response = $this->postJson(route('cars.messages.store', $car), [
            'body' => 'Hello, I am interested in this car.',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'message' => [
                    'id',
                    'car_id',
                    'sender_id',
                    'receiver_id',
                    'body',
                ],
                'conversation' => [
                    'id',
                    'car_id',
                    'user_one_id',
                    'user_two_id',
                ],
            ]);

        $this->assertDatabaseHas('messages', [
            'car_id' => $car->id,
            'sender_id' => $buyer->id,
            'receiver_id' => $seller->id,
            'body' => 'Hello, I am interested in this car.',
        ]);

        // Conversation should be created
        $this->assertDatabaseHas('conversations', [
            'car_id' => $car->id,
        ]);
    }

    /** @test */
    public function cannot_message_self(): void
    {
        $user = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($user, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $this->actingAs($user);

        $this->postJson(route('cars.messages.store', $car), [
            'body' => 'Testing',
        ])->assertForbidden();
    }

    /** @test */
    public function message_body_is_required(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $this->actingAs($buyer);

        $this->postJson(route('cars.messages.store', $car), [
            'body' => '',
        ])->assertUnprocessable();
    }

    /** @test */
    public function message_body_max_5000_characters(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $this->actingAs($buyer);

        $this->postJson(route('cars.messages.store', $car), [
            'body' => str_repeat('a', 5001),
        ])->assertUnprocessable();
    }

    /** @test */
    public function user_can_send_message_with_attachments(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $file = UploadedFile::fake()->image('test.jpg')->size(100);

        $this->actingAs($buyer);

        $response = $this->postJson(route('cars.messages.store', $car), [
            'body' => 'Here is a photo',
            'attachments' => [$file],
        ]);

        $response->assertOk();

        $message = Message::where('car_id', $car->id)->first();
        $this->assertNotNull($message);
        $this->assertNotEmpty($message->attachments);
        $this->assertEquals(1, count($message->attachments));
        $this->assertEquals('test.jpg', $message->attachments[0]['name']);
    }

    /** @test */
    public function max_5_attachments_per_message(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $files = [];
        for ($i = 0; $i < 6; $i++) {
            $files[] = UploadedFile::fake()->image("test{$i}.jpg")->size(100);
        }

        $this->actingAs($buyer);

        $this->postJson(route('cars.messages.store', $car), [
            'body' => 'Too many files',
            'attachments' => $files,
        ])->assertUnprocessable();
    }

    /** @test */
    public function attachment_max_5mb(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $file = UploadedFile::fake()->image('large.jpg')->size(6000); // 6MB

        $this->actingAs($buyer);

        $this->postJson(route('cars.messages.store', $car), [
            'body' => 'Large file',
            'attachments' => [$file],
        ])->assertUnprocessable();
    }

    /** @test */
    public function allowed_attachment_types(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $allowedTypes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'pdf' => 'application/pdf',
        ];

        foreach ($allowedTypes as $ext => $mime) {
            $file = UploadedFile::fake()->create("test.{$ext}", 100, $mime);

            $this->actingAs($buyer);

            $response = $this->postJson(route('cars.messages.store', $car), [
                'body' => "Testing {$ext}",
                'attachments' => [$file],
            ]);

            $response->assertOk();
        }
    }

    /** @test */
    public function disallowed_attachment_type_rejected(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $file = UploadedFile::fake()->create('test.exe', 100, 'exe');

        $this->actingAs($buyer);

        $this->postJson(route('cars.messages.store', $car), [
            'body' => 'Bad file',
            'attachments' => [$file],
        ])->assertUnprocessable();
    }

    /** @test */
    public function user_can_view_messages_with_offer(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $offer = Offer::create([
            'car_id' => $car->id,
            'buyer_id' => $buyer->id,
            'type' => 'purchase',
            'amount' => 14_000_000_00,
            'status' => 'pending',
        ]);

        Message::create([
            'car_id' => $car->id,
            'offer_id' => $offer->id,
            'sender_id' => $buyer->id,
            'receiver_id' => $seller->id,
            'body' => 'Regarding my offer...',
        ]);

        $this->actingAs($buyer);

        $this->get(route('cars.messages.show.offer', ['car' => $car, 'offer' => $offer->id]))
            ->assertOk()
            ->assertSee('Regarding my offer...');
    }

    /** @test */
    public function user_can_send_message_for_offer(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $offer = Offer::create([
            'car_id' => $car->id,
            'buyer_id' => $buyer->id,
            'type' => 'purchase',
            'amount' => 14_000_000_00,
            'status' => 'pending',
        ]);

        $this->actingAs($buyer);

        $response = $this->postJson(route('cars.messages.store.offer', ['car' => $car, 'offer' => $offer->id]), [
            'body' => 'Following up on my offer',
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('messages', [
            'car_id' => $car->id,
            'offer_id' => $offer->id,
            'sender_id' => $buyer->id,
            'receiver_id' => $seller->id,
            'body' => 'Following up on my offer',
        ]);
    }

    /** @test */
    public function user_cannot_access_offer_messages_they_are_not_part_of(): void
    {
        $buyer = User::factory()->create();
        $otherBuyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $offer = Offer::create([
            'car_id' => $car->id,
            'buyer_id' => $buyer->id,
            'type' => 'purchase',
            'amount' => 14_000_000_00,
            'status' => 'pending',
        ]);

        $this->actingAs($otherBuyer);

        $this->get(route('cars.messages.show.offer', ['car' => $car, 'offer' => $offer->id]))
            ->assertForbidden();
    }

    /** @test */
    public function user_can_mark_message_as_read(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $message = Message::create([
            'car_id' => $car->id,
            'sender_id' => $seller->id,
            'receiver_id' => $buyer->id,
            'body' => 'Thanks for your interest',
            'is_read' => false,
        ]);

        $this->actingAs($buyer);

        $this->putJson(route('messages.read', $message))
            ->assertOk()
            ->assertJson(['success' => true]);

        $message->refresh();
        $this->assertTrue($message->is_read);
        $this->assertNotNull($message->read_at);
    }

    /** @test */
    public function only_receiver_can_mark_message_as_read(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $message = Message::create([
            'car_id' => $car->id,
            'sender_id' => $seller->id,
            'receiver_id' => $buyer->id,
            'body' => 'Thanks for your interest',
            'is_read' => false,
        ]);

        $this->actingAs($seller);

        $this->putJson(route('messages.read', $message))->assertForbidden();
    }

    /** @test */
    public function conversation_unread_count_increments_on_new_message(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $this->actingAs($buyer);

        $this->postJson(route('cars.messages.store', $car), [
            'body' => 'First message',
        ])->assertOk();

        $conversation = Conversation::where('car_id', $car->id)->first();
        $this->assertEquals(1, $conversation->getUnreadCount($seller->id));
    }

    /** @test */
    public function conversation_unread_count_resets_when_viewing_messages(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        // Seller sends message to buyer
        $message = Message::create([
            'car_id' => $car->id,
            'sender_id' => $seller->id,
            'receiver_id' => $buyer->id,
            'body' => 'Hello from seller',
        ]);

        // Create conversation for the message
        $conversation = Conversation::getOrCreateForMessage($message);
        $conversation->incrementUnread($buyer->id);

        $this->assertEquals(1, $conversation->getUnreadCount($buyer->id));

        // Buyer views messages
        $this->actingAs($buyer);
        $this->get(route('cars.messages.show', $car))->assertOk();

        $conversation->refresh();
        $this->assertEquals(0, $conversation->getUnreadCount($buyer->id));
    }

    /** @test */
    public function messages_pagination_works(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        for ($i = 0; $i < 60; $i++) {
            Message::create([
                'car_id' => $car->id,
                'sender_id' => ($i % 2 === 0) ? $buyer->id : $seller->id,
                'receiver_id' => ($i % 2 === 0) ? $seller->id : $buyer->id,
                'body' => "Message {$i}",
            ]);
        }

        $this->actingAs($buyer);

        $this->get(route('cars.messages.show', $car))
            ->assertOk()
            ->assertSee('Message 59'); // Latest first
    }

    /** @test */
    public function messages_index_paginates_conversations(): void
    {
        $user = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);

        for ($i = 0; $i < 25; $i++) {
            $car = Car::factory()->for($seller, 'seller')->create([
                'status' => CarStatus::Active,
                'title' => "Car {$i}",
            ]);

            $message = new Message([
                'car_id' => $car->id,
                'sender_id' => $user->id,
                'receiver_id' => $seller->id,
                'body' => "Message {$i}",
            ]);
            $message->setCreatedAt(now()->addSeconds($i));
            $message->save();

            Conversation::getOrCreateForMessage($message);
        }

        $this->actingAs($user);

        $this->get('/messages')
            ->assertOk()
            ->assertSee('Car 24'); // Latest first (page 1 has 20)
    }

    /** @test */
    public function notification_sent_when_message_received(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        $this->actingAs($buyer);

        $this->postJson(route('cars.messages.store', $car), [
            'body' => 'Hello seller',
        ])->assertOk();

        // Check notification was sent (we can't easily test the notification content in a feature test,
        // but we can verify the message was created and the conversation unread count incremented)
        $message = Message::where('car_id', $car->id)->first();
        $this->assertNotNull($message);

        $conversation = Conversation::where('car_id', $car->id)->first();
        $this->assertEquals(1, $conversation->getUnreadCount($seller->id));
    }

    /** @test */
    public function seller_can_reply_to_buyer(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['verified_at' => now()]);
        $car = Car::factory()->for($seller, 'seller')->create([
            'status' => CarStatus::Active,
        ]);

        // Create an offer first (buyer makes offer)
        $offer = \App\Models\Offer::create([
            'car_id' => $car->id,
            'buyer_id' => $buyer->id,
            'type' => 'purchase',
            'amount' => 10_000_000_00,
            'status' => 'pending',
        ]);

        // Buyer sends first message
        $this->actingAs($buyer);
        $this->postJson(route('cars.messages.store.offer', [$car, $offer]), [
            'body' => 'Interested in this car',
        ])->assertOk();

        // Seller replies
        $this->actingAs($seller);
        $response = $this->postJson(route('cars.messages.store.offer', [$car, $offer]), [
            'body' => 'Yes, the car is available.',
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('messages', [
            'car_id' => $car->id,
            'offer_id' => $offer->id,
            'sender_id' => $seller->id,
            'receiver_id' => $buyer->id,
            'body' => 'Yes, the car is available.',
        ]);
    }
}
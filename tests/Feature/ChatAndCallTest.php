<?php

namespace Tests\Feature;

use App\Enums\CarStatus;
use App\Models\Car;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\SellerApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Buyer ⇄ seller chat threads, live updates and calling the seller. */
class ChatAndCallTest extends TestCase
{
    use RefreshDatabase;

    private function car(array $sellerAttrs = []): Car
    {
        $seller = User::factory()->create(array_merge(['name' => 'Lekki Auto Hub', 'phone' => '0803 111 2222'], $sellerAttrs));
        $seller->forceFill(['verified_at' => now()])->save();

        return Car::factory()->create(['user_id' => $seller->id, 'status' => CarStatus::Active]);
    }

    private function say(User $from, Car $car, string $body, array $extra = []): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($from)->postJson(route('cars.messages.store', ['car' => $car] + $extra), ['body' => $body]);
    }

    public function test_each_buyer_gets_their_own_thread_and_the_seller_can_reply(): void
    {
        $car = $this->car();
        $ada = User::factory()->create(['name' => 'Ada']);
        $bola = User::factory()->create(['name' => 'Bola']);

        $this->say($ada, $car, 'Ada asks: is it still available?')->assertOk();
        $this->say($bola, $car, 'Bola asks: last price?')->assertOk();

        // The seller replies to Ada only (this used to fail with "You cannot message yourself").
        $this->say($car->seller, $car, 'Yes Ada, still available.', ['with' => $ada->id])->assertOk();

        $this->actingAs($car->seller)->get(route('cars.messages.show', ['car' => $car, 'with' => $ada->id]))
            ->assertOk()->assertSee('Ada asks')->assertSee('Yes Ada')->assertDontSee('Bola asks');

        $this->actingAs($bola)->get(route('cars.messages.show', $car))
            ->assertOk()->assertSee('Bola asks')->assertDontSee('Ada asks')->assertDontSee('Yes Ada');

        $this->assertSame($ada->id, Message::where('body', 'Yes Ada, still available.')->value('receiver_id'));
    }

    public function test_seller_needs_an_existing_buyer_thread(): void
    {
        $car = $this->car();
        $stranger = User::factory()->create();

        $this->actingAs($car->seller)->get(route('cars.messages.show', $car))->assertRedirect(route('messages.index'));
        $this->say($car->seller, $car, 'Hi')->assertForbidden();
        $this->say($car->seller, $car, 'Unsolicited', ['with' => $stranger->id])->assertForbidden();
    }

    public function test_polling_returns_only_new_messages_in_my_thread_and_marks_them_read(): void
    {
        $car = $this->car();
        $buyer = User::factory()->create();
        $other = User::factory()->create();

        $first = $this->say($buyer, $car, 'First')->json('message.id');
        $this->say($other, $car, 'Someone else entirely');
        $this->say($car->seller, $car, 'Reply one', ['with' => $buyer->id]);
        $this->say($car->seller, $car, 'Reply two', ['with' => $buyer->id]);

        $json = $this->actingAs($buyer)->getJson(route('cars.messages.poll', ['car' => $car, 'after' => $first]))->assertOk()->json();

        $this->assertStringContainsString('Reply one', $json['html']);
        $this->assertStringContainsString('Reply two', $json['html']);
        $this->assertStringNotContainsString('First', $json['html']);
        $this->assertStringNotContainsString('Someone else', $json['html']);
        $this->assertSame(0, Message::where('receiver_id', $buyer->id)->where('is_read', false)->count());

        // The seller's poll reports which of their messages the buyer has read.
        $read = $this->actingAs($car->seller)->getJson(route('cars.messages.poll', ['car' => $car, 'with' => $buyer->id, 'after' => 999999]))->json('read_ids');
        $this->assertCount(2, $read);
    }

    public function test_sending_returns_html_for_instant_display_and_the_page_has_a_working_form(): void
    {
        $car = $this->car();
        $buyer = User::factory()->create();

        $html = $this->say($buyer, $car, 'Hello <b>there</b>')->assertOk()->json('html');
        $this->assertStringContainsString('Hello &lt;b&gt;there&lt;/b&gt;', $html, 'message text is escaped');

        $this->actingAs($buyer)->get(route('cars.messages.show', $car))->assertOk()
            ->assertSee('name="body"', false)
            ->assertSee('data-test="chat-form"', false)
            ->assertSee('Seller: Lekki Auto Hub');
    }

    public function test_inbox_and_notifications_link_sellers_to_the_right_buyer(): void
    {
        $car = $this->car();
        $buyer = User::factory()->create();
        $this->say($buyer, $car, 'Interested');

        $expected = route('cars.messages.show', ['car' => $car, 'with' => $buyer->id]);
        $this->assertSame($expected, Conversation::sole()->url($car->user_id));
        $this->assertSame(route('cars.messages.show', $car), Conversation::sole()->url($buyer->id));
        $this->assertSame(route('cars.messages.show', ['car' => $car, 'with' => $buyer->id], false), $car->seller->notifications()->sole()->data['url']);

        $this->actingAs($car->seller)->get(route('messages.index'))->assertOk()->assertSee($expected, false);
    }

    public function test_phone_number_is_revealed_on_request_not_printed_in_the_page(): void
    {
        $car = $this->car();

        $page = $this->get(route('cars.show', $car))->assertOk();
        $page->assertSee('data-test="show-phone"', false)->assertDontSee('0803 111 2222')->assertDontSee('08031112222');

        $this->getJson(route('cars.phone', $car))->assertOk()
            ->assertJson(['phone' => '0803 111 2222', 'tel' => 'tel:08031112222']);

        // The owner doesn't get a call button for their own car.
        $this->actingAs($car->seller)->get(route('cars.show', $car))->assertDontSee('data-test="show-phone"', false);
    }

    public function test_phone_is_hidden_for_hidden_cars_suspended_sellers_and_missing_numbers(): void
    {
        $pending = $this->car();
        $pending->forceFill(['status' => CarStatus::Pending])->save();
        $this->getJson(route('cars.phone', $pending))->assertNotFound();

        $suspended = $this->car();
        $suspended->seller->forceFill(['suspended_at' => now()])->save();
        $this->getJson(route('cars.phone', $suspended))->assertNotFound();

        $noPhone = $this->car(['phone' => null, 'whatsapp' => null]);
        $this->getJson(route('cars.phone', $noPhone))->assertNotFound();
        $this->get(route('cars.show', $noPhone))->assertDontSee('data-test="show-phone"', false);
    }

    public function test_dealers_are_labelled_as_dealers(): void
    {
        $car = $this->car();
        $app = new SellerApplication(['phone' => '0803', 'seller_type' => 'dealer', 'state' => 'Lagos', 'city' => 'Lekki', 'business_name' => 'Hub Ltd']);
        $app->user()->associate($car->seller);
        $app->status = SellerApplication::APPROVED;
        $app->save();

        $this->get(route('cars.show', $car))->assertSeeHtml('data-test="seller-kind">Dealer<')->assertSee('View all listings from this dealer');
    }
}

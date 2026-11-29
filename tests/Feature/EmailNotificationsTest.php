<?php

namespace Tests\Feature;

use App\Enums\CarStatus;
use App\Models\Car;
use App\Models\User;
use App\Notifications\FeaturedReviewed;
use App\Notifications\ListingReviewed;
use App\Notifications\MessageReceived;
use App\Notifications\OfferReceived;
use App\Notifications\OfferResponded;
use App\Notifications\SellerApplicationReviewed;
use App\Notifications\SellerVerificationRevoked;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Livewire\Volt\Volt;
use Tests\TestCase;

class EmailNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_sends_a_verification_email(): void
    {
        Notification::fake();

        Volt::test('auth.register')
            ->set('name', 'New Buyer')->set('email', 'new@example.com')
            ->set('password', 'password')->set('password_confirmation', 'password')
            ->call('register');

        Notification::assertSentTo(User::where('email', 'new@example.com')->sole(), VerifyEmail::class);
    }

    public function test_unverified_users_must_confirm_email_before_selling_offering_messaging_or_reporting(): void
    {
        $car = Car::factory()->create(['status' => CarStatus::Active]);
        $user = User::factory()->unverified()->create();
        $this->actingAs($user);

        $this->get(route('sell.start'))->assertRedirect(route('verification.notice'));
        $this->get(route('messages.index'))->assertRedirect(route('verification.notice'));
        $this->postJson(route('cars.offers.store', $car), [])->assertForbidden();
        $this->postJson(route('cars.messages.store', $car), ['body' => 'hi'])->assertForbidden();
        $this->post(route('reports.store'), [])->assertRedirect(route('verification.notice'));

        // Browsing and saving still work.
        $this->get(route('cars.show', $car))->assertOk();
        $this->get(route('settings.profile'))->assertOk();
    }

    /** @return array<string, array{0: class-string}> */
    public static function emailedNotifications(): array
    {
        return collect([ListingReviewed::class, OfferReceived::class, OfferResponded::class, SellerApplicationReviewed::class,
            SellerVerificationRevoked::class, FeaturedReviewed::class, MessageReceived::class])
            ->mapWithKeys(fn ($c) => [class_basename($c) => [$c]])->all();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('emailedNotifications')]
    public function test_notification_is_in_app_immediately_and_emailed_in_the_background(string $class): void
    {
        $this->assertTrue(is_subclass_of($class, ShouldQueue::class));
        $n = (new \ReflectionClass($class))->newInstanceWithoutConstructor();

        $this->assertSame(['database', 'mail'], $n->via(User::factory()->make()));
        $this->assertSame(['database'], $n->via(new User(['name' => 'No email'])));
        $this->assertSame(['database' => 'sync'], $n->viaConnections());
    }

    public function test_approving_a_listing_shows_in_app_now_and_queues_the_email(): void
    {
        config(['queue.default' => 'database']); // as in production (tests normally run jobs synchronously)
        $seller = User::factory()->create(['name' => 'Tunde']);
        $seller->forceFill(['verified_at' => now()])->save();
        $car = Car::factory()->create(['user_id' => $seller->id, 'status' => CarStatus::Pending, 'make' => 'Toyota', 'model' => 'Camry', 'year' => 2018, 'title' => null]);

        $this->actingAs(User::factory()->admin()->create());
        Volt::test('admin.listings')->call('approve', $car->id);

        // In-app: written straight away (no worker needed).
        $this->assertSame('listing_approved', $seller->notifications()->sole()->data['kind']);

        // Email: waiting in the queue for the scheduler's queue run.
        // (Approving also queues the car-alerts job on the "alerts" queue; the email is on the default queue.)
        $job = \Illuminate\Support\Facades\DB::table('jobs')->where('queue', 'default')->sole();
        $payload = unserialize(json_decode($job->payload, true)['data']['command']);
        $this->assertInstanceOf(SendQueuedNotifications::class, $payload);
        $this->assertSame(['mail'], $payload->channels);
        $this->assertInstanceOf(ListingReviewed::class, $payload->notification);
    }

    public function test_email_content_matches_the_in_app_notification(): void
    {
        $seller = User::factory()->create(['name' => 'Tunde']);
        $car = Car::factory()->create(['user_id' => $seller->id, 'make' => 'Toyota', 'model' => 'Camry', 'year' => 2018, 'title' => null]);

        $mail = (new ListingReviewed($car, false, 'Photos are blurry.'))->toMail($seller);

        $this->assertSame('Listing rejected · '.config('app.name'), $mail->subject);
        $this->assertSame('Hi Tunde,', $mail->greeting);
        $this->assertStringContainsString('Photos are blurry.', implode(' ', $mail->introLines));
        $this->assertSame(url(route('sell.edit', $car, absolute: false)), $mail->actionUrl);
    }

    public function test_scheduler_drains_the_queue_every_minute(): void
    {
        // Both the default queue (emails) and the alerts queue (saved-search car alerts) must be processed.
        $this->artisan('schedule:list')->expectsOutputToContain('queue:work --queue=default,alerts --stop-when-empty')->assertSuccessful();
    }
}

<?php

namespace Tests\Feature;

use App\Enums\CarStatus;
use App\Models\Car;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class AdminUsersTest extends TestCase
{
    use RefreshDatabase;

    private function seller(array $attrs = []): User
    {
        $u = User::factory()->create($attrs);
        $u->forceFill(['verified_at' => now()])->save();

        return $u;
    }

    public function test_only_admins(): void
    {
        $this->get('/admin/users')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin/users')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/admin/users')->assertOk();

        $this->actingAs(User::factory()->create());
        Volt::test('admin.users')->assertForbidden();
    }

    public function test_search_filters_and_shared_phone_flag(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $ada = $this->seller(['name' => 'Ada Okafor', 'email' => 'ada@example.com', 'phone' => '08030000001']);
        $twin = User::factory()->create(['name' => 'Second Account', 'phone' => '08030000001']);
        $bola = User::factory()->create(['name' => 'Bola Ade']);

        Volt::test('admin.users')
            ->assertSee(['Ada Okafor', 'Second Account', 'Bola Ade'])
            ->assertSeeHtml('data-test="shared-phone-'.$ada->id.'"')
            ->assertDontSeeHtml('data-test="shared-phone-'.$bola->id.'"')
            ->set('search', '0803000')->assertSee('Ada Okafor')->assertSee('Second Account')->assertDontSee('Bola Ade')
            ->set('search', '')->set('filter', 'sellers')->assertSee('Ada Okafor')->assertDontSee('Bola Ade')
            ->set('filter', 'nonsense')->assertSet('filter', 'all');
    }

    public function test_suspending_takes_down_listings_and_blocks_login(): void
    {
        $admin = User::factory()->admin()->create();
        $seller = $this->seller(['email' => 'bad@example.com']);
        $live = Car::factory()->create(['user_id' => $seller->id, 'status' => CarStatus::Active]);
        $pending = Car::factory()->create(['user_id' => $seller->id, 'status' => CarStatus::Pending]);
        $sold = Car::factory()->create(['user_id' => $seller->id, 'status' => CarStatus::Sold]);
        $this->actingAs($admin);

        Volt::test('admin.users')
            ->call('startSuspend', $seller->id)
            ->call('suspend')->assertHasErrors(['reason' => 'required'])
            ->set('reason', 'Asked buyers to pay outside AutoSwap.')
            ->call('suspend')->assertHasNoErrors()
            ->assertSee('is suspended. 2 listings taken down');

        $seller->refresh();
        $this->assertTrue($seller->isSuspended());
        $this->assertSame('Asked buyers to pay outside AutoSwap.', $seller->suspension_reason);
        $this->assertSame(CarStatus::Rejected, $live->fresh()->status);
        $this->assertSame(CarStatus::Rejected, $pending->fresh()->status);
        $this->assertSame(CarStatus::Sold, $sold->fresh()->status);

        // Can't log in, with a clear message.
        auth()->logout();
        Volt::test('auth.login')->set('email', 'bad@example.com')->set('password', 'password')->call('login')
            ->assertHasErrors('email')->assertSee('suspended');
        $this->assertGuest();
    }

    public function test_an_existing_session_is_ended_on_the_next_request(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/dashboard')->assertOk();

        $user->forceFill(['suspended_at' => now()])->save();

        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admins_and_self_cannot_be_suspended_and_unsuspend_works(): void
    {
        $admin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();
        $this->actingAs($admin);

        Volt::test('admin.users')->assertDontSeeHtml('data-test="suspend-'.$otherAdmin->id.'"')
            ->call('startSuspend', $otherAdmin->id)->set('reason', 'Trying anyway')->call('suspend')
            ->assertHasErrors('reason');
        $this->assertFalse($otherAdmin->fresh()->isSuspended());

        $user = User::factory()->create();
        $user->forceFill(['suspended_at' => now(), 'suspension_reason' => 'x'])->save();
        Volt::test('admin.users')->call('unsuspend', $user->id)->assertSee('can log in again');
        $this->assertFalse($user->fresh()->isSuspended());
    }

    public function test_detail_panel_shows_activity(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $seller = $this->seller(['name' => 'Detail Person']);
        Car::factory()->create(['user_id' => $seller->id, 'make' => 'Toyota', 'model' => 'Venza', 'year' => 2015, 'title' => null]);

        Volt::test('admin.users')->call('showUser', $seller->id)
            ->assertSee('Detail Person')->assertSee('2015 Toyota Venza')->assertSee('Offers made');
    }
}

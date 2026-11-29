<?php

namespace Tests\Feature;

use App\Models\AdminActivity;
use App\Models\Setting;
use App\Models\User;
use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Volt\Volt;
use Tests\TestCase;

class AdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    private const WIDGET = '<script data-test-widget>window.TAWK_TEST=1</script>';

    private function superAdmin(): User
    {
        $u = User::factory()->admin()->create();
        $u->forceFill(['role' => User::ROLE_SUPER_ADMIN])->save();

        return $u;
    }

    public function test_only_admins(): void
    {
        $this->get('/admin/settings')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin/settings')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/admin/settings')->assertOk()->assertSee('Site settings');
    }

    public function test_prices_and_contact_apply_site_wide_and_persist(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Volt::test('admin.settings')
            ->set('featured_price', '75000')->set('ad_cost_per_click', '150')
            ->set('support_email', 'help@autoswap.test')->set('support_phone', '0801 234 5678')
            ->set('whatsapp', '+234 801 234 5678')
            ->call('save')->assertHasNoErrors()->assertSee('Site settings updated');

        $this->assertSame(75000, config('autoswap.featured_price'));
        $this->assertSame(150.0, config('autoswap.ads.cost_per_click'));
        $this->assertSame('2348012345678', config('autoswap.whatsapp'), 'stored as digits only');
        $this->assertSame('settings.updated', AdminActivity::sole()->action);

        // Survives a fresh boot: config reset to defaults, then re-applied from the database.
        config(['autoswap.featured_price' => 50000]);
        Cache::flush();
        SiteSettings::apply();
        $this->assertSame(75000, config('autoswap.featured_price'));

        auth()->logout();
        $this->get('/')->assertSee('help@autoswap.test')->assertSee('tel:08012345678', false)->assertSeeHtml('data-test="whatsapp-float"');
    }

    public function test_validation(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Volt::test('admin.settings')
            ->set('featured_price', '-5')->set('deposit_percent', '150')->set('hero_interval', '1')
            ->set('support_email', 'not-an-email')->set('whatsapp', 'call me')
            ->call('save')
            ->assertHasErrors(['featured_price', 'deposit_percent', 'hero_interval', 'support_email', 'whatsapp']);

        $this->assertSame(0, Setting::count());
    }

    public function test_regular_admins_cannot_change_the_widget(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Volt::test('admin.settings')
            ->assertSeeHtml('data-test="widget-locked"')
            ->set('live_chat_enabled', true)->set('live_chat_code', self::WIDGET)
            ->call('save');

        $this->assertFalse((bool) config('autoswap.live_chat.enabled'));
        $this->assertNull(Setting::find('live_chat_code'));
    }

    public function test_widget_needs_code_to_be_turned_on(): void
    {
        $this->actingAs($this->superAdmin());

        Volt::test('admin.settings')->set('live_chat_enabled', true)->set('live_chat_code', '')
            ->call('save')->assertHasErrors('live_chat_code');
    }

    public function test_super_admin_widget_shows_on_public_pages_not_admin_and_optionally_account(): void
    {
        $admin = $this->superAdmin();
        $this->actingAs($admin);
        Volt::test('admin.settings')->set('live_chat_enabled', true)->set('live_chat_code', self::WIDGET)->call('save')->assertHasNoErrors();

        // The settings form shows the code escaped in its textarea; what matters is the live <script> isn't on the page.
        $this->get('/admin/settings')->assertDontSee(self::WIDGET, false);
        $this->get('/admin')->assertDontSee(self::WIDGET, false);
        $this->get('/dashboard')->assertDontSee(self::WIDGET, false);

        auth()->logout();
        $this->get('/')->assertSee(self::WIDGET, false);
        $this->get('/cars')->assertSee(self::WIDGET, false);

        // Account pages only when switched on.
        $this->actingAs($admin);
        Volt::test('admin.settings')->set('live_chat_on_account', true)->call('save');
        $this->get('/dashboard')->assertSee(self::WIDGET, false);
    }

    public function test_super_admin_command_and_seeded_admin(): void
    {
        $user = User::factory()->create(['email' => 'owner@autoswap.test']);

        $this->artisan('autoswap:super-admin', ['email' => 'owner@autoswap.test'])->assertSuccessful();
        $this->assertTrue($user->fresh()->isSuperAdmin());
        $this->artisan('autoswap:super-admin', ['email' => 'missing@autoswap.test'])->assertFailed();

        $this->seed(\Database\Seeders\AdminUserSeeder::class);
        $this->assertTrue(User::where('email', 'admin@example.com')->sole()->isSuperAdmin(), 'someone must be able to manage admins');
    }

    public function test_whatsapp_button_moves_left_when_live_chat_is_on(): void
    {
        SiteSettings::save(['whatsapp' => '2348012345678']);
        $this->get('/')->assertSee('fixed right-5 bottom-5', false);

        SiteSettings::save(['live_chat_enabled' => true, 'live_chat_code' => self::WIDGET]);
        $this->get('/')->assertSee('fixed left-5 bottom-5', false);
    }
}

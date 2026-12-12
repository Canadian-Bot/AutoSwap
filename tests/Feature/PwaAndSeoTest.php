<?php

namespace Tests\Feature;

use App\Enums\CarStatus;
use App\Models\Car;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PwaAndSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_is_valid_and_its_icons_exist(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('AutoSwap', $manifest['short_name']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('#047843', $manifest['theme_color']);
        $this->assertContains('maskable', array_column($manifest['icons'], 'purpose'));

        foreach ($manifest['icons'] as $icon) {
            $file = public_path(ltrim($icon['src'], '/'));
            $this->assertFileExists($file);
            [$w, $h] = getimagesize($file);
            $this->assertSame($icon['sizes'], "{$w}x{$h}");
        }
        $this->assertFileExists(public_path('icons/apple-touch-icon.png'));
    }

    public function test_every_page_links_the_manifest_and_theme_colour(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('<link rel="manifest" href="/manifest.webmanifest">', false)
            ->assertSee('<meta name="theme-color" content="#047843">', false)
            ->assertSee('/icons/apple-touch-icon.png', false);

        $this->actingAs(User::factory()->create())->get('/dashboard')->assertSee('/manifest.webmanifest', false);
    }

    public function test_service_worker_never_caches_private_or_dynamic_pages(): void
    {
        $sw = file_get_contents(public_path('sw.js'));

        $this->assertStringContainsString("const OFFLINE_URL = '/offline'", $sw);
        $this->assertStringContainsString("request.mode === 'navigate'", $sw);
        $this->assertStringContainsString("if (request.method !== 'GET') return;", $sw);
        foreach (['^\/admin', '^\/livewire', '^\/payment', '\/messages', '\/phone$'] as $private) {
            $this->assertStringContainsString($private, $sw, "{$private} must be excluded");
        }
    }

    public function test_offline_page_is_static_and_has_no_user_data(): void
    {
        $user = User::factory()->create(['name' => 'Private Person']);

        $this->actingAs($user)->get('/offline')->assertOk()->assertSee("You're offline", false)->assertDontSee('Private Person');
    }

    public function test_home_offers_installing_the_app(): void
    {
        $this->get('/')->assertSee('x-data="pwaInstall()"', false)
            ->assertSee('data-test="install-app"', false)
            ->assertSee('data-test="ios-install-steps"', false);
    }

    public function test_sitemap_lists_public_cars_and_guides_only(): void
    {
        Cache::flush();
        $live = Car::factory()->create(['status' => CarStatus::Active]);
        $reserved = Car::factory()->create(['status' => CarStatus::Reserved]);
        $pending = Car::factory()->create(['status' => CarStatus::Pending]);
        $sold = Car::factory()->create(['status' => CarStatus::Sold]);

        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml, 'valid XML');

        $locs = collect();
        foreach ($xml->url as $u) {
            $locs->push((string) $u->loc);
        }
        $this->assertTrue($locs->contains(route('home')));
        $this->assertTrue($locs->contains(route('cars.index')));
        $this->assertTrue($locs->contains(route('cars.show', $live)));
        $this->assertTrue($locs->contains(route('cars.show', $reserved)));
        $this->assertFalse($locs->contains(route('cars.show', $pending)));
        $this->assertFalse($locs->contains(route('cars.show', $sold)));
    }

    public function test_robots_blocks_private_areas_and_points_to_the_sitemap(): void
    {
        $this->get('/robots.txt')->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Disallow: /admin')
            ->assertSee('Disallow: /messages')
            ->assertSee('Sitemap: '.route('sitemap'));
    }
}

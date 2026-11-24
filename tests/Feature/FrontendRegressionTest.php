<?php

namespace Tests\Feature;

use App\Enums\CarCondition;
use App\Models\Car;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Server-side guards for fixes found in real-browser testing (the browser behaviour itself is
 * checked with Playwright; these tests keep the markup from regressing).
 */
class FrontendRegressionTest extends TestCase
{
    use RefreshDatabase;

    /** Alpine x-data components used by the public pages and where they are rendered. */
    private const COMPONENTS = ['carGallery', 'offerForm', 'swapForm', 'payForm', 'loanMini', 'heroSearch', 'loanCalculator'];

    private function car(): Car
    {
        return Car::factory()->create([
            'make' => 'Toyota', 'model' => 'Camry', 'year' => 2020, 'title' => null,
            'price' => 2_150_000_000, 'condition' => CarCondition::ForeignUsed, 'open_to_swap' => true,
        ]);
    }

    public function test_alpine_components_come_from_the_vite_bundle_not_inline_scripts(): void
    {
        // Inline <script> registrations on alpine:init run too late after a wire:navigate visit.
        $car = $this->car();
        $pages = [
            $this->actingAs(User::factory()->create())->get(route('cars.show', $car))->assertOk()->getContent(),
            $this->get(route('home'))->assertOk()->getContent(),
            $this->get(route('cars.index'))->assertOk()->getContent(),
        ];

        foreach ($pages as $html) {
            $this->assertStringNotContainsString('Alpine.data(', $html);
            $this->assertStringNotContainsString('window.autoswapHeroSlider =', $html);
            $this->assertMatchesRegularExpression('#<script type="module" src="[^"]*/build/assets/app-[^"]+\.js"#', $html);
        }

        $bundle = file_get_contents(resource_path('js/alpine-components.js'));
        foreach (self::COMPONENTS as $name) {
            $this->assertStringContainsString("Alpine.data('{$name}'", $bundle);
        }
        $app = file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString('window.autoswapHeroSlider = heroSlider', $app);
        $this->assertStringContainsString("addEventListener('alpine:init'", $app);
    }

    public function test_copy_link_handler_is_a_valid_alpine_expression(): void
    {
        // A bare `try { … }` in x-on:click throws "Unexpected token 'try'" in Alpine.
        $html = $this->actingAs(User::factory()->create())->get(route('cars.show', $this->car()))->getContent();

        $this->assertStringNotContainsString('x-on:click="try {', $html);
        $this->assertStringContainsString('x-on:click="(async () => { try {', $html);
    }

    public function test_mobile_filter_panel_open_class_overrides_the_off_screen_translate(): void
    {
        // max-lg:!translate-x-0 lost to max-lg:translate-x-full (both set --tw-translate-x).
        $this->get(route('cars.index'))->assertOk()
            ->assertSee("max-lg:!translate-none", false)
            ->assertDontSee('max-lg:!translate-x-0', false);
    }

    public function test_header_dashboard_button_is_icon_only_on_phones(): void
    {
        $this->actingAs(User::factory()->create())->get(route('home'))->assertOk()
            ->assertSee('data-test="header-dashboard-icon"', false)
            ->assertSee('<span class="hidden sm:inline-flex">', false);
    }
}

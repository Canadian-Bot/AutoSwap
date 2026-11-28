<?php

namespace Tests\Feature;

use App\Models\AdCampaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class AdminAdCampaignsTest extends TestCase
{
    use RefreshDatabase;

    private function campaign(string $status = AdCampaign::STATUS_PENDING, bool $paid = true, string $title = 'Lagos Tokunbo deals'): AdCampaign
    {
        $c = new AdCampaign([
            'user_id' => User::factory()->create()->id, 'title' => $title, 'placement' => AdCampaign::PLACEMENT_BROWSE_TOP,
            'budget' => 20000, 'starts_at' => now(), 'ends_at' => now()->addDays(7), 'paid_at' => $paid ? now() : null,
        ]);
        $c->status = $status;
        $c->save();

        return $c;
    }

    public function test_page_loads_and_only_admins_can_use_it(): void
    {
        $this->campaign();

        $this->get('/admin/ad-campaigns')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin/ad-campaigns')->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())->get('/admin/ad-campaigns')
            ->assertOk()->assertSee('Lagos Tokunbo deals');
    }

    public function test_admin_approves_a_paid_campaign(): void
    {
        $admin = User::factory()->admin()->create();
        $campaign = $this->campaign();
        $this->actingAs($admin);

        Volt::test('admin.ad-campaigns')->call('approve', $campaign->id)->assertSee('is now live');

        $campaign->refresh();
        $this->assertSame(AdCampaign::STATUS_ACTIVE, $campaign->status);
        $this->assertSame($admin->id, $campaign->approved_by);
        $this->assertNotNull($campaign->approved_at);
    }

    public function test_unpaid_campaigns_cannot_be_approved(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $campaign = $this->campaign(paid: false);

        Volt::test('admin.ad-campaigns')
            ->assertSeeHtml('data-test="unpaid-'.$campaign->id.'"')
            ->call('approve', $campaign->id)
            ->assertSee("hasn't been paid for yet");

        $this->assertSame(AdCampaign::STATUS_PENDING, $campaign->fresh()->status);
    }

    public function test_reject_requires_a_reason(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $campaign = $this->campaign();

        Volt::test('admin.ad-campaigns')
            ->call('startReject', $campaign->id)
            ->call('reject')
            ->assertHasErrors(['reason' => 'required'])
            ->set('reason', 'Image shows a phone number.')
            ->call('reject')
            ->assertHasNoErrors();

        $campaign->refresh();
        $this->assertSame(AdCampaign::STATUS_REJECTED, $campaign->status);
        $this->assertSame('Image shows a phone number.', $campaign->rejection_reason);
    }

    public function test_pause_resume_and_filters(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $active = $this->campaign(AdCampaign::STATUS_ACTIVE, title: 'Running ad');
        $this->campaign(title: 'Waiting ad');

        $component = Volt::test('admin.ad-campaigns')
            ->assertSee('Waiting ad')->assertDontSee('Running ad')
            ->set('filter', 'active')->assertSee('Running ad')->assertDontSee('Waiting ad');

        $component->call('pause', $active->id);
        $this->assertSame(AdCampaign::STATUS_PAUSED, $active->fresh()->status);

        $component->call('resume', $active->id);
        $this->assertSame(AdCampaign::STATUS_ACTIVE, $active->fresh()->status);

        $component->set('filter', 'nonsense')->assertSet('filter', 'pending');
    }

    public function test_currently_running_scope_respects_dates_and_budgets(): void
    {
        $make = function (array $attrs) {
            $c = $this->campaign(AdCampaign::STATUS_ACTIVE, title: $attrs['title']);
            $c->forceFill(array_merge(['starts_at' => now()->subDays(2), 'ends_at' => now()->addDays(5), 'budget' => 1000, 'daily_budget' => 0, 'spent' => 0], $attrs))->save();

            return $c;
        };

        $make(['title' => 'running']);
        $make(['title' => 'spent out', 'spent' => 1000]);
        $make(['title' => 'not started', 'starts_at' => now()->addDay()]);
        $make(['title' => 'ended', 'ends_at' => now()->subDay()]);
        $make(['title' => 'daily ok', 'daily_budget' => 100, 'spent' => 250]);       // 3 days run → cap 300
        $make(['title' => 'daily over', 'daily_budget' => 100, 'spent' => 300]);
        $this->campaign(AdCampaign::STATUS_PAUSED, title: 'paused');

        $this->assertEqualsCanonicalizing(['running', 'daily ok'], AdCampaign::currentlyRunning()->pluck('title')->all());
    }

    public function test_non_admin_cannot_call_actions(): void
    {
        $campaign = $this->campaign();
        $this->actingAs(User::factory()->create());

        Volt::test('admin.ad-campaigns')->assertForbidden();
        $this->assertSame(AdCampaign::STATUS_PENDING, $campaign->fresh()->status);
    }
}

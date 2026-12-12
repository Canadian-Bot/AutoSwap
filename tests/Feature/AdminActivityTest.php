<?php

namespace Tests\Feature;

use App\Enums\CarStatus;
use App\Models\AdminActivity;
use App\Models\Car;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class AdminActivityTest extends TestCase
{
    use RefreshDatabase;

    private function pendingCar(): Car
    {
        $seller = User::factory()->create();
        $seller->forceFill(['verified_at' => now()])->save();

        return Car::factory()->create(['user_id' => $seller->id, 'status' => CarStatus::Pending]);
    }

    public function test_moderation_actions_are_logged_with_who_and_what(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Kemi Admin']);
        $this->actingAs($admin);
        $car = $this->pendingCar();

        Volt::test('admin.listings')->call('approve', $car->id);
        Volt::test('admin.listings')->call('startReject', $car->id)->set('reason', 'Photos are of a different car.')->call('reject');

        $target = User::factory()->create(['name' => 'Rule Breaker']);
        Volt::test('admin.users')->call('startSuspend', $target->id)->set('reason', 'Fake listings')->call('suspend');

        $entries = AdminActivity::orderBy('id')->get();
        $this->assertSame(['listing.approved', 'listing.rejected', 'user.suspended'], $entries->pluck('action')->all());
        $this->assertSame('Kemi Admin', $entries[0]->admin_name);
        $this->assertTrue($entries[0]->subject->is($car));
        $this->assertSame('Photos are of a different car.', $entries[1]->meta['reason']);
        $this->assertStringContainsString('Rule Breaker is suspended', $entries[2]->description);
    }

    public function test_report_actions_are_logged(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $car = $this->pendingCar();
        $report = new Report(['reason' => 'scam']);
        $report->reporter()->associate(User::factory()->create());
        $report->reportable()->associate($car);
        $report->status = Report::OPEN;
        $report->save();

        Volt::test('admin.reports')->call('start', $report->id, 'dismiss')->set('note', 'Checked, genuine seller.')->call('confirm');

        $entry = AdminActivity::sole();
        $this->assertSame('report.dismissed', $entry->action);
        $this->assertSame('Checked, genuine seller.', $entry->meta['note']);
    }

    public function test_activity_page_lists_and_filters(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Kemi Admin']);
        $this->actingAs($admin);
        \App\Support\AdminLog::record('listing.approved', null, 'Approved: 2018 Toyota Camry is now live.');
        \App\Support\AdminLog::record('user.suspended', null, 'Bad Actor is suspended. 2 listings taken down.');

        Volt::test('admin.activity')
            ->assertSee('Approved: 2018 Toyota Camry')->assertSee('Bad Actor is suspended')->assertSee('by Kemi Admin')
            ->set('group', 'user')->assertSee('Bad Actor')->assertDontSee('Toyota Camry')
            ->set('group', 'all')->set('search', 'Camry')->assertSee('Toyota Camry')->assertDontSee('Bad Actor')
            ->set('group', 'bogus')->assertSet('group', 'all');
    }

    public function test_only_admins(): void
    {
        $this->get('/admin/activity')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin/activity')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/admin/activity')->assertOk()->assertSee('Activity log');
    }
}

<?php

namespace Tests\Feature;

use App\Enums\CarStatus;
use App\Models\Car;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private function liveCar(): Car
    {
        $seller = User::factory()->create(['name' => 'Shady Seller']);
        $seller->forceFill(['verified_at' => now()])->save();

        return Car::factory()->create(['user_id' => $seller->id, 'status' => CarStatus::Active]);
    }

    private function report(Car|User $target, ?User $by = null, string $reason = 'scam'): Report
    {
        $r = new Report(['reason' => $reason, 'details' => 'Asked me to pay into a personal account.']);
        $r->reporter()->associate($by ?? User::factory()->create());
        $r->reportable()->associate($target);
        $r->status = Report::OPEN;
        $r->save();

        return $r;
    }

    public function test_car_page_shows_report_link_to_others_but_not_the_owner(): void
    {
        $car = $this->liveCar();

        $this->get(route('cars.show', $car))->assertSee('data-test="report-link-guest"', false);
        $this->actingAs(User::factory()->create())->get(route('cars.show', $car))->assertSee('data-test="report-link"', false)->assertSee('data-test="modal-report"', false);
        $this->actingAs($car->seller)->get(route('cars.show', $car))->assertDontSee('data-test="report-link"', false);
    }

    public function test_a_buyer_reports_a_listing_and_a_repeat_updates_it(): void
    {
        $car = $this->liveCar();
        $buyer = User::factory()->create();

        $this->actingAs($buyer)->from(route('cars.show', $car))
            ->post(route('reports.store'), ['target_type' => 'car', 'target_id' => $car->id, 'reason' => 'scam', 'details' => 'Wanted cash first'])
            ->assertRedirect(route('cars.show', $car))->assertSessionHas('report_status');

        $this->actingAs($buyer)->post(route('reports.store'), ['target_type' => 'car', 'target_id' => $car->id, 'reason' => 'wrong_info']);

        $report = Report::sole();
        $this->assertSame('wrong_info', $report->reason);
        $this->assertTrue($report->reportable->is($car));
        $this->assertTrue($report->reporter->is($buyer));
        $this->assertSame(Report::OPEN, $report->status);
    }

    public function test_report_validation_and_rules(): void
    {
        $car = $this->liveCar();

        $this->post(route('reports.store'), ['target_type' => 'car', 'target_id' => $car->id, 'reason' => 'scam'])->assertRedirect('/login');

        $buyer = User::factory()->create();
        $this->actingAs($buyer)->post(route('reports.store'), ['target_type' => 'car', 'target_id' => $car->id, 'reason' => 'other'])
            ->assertSessionHasErrors('details');
        $this->actingAs($buyer)->post(route('reports.store'), ['target_type' => 'car', 'target_id' => $car->id, 'reason' => 'nonsense'])
            ->assertSessionHasErrors('reason');
        $this->actingAs($buyer)->post(route('reports.store'), ['target_type' => 'listing', 'target_id' => $car->id, 'reason' => 'scam'])
            ->assertSessionHasErrors('target_type');

        // You can't report your own listing or yourself.
        $this->actingAs($car->seller)->post(route('reports.store'), ['target_type' => 'car', 'target_id' => $car->id, 'reason' => 'scam'])->assertForbidden();
        $this->actingAs($buyer)->post(route('reports.store'), ['target_type' => 'user', 'target_id' => $buyer->id, 'reason' => 'scam'])->assertForbidden();

        $this->assertSame(0, Report::count());
    }

    public function test_admin_queue_highlights_repeats_and_dismiss_closes_all_for_that_target(): void
    {
        $admin = User::factory()->admin()->create();
        $car = $this->liveCar();
        $first = $this->report($car);
        $this->report($car);
        $other = $this->report($this->liveCar());

        $this->actingAs($admin);
        Volt::test('admin.reports')
            ->assertSee($car->title)
            ->assertSeeHtml('data-test="repeat-'.$first->id.'"')
            ->call('start', $first->id, 'dismiss')
            ->call('confirm')
            ->assertSee('Dismissed. 2 reports closed.');

        $this->assertSame(0, $car->reports()->open()->count());
        $this->assertSame(Report::OPEN, $other->fresh()->status);
        $this->assertSame($admin->id, $first->fresh()->resolved_by);
        $this->assertSame(CarStatus::Active, $car->fresh()->status);
    }

    public function test_take_down_rejects_the_listing_with_the_reason(): void
    {
        $car = $this->liveCar();
        $report = $this->report($car);
        $this->actingAs(User::factory()->admin()->create());

        Volt::test('admin.reports')
            ->call('start', $report->id, 'takedown')
            ->call('confirm')->assertHasErrors(['note' => 'required'])
            ->set('note', 'Several buyers report this seller asks for payment outside AutoSwap.')
            ->call('confirm')->assertHasNoErrors();

        $car->refresh();
        $this->assertSame(CarStatus::Rejected, $car->status);
        $this->assertSame('Several buyers report this seller asks for payment outside AutoSwap.', $car->rejection_reason);
        $this->assertSame(Report::RESOLVED, $report->fresh()->status);
        $this->assertSame('listing_rejected', $car->seller->notifications()->sole()->data['kind']);
    }

    public function test_suspend_owner_from_a_report(): void
    {
        $car = $this->liveCar();
        $report = $this->report($car);
        $aboutPerson = $this->report($car->seller);
        $this->actingAs(User::factory()->admin()->create());

        Volt::test('admin.reports')
            ->call('start', $report->id, 'suspend')
            ->set('note', 'Confirmed scam.')
            ->call('confirm')->assertHasNoErrors()
            ->assertSee('Shady Seller is suspended. 1 listing taken down');

        $this->assertTrue($car->seller->fresh()->isSuspended());
        $this->assertSame(CarStatus::Rejected, $car->fresh()->status);
        $this->assertSame(Report::RESOLVED, $aboutPerson->fresh()->status);
    }

    public function test_non_admin_cannot_use_the_queue(): void
    {
        $report = $this->report($this->liveCar());
        $this->actingAs(User::factory()->create());

        Volt::test('admin.reports')->assertForbidden();
        $this->assertSame(Report::OPEN, $report->fresh()->status);
    }
}

<?php

namespace Tests\Feature;

use App\Enums\CarStatus;
use App\Models\AdCampaign;
use App\Models\Car;
use App\Models\Payment;
use App\Models\User;
use App\Services\Paystack;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class AdminPaymentsTest extends TestCase
{
    use RefreshDatabase;

    private function payment(string $type, string $status, int $kobo, string $ref, ?Car $car = null, ?User $user = null): Payment
    {
        $car ??= Car::factory()->create(['status' => CarStatus::Active]);
        $user ??= User::factory()->create();

        return Payment::create([
            'user_id' => $user->id, 'car_id' => $car->id, 'type' => $type, 'amount' => $kobo,
            'paystack_reference' => $ref, 'status' => $status, 'paid_at' => $status === 'success' ? now() : null,
        ]);
    }

    private function ad(string $ref, bool $paid, int $budget = 20000): AdCampaign
    {
        $c = new AdCampaign(['user_id' => User::factory()->create()->id, 'title' => 'Ad '.$ref, 'placement' => AdCampaign::PLACEMENT_BROWSE_TOP,
            'budget' => $budget, 'paystack_reference' => $ref, 'paid_at' => $paid ? now() : null]);
        $c->status = $paid ? AdCampaign::STATUS_PENDING : AdCampaign::STATUS_DRAFT;
        $c->save();

        return $c;
    }

    /** Paystack mock: verifyTransaction returns $status for any reference (amount defaults to a big number). */
    private function paystackSays(string $status, ?int $amount = null): void
    {
        $this->mock(Paystack::class, fn ($m) => $m->shouldReceive('verifyTransaction')->andReturn([
            'status' => true, 'message' => 'ok', 'data' => array_filter(['status' => $status, 'amount' => $amount], fn ($v) => $v !== null),
        ]));
    }

    public function test_only_admins(): void
    {
        $this->get('/admin/payments')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin/payments')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/admin/payments')->assertOk()->assertSee('Payments');
    }

    public function test_ledger_lists_all_sources_with_totals(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->payment('deposit', 'success', 200_000_00, 'DEP-1');
        $this->payment('featured', 'success', 50_000_00, 'FEAT-1');
        $this->payment('full', 'initialized', 900_000_00, 'FULL-OPEN');
        $this->payment('deposit', 'failed', 100_000_00, 'DEP-FAIL');
        $this->ad('AD-PAID', true, 30000);
        $this->ad('AD-OPEN', false);

        Volt::test('admin.payments')
            ->assertSee(['DEP-1', 'FEAT-1', 'FULL-OPEN', 'DEP-FAIL', 'AD-PAID', 'AD-OPEN'])
            ->assertSeeHtml('data-test="total-collected">₦280,000<')   // 200k + 50k + 30k
            ->assertSeeHtml('data-test="total-open">₦920,000<')        // 900k + 20k ad
            ->assertSeeHtml('data-test="total-failed">1<')
            ->assertSeeHtml('data-test="recheck-FULL-OPEN"')
            ->assertDontSeeHtml('data-test="recheck-DEP-1"');
    }

    public function test_filters_and_search(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $ada = User::factory()->create(['name' => 'Ada Okafor', 'email' => 'ada@example.com']);
        $this->payment('deposit', 'success', 100_00, 'DEP-ADA', user: $ada);
        $this->payment('featured', 'success', 100_00, 'FEAT-X');
        $this->ad('AD-X', true);
        $old = $this->payment('full', 'success', 100_00, 'FULL-OLD');
        $old->forceFill(['created_at' => now()->subDays(60)])->save();

        Volt::test('admin.payments')
            ->assertDontSee('FULL-OLD')                                  // default: last 30 days
            ->set('period', 'all')->assertSee('FULL-OLD')
            ->set('type', 'featured')->assertSee('FEAT-X')->assertDontSee('DEP-ADA')->assertDontSee('AD-X')
            ->set('type', 'ad')->assertSee('AD-X')->assertDontSee('FEAT-X')
            ->set('type', 'all')->set('search', 'ada@')->assertSee('DEP-ADA')->assertDontSee('FEAT-X')
            ->set('search', '')->set('status', 'success')->set('type', 'bogus')->assertSet('type', 'all');
    }

    public function test_csv_export(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->payment('deposit', 'success', 250_000_00, 'DEP-CSV');

        Volt::test('admin.payments')->call('export')->assertFileDownloaded('autoswap-payments-'.now()->format('Y-m-d').'.csv');
    }

    public function test_recheck_applies_a_successful_deposit(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $car = Car::factory()->create(['status' => CarStatus::Active]);
        $payment = $this->payment('deposit', 'initialized', 200_000_00, 'DEP-STUCK', $car);
        $this->paystackSays('success', 200_000_00);

        Volt::test('admin.payments')->call('recheck', 'payment', $payment->id)->assertSee('confirmed paid');

        $this->assertSame('success', $payment->fresh()->status);
        $this->assertSame(CarStatus::Reserved, $car->fresh()->status);
    }

    public function test_recheck_leaves_open_payments_alone_and_rejects_underpayment(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $payment = $this->payment('deposit', 'initialized', 200_000_00, 'DEP-WAIT');

        $this->paystackSays('ongoing');
        Volt::test('admin.payments')->call('recheck', 'payment', $payment->id)->assertSee('still open');
        $this->assertSame('initialized', $payment->fresh()->status);

        $this->paystackSays('success', 100_00); // ₦100 paid for a ₦200,000 deposit
        Volt::test('admin.payments')->call('recheck', 'payment', $payment->id);
        $this->assertSame('failed', $payment->fresh()->status);
        $this->assertSame(CarStatus::Active, $payment->car->fresh()->status);
    }

    public function test_recheck_confirms_an_unpaid_ad(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $campaign = $this->ad('AD-STUCK', false);
        $this->paystackSays('success');

        Volt::test('admin.payments')->call('recheck', 'ad', $campaign->id)->assertSee('confirmed paid');

        $campaign->refresh();
        $this->assertNotNull($campaign->paid_at);
        $this->assertSame(AdCampaign::STATUS_PENDING, $campaign->status);
    }

    public function test_non_admin_cannot_recheck(): void
    {
        $payment = $this->payment('deposit', 'initialized', 100_00, 'DEP-NOPE');
        $this->actingAs(User::factory()->create());

        Volt::test('admin.payments')->assertForbidden();
        $this->assertSame('initialized', $payment->fresh()->status);
    }
}

<?php

use App\Models\AdCampaign;
use App\Models\Payment;
use App\Services\PaymentFulfillment;
use App\Services\Paystack;
use App\Support\PaymentLedger;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

/** Admin: every Paystack transaction (car payments, featured boosts, ad campaigns) with totals, CSV export and re-check. */
new #[Layout('components.layouts.admin')] #[Title('Payments')] class extends Component {
    use WithPagination;

    #[Url] public string $type = 'all';
    #[Url] public string $status = 'all';
    #[Url] public string $period = '30';
    #[Url(as: 'q')] public string $search = '';

    public function boot(): void
    {
        abort_unless(Gate::allows('admin'), 403);
    }

    public function updated(string $property): void
    {
        // Unknown filter values (e.g. edited URLs) fall back to the defaults.
        $this->type = array_key_exists($this->type, PaymentLedger::TYPES) ? $this->type : 'all';
        $this->status = array_key_exists($this->status, PaymentLedger::STATUSES) ? $this->status : 'all';
        $this->period = array_key_exists($this->period, PaymentLedger::PERIODS) ? $this->period : '30';
        $this->resetPage();
    }

    private function filters(): array
    {
        return ['type' => $this->type, 'status' => $this->status, 'period' => $this->period, 'search' => $this->search];
    }

    public function with(): array
    {
        $filtered = PaymentLedger::filtered($this->filters());

        return [
            'rows' => (clone $filtered)->orderByDesc('tx.created_at')->orderByDesc('tx.id')->paginate(25),
            'totals' => PaymentLedger::totals($filtered),
        ];
    }

    /** Download the current filtered view as CSV. */
    public function export()
    {
        $rows = PaymentLedger::filtered($this->filters())->orderByDesc('tx.created_at')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Type', 'Status', 'Amount (NGN)', 'Reference', 'Payer', 'Email', 'Car', 'Paid at']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->created_at, PaymentLedger::typeLabel($r->type), $r->status, number_format($r->amount / 100, 2, '.', ''),
                    $r->reference, $r->user_name, $r->user_email, $r->car_title, $r->paid_at,
                ]);
            }
            fclose($out);
        }, 'autoswap-payments-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    /** Ask Paystack for the real status of an open transaction and apply it (same rules as callbacks/webhooks). */
    public function recheck(string $source, int $id, PaymentFulfillment $fulfillment, Paystack $paystack): void
    {
        if ($source === 'ad') {
            $campaign = AdCampaign::findOrFail($id);
            if ($campaign->paid_at || ! $campaign->paystack_reference) {
                return;
            }
            $result = $paystack->verifyTransaction($campaign->paystack_reference);
            if (! ($result['status'] ?? false)) {
                session()->flash('error', "Couldn't reach Paystack for {$campaign->paystack_reference}. Try again shortly.");

                return;
            }
            if (($result['data']['status'] ?? null) === 'success') {
                $campaign->forceFill(['paid_at' => now()] + ($campaign->status === AdCampaign::STATUS_DRAFT ? ['status' => AdCampaign::STATUS_PENDING] : []))->save();
                \App\Support\AdminLog::flash('payment.rechecked', $campaign, "{$campaign->paystack_reference}: confirmed paid. The campaign is now waiting for review.", ['outcome' => 'success']);
            } else {
                session()->flash('status', "{$campaign->paystack_reference}: Paystack says \"".($result['data']['status'] ?? 'unknown').'". Nothing changed.');
            }

            return;
        }

        $payment = Payment::findOrFail($id);
        if (! in_array($payment->status, ['initialized', 'pending'], true)) {
            return;
        }

        $outcome = $fulfillment->recheck($payment, $paystack);

        match ($outcome) {
            'success' => \App\Support\AdminLog::flash('payment.rechecked', $payment, "{$payment->paystack_reference}: confirmed paid and applied.", ['outcome' => 'success']),
            'error' => session()->flash('error', "Couldn't reach Paystack for {$payment->paystack_reference}. Try again shortly."),
            'pending' => session()->flash('status', "{$payment->paystack_reference}: still open on Paystack. Nothing changed."),
            default => \App\Support\AdminLog::flash('payment.rechecked', $payment, "{$payment->paystack_reference}: marked {$outcome}.", ['outcome' => $outcome]),
        };
    }
}; ?>

<div class="mx-auto w-full max-w-6xl space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <flux:heading size="xl" level="1">Payments</flux:heading>
            <flux:subheading>Every Paystack transaction: car deposits and purchases, featured boosts and ad campaigns.</flux:subheading>
        </div>
        <flux:button icon="arrow-down-tray" wire:click="export" data-test="export-csv">Export CSV</flux:button>
    </div>

    @if (session('status'))
        <flux:callout variant="success" icon="check-circle" :heading="session('status')" data-test="admin-flash" />
    @endif
    @if (session('error'))
        <flux:callout variant="danger" icon="exclamation-triangle" :heading="session('error')" role="alert" data-test="admin-error" />
    @endif

    {{-- Totals for the current filters --}}
    <div class="grid gap-4 sm:grid-cols-3">
        <flux:card class="p-5">
            <p class="text-sm text-zinc-500">Collected</p>
            <p class="mt-1 font-display text-2xl font-extrabold text-zinc-900 dark:text-white" data-test="total-collected">₦{{ number_format($totals['collected']) }}</p>
            <p class="mt-1 text-xs text-zinc-500">
                @foreach ($totals['by_type'] as $label => $amount)
                    {{ $label }} ₦{{ number_format($amount) }}{{ $loop->last ? '' : ' · ' }}
                @endforeach
            </p>
        </flux:card>
        <flux:card class="p-5">
            <p class="text-sm text-zinc-500">Open</p>
            <p class="mt-1 font-display text-2xl font-extrabold text-zinc-900 dark:text-white" data-test="total-open">₦{{ number_format($totals['open']) }}</p>
            <p class="mt-1 text-xs text-zinc-500">{{ $totals['open_count'] }} started but not confirmed. Use "Re-check" to ask Paystack.</p>
        </flux:card>
        <flux:card class="p-5">
            <p class="text-sm text-zinc-500">Failed / abandoned</p>
            <p class="mt-1 font-display text-2xl font-extrabold text-zinc-900 dark:text-white" data-test="total-failed">{{ $totals['failed_count'] }}</p>
            <p class="mt-1 text-xs text-zinc-500">{{ $totals['count'] }} transactions match these filters</p>
        </flux:card>
    </div>

    {{-- Filters --}}
    <div class="grid gap-3 sm:grid-cols-4">
        <flux:input wire:model.live.debounce.400ms="search" icon="magnifying-glass" placeholder="Reference, name, email or car" aria-label="Search payments" />
        <flux:select wire:model.live="type" aria-label="Type">
            @foreach (\App\Support\PaymentLedger::TYPES as $value => $label)
                <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
            @endforeach
        </flux:select>
        <flux:select wire:model.live="status" aria-label="Status">
            @foreach (\App\Support\PaymentLedger::STATUSES as $value => $label)
                <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
            @endforeach
        </flux:select>
        <flux:select wire:model.live="period" aria-label="Period">
            @foreach (\App\Support\PaymentLedger::PERIODS as $value => $label)
                <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    @if ($rows->isEmpty())
        <p class="rounded-2xl border border-dashed border-zinc-300 p-10 text-center text-sm text-zinc-500 dark:border-zinc-700" data-test="payments-empty">No transactions match these filters.</p>
    @else
        <div class="overflow-x-auto rounded-2xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
            <table class="w-full min-w-[48rem] text-left text-sm" data-test="payments-table">
                <thead class="border-b border-zinc-200 text-xs text-zinc-500 uppercase dark:border-zinc-700">
                    <tr>
                        <th class="px-4 py-3 font-medium">Date</th>
                        <th class="px-4 py-3 font-medium">Type</th>
                        <th class="px-4 py-3 font-medium">Payer</th>
                        <th class="px-4 py-3 font-medium">For</th>
                        <th class="px-4 py-3 text-right font-medium">Amount</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @foreach ($rows as $row)
                        @php [$badgeColor, $badgeLabel] = \App\Support\PaymentLedger::statusBadge($row->status); @endphp
                        <tr wire:key="tx-{{ $row->source }}-{{ $row->id }}" data-test="tx-{{ $row->reference }}">
                            <td class="px-4 py-3 whitespace-nowrap text-zinc-600 dark:text-zinc-400">{{ \Illuminate\Support\Carbon::parse($row->created_at)->format('j M Y, H:i') }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ \App\Support\PaymentLedger::typeLabel($row->type) }}</td>
                            <td class="px-4 py-3">
                                <span class="font-medium text-zinc-900 dark:text-white">{{ $row->user_name ?? 'Deleted user' }}</span><br>
                                <span class="text-xs text-zinc-500">{{ $row->user_email }}</span>
                            </td>
                            <td class="px-4 py-3">
                                @if ($row->car_slug)
                                    <a href="{{ route('cars.show', $row->car_slug) }}" target="_blank" class="text-brand-700 hover:underline dark:text-brand-400">{{ $row->car_title }}</a>
                                @elseif ($row->source === 'ad')
                                    <a href="{{ route('admin.ad-campaigns', ['status' => 'all']) }}" wire:navigate class="text-brand-700 hover:underline dark:text-brand-400">Ad campaign</a>
                                @else
                                    <span class="text-zinc-400">—</span>
                                @endif
                                <br><span class="font-mono text-xs text-zinc-500">{{ $row->reference }}</span>
                            </td>
                            <td class="px-4 py-3 text-right font-semibold whitespace-nowrap">₦{{ number_format($row->amount / 100) }}</td>
                            <td class="px-4 py-3"><flux:badge size="sm" :color="$badgeColor">{{ $badgeLabel }}</flux:badge></td>
                            <td class="px-4 py-3 text-right">
                                @if (in_array($row->status, ['initialized', 'pending'], true))
                                    <flux:button size="sm" variant="ghost" icon="arrow-path" wire:click="recheck('{{ $row->source }}', {{ $row->id }})" data-test="recheck-{{ $row->reference }}">Re-check</flux:button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $rows->links() }}
    @endif
</div>

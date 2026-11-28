@extends('layouts.app')

@section('title', $success ? 'Payment Successful' : 'Payment Failed')

@section('content')
<div class="min-h-screen flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-md">
        @if ($success)
            <div class="text-center">
                <div class="mx-auto size-16 rounded-full bg-green-100 flex items-center justify-center mb-6">
                    <svg class="size-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                </div>
                <flux:heading size="lg" class="mb-2">Payment Successful!</flux:heading>
                <flux:subheading class="mb-6">{{ $message }}</flux:subheading>

                <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-700 dark:bg-zinc-900 mb-6">
                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-zinc-600 dark:text-zinc-400">Reference</dt>
                            <dd class="font-mono text-zinc-900 dark:text-white">{{ $payment->paystack_reference }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-zinc-600 dark:text-zinc-400">Amount</dt>
                            <dd class="font-semibold text-zinc-900 dark:text-white"><x-naira :kobo="$payment->amount" /></dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-zinc-600 dark:text-zinc-400">Type</dt>
                            <dd class="text-zinc-900 dark:text-white">{{ $payment->getTypeLabel() }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-zinc-600 dark:text-zinc-400">Car</dt>
                            <dd class="text-zinc-900 dark:text-white">{{ $payment->car->title }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="flex flex-col gap-3">
                    <flux:button href="{{ route('cars.show', $payment->car) }}" variant="primary" icon="eye">
                        View Car
                    </flux:button>
                    <flux:button href="{{ route('dashboard') }}" variant="ghost" icon="home">
                        Back to Dashboard
                    </flux:button>
                </div>
            </div>
        @else
            <div class="text-center">
                <div class="mx-auto size-16 rounded-full bg-red-100 flex items-center justify-center mb-6">
                    <svg class="size-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </div>
                <flux:heading size="lg" class="mb-2">Payment {{ ($payment ?? false) && $payment->status === 'abandoned' ? 'Not Completed' : 'Failed' }}</flux:heading>
                <flux:subheading class="mb-6">{{ $message }}</flux:subheading>

                @if (isset($payment))
                    <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-700 dark:bg-zinc-900 mb-6">
                        <dl class="space-y-3 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-zinc-600 dark:text-zinc-400">Reference</dt>
                                <dd class="font-mono text-zinc-900 dark:text-white">{{ $payment->paystack_reference }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-zinc-600 dark:text-zinc-400">Amount</dt>
                                <dd class="font-semibold text-zinc-900 dark:text-white"><x-naira :kobo="$payment->amount" /></dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-zinc-600 dark:text-zinc-400">Status</dt>
                                <dd class="capitalize text-zinc-900 dark:text-white">{{ $payment->getStatusLabel() }}</dd>
                            </div>
                        </dl>
                    </div>
                @endif

                <div class="flex flex-col gap-3">
                    @if (isset($payment))
                        <flux:button href="{{ route('cars.show', $payment->car) }}" variant="primary">
                            <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            Try Again
                        </flux:button>
                    @else
                        <flux:button href="{{ route('cars.index') }}" variant="primary" icon="magnifying-glass">
                            Browse Cars
                        </flux:button>
                    @endif
                    <flux:button href="{{ route('dashboard') }}" variant="ghost" icon="home">
                        Back to Dashboard
                    </flux:button>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
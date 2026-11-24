@extends('components.layouts.app')

@section('title', 'Messages')

@section('content')
<div class="mx-auto w-full max-w-4xl space-y-6">
    <div>
        <flux:heading size="xl" level="1">Messages</flux:heading>
        <flux:subheading>Your conversations with buyers and sellers.</flux:subheading>
    </div>

    @if ($conversations->isEmpty())
        <div class="rounded-2xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-700">
            <svg class="mx-auto size-12 text-zinc-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
            <p class="mt-4 text-zinc-600 dark:text-zinc-400">No messages yet.</p>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-500">Start a conversation from a car listing.</p>
        </div>
    @else
        <ul class="space-y-3" data-test="messages-list">
            @foreach ($conversations as $conversation)
                <li wire:key="conv-{{ $conversation->id }}" class="flex flex-col gap-4 rounded-2xl border border-zinc-200 bg-white p-4 lg:flex-row lg:items-center dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="aspect-square w-full shrink-0 overflow-hidden rounded-xl bg-zinc-100 lg:w-24 dark:bg-zinc-800">
                        @if ($conversation->car->coverThumbUrl())
                            <img src="{{ $conversation->car->coverThumbUrl() }}" alt="" class="size-full object-cover" loading="lazy">
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('cars.messages.show', [$conversation->car, 'offer' => $conversation->offer_id]) }}" class="font-display font-semibold text-zinc-900 hover:text-brand-700 hover:underline dark:text-white">
                                {{ $conversation->car->title }}
                            </a>
                            @if ($conversation->offer)
                                <flux:badge size="xs" color="brand">Offer #{{ $conversation->offer->id }}</flux:badge>
                            @endif
                            <flux:badge size="xs" :color="$conversation->car->status->color()">{{ $conversation->car->status->label() }}</flux:badge>
                        </div>
                        <p class="mt-0.5 text-sm"><x-naira :kobo="$conversation->car->price" class="font-semibold text-brand-700 dark:text-brand-400" /></p>
                        <p class="mt-1 flex flex-wrap items-center gap-x-2 text-xs text-zinc-500">
                            <span>With {{ $conversation->getOtherUser(auth()->id())?->name }}</span>
                            <span>· {{ $conversation->last_message_at?->diffForHumans() }}</span>
                        </p>
                        @if ($conversation->getUnreadCount(auth()->id()) > 0)
                            <span class="inline-flex items-center gap-1 mt-1 rounded-full bg-brand-100 px-2 py-0.5 text-xs font-medium text-brand-700 dark:bg-brand-900/30 dark:text-brand-300">
                                {{ $conversation->getUnreadCount(auth()->id()) }} unread
                            </span>
                        @endif
                    </div>
                    <a href="{{ route('cars.messages.show', [$conversation->car, 'offer' => $conversation->offer_id]) }}"
                       class="flux:button size="sm" variant="outline" icon="arrow-right">Open</a>
                </li>
            @endforeach
        </ul>

        {{ $conversations->links() }}
    @endif
</div>
@endsection
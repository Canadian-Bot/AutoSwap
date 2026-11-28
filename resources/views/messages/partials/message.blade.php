{{-- One chat bubble. Used for the initial page and for messages added live (send + polling). --}}
@php $mine = $message->sender_id === auth()->id(); @endphp
<div class="flex gap-3 {{ $mine ? 'flex-row-reverse' : '' }}" data-message-id="{{ $message->id }}" data-test="message">
    <div class="flex size-8 shrink-0 items-center justify-center rounded-full bg-zinc-100 text-xs font-medium text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400">
        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($message->sender?->name ?? '?', 0, 1)) }}
    </div>
    <div class="flex max-w-[75%] flex-col gap-1 {{ $mine ? 'items-end' : '' }}">
        <div class="flex items-center gap-2 text-xs text-zinc-500">
            <span class="font-medium {{ $mine ? 'text-zinc-900 dark:text-white' : '' }}">{{ $mine ? 'You' : $message->sender?->name }}</span>
            <time datetime="{{ $message->created_at->toIso8601String() }}" title="{{ $message->created_at->format('j M Y, H:i') }}">{{ $message->created_at->format('j M, H:i') }}</time>
            @if ($mine)
                <span data-read-tick class="{{ $message->is_read ? 'text-brand-600' : 'text-zinc-400' }}" title="{{ $message->is_read ? 'Read' : 'Sent' }}">
                    <flux:icon.check-circle variant="micro" class="size-3.5" />
                </span>
            @endif
        </div>
        <div class="rounded-2xl px-4 py-2 break-words {{ $mine ? 'rounded-br-sm bg-brand-600 text-white' : 'rounded-bl-sm bg-zinc-100 text-zinc-900 dark:bg-zinc-800 dark:text-white' }}">{!! nl2br(e($message->body)) !!}</div>
        @if ($message->attachments)
            <div class="mt-1 flex flex-wrap gap-2">
                @foreach ($message->attachments as $att)
                    @if (str_starts_with($att['mime'] ?? '', 'image/'))
                        <a href="{{ asset('storage/'.$att['path']) }}" target="_blank" rel="noopener" class="block">
                            <img src="{{ asset('storage/'.$att['path']) }}" alt="{{ $att['name'] }}" class="h-24 w-auto rounded-lg border border-zinc-200 dark:border-zinc-700" loading="lazy">
                        </a>
                    @else
                        <a href="{{ asset('storage/'.$att['path']) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 rounded-lg bg-zinc-100 px-3 py-1.5 text-sm text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                            <flux:icon.document-text class="size-4" /> {{ $att['name'] }}
                        </a>
                    @endif
                @endforeach
            </div>
        @endif
    </div>
</div>

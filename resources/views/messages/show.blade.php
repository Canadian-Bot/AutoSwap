@extends('layouts.app')

@section('title', 'Messages: ' . $car->title)

@section('content')
<div class="mx-auto w-full max-w-4xl">
    <div class="mb-6">
        <a href="{{ route('messages.index') }}" class="inline-flex items-center gap-2 text-sm text-zinc-600 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white">
            <flux:icon class="size-4" name="arrow-left" />
            Back to messages
        </a>
    </div>

    <div class="rounded-2xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        <div class="flex flex-col gap-4 border-b border-zinc-200 px-4 py-4 lg:flex-row lg:items-center dark:border-zinc-700">
            <div class="aspect-square w-full shrink-0 overflow-hidden rounded-xl bg-zinc-100 lg:w-20 dark:bg-zinc-800">
                @if ($car->coverThumbUrl())
                    <img src="{{ $car->coverThumbUrl() }}" alt="" class="size-full object-cover" loading="lazy">
                @endif
            </div>
            <div class="min-w-0 flex-1">
                <a href="{{ route('cars.show', $car) }}" class="font-display font-semibold text-zinc-900 hover:text-brand-700 hover:underline dark:text-white">
                    {{ $car->title }}
                </a>
                <p class="mt-0.5 text-sm"><x-naira :kobo="$car->price" class="font-semibold text-brand-700 dark:text-brand-400" /></p>
                <p class="mt-1 text-xs text-zinc-500">
                    Seller: {{ $car->seller->name }}
                    @if ($offer)
                        <span>· Offer #{{ $offer->id }} ({{ ucfirst($offer->type) }})</span>
                    @endif
                </p>
            </div>
            @if ($car->seller_id === auth()->id())
                <flux:badge size="sm" color="success">You are the seller</flux:badge>
            @elseif ($offer && $offer->buyer_id === auth()->id())
                <flux:badge size="sm" color="brand">You are the buyer</flux:badge>
            @else
                <flux:badge size="sm" color="zinc">Inquiry</flux:badge>
            @endif
        </div>

        <div class="h-[500px] overflow-y-auto px-4 py-4 space-y-4" id="messages-container">
            @if ($messages->isEmpty())
                <p class="text-center text-zinc-500 dark:text-zinc-400 py-12">No messages yet. Start the conversation!</p>
            @else
                @foreach ($messages->reverse() as $message)
                    <div wire:key="msg-{{ $message->id }}"
                         class="flex gap-3 {{ $message->sender_id === auth()->id() ? 'flex-row-reverse' : '' }}">
                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-zinc-100 text-zinc-600 text-xs font-medium dark:bg-zinc-800 dark:text-zinc-400">
                            {{ $message->sender->name[0] }}
                        </div>
                        <div class="max-w-[70%] flex flex-col gap-1">
                            <div class="flex items-center gap-2 text-xs text-zinc-500">
                                <span class="font-medium {{ $message->sender_id === auth()->id() ? 'text-zinc-900 dark:text-white' : '' }}">
                                    {{ $message->sender->name }}
                                </span>
                                <span>{{ $message->created_at->diffForHumans() }}</span>
                                @if ($message->sender_id === auth()->id() && $message->is_read)
                                    <flux:icon class="size-3.5 text-brand-600" name="check-circle" title="Read" />
                                @elseif ($message->sender_id === auth()->id())
                                    <flux:icon class="size-3.5 text-zinc-400" name="check" title="Sent" />
                                @endif
                            </div>
                            <div class="rounded-2xl {{ $message->sender_id === auth()->id() ? 'bg-brand-600 text-white rounded-br-sm' : 'bg-zinc-100 text-zinc-900 dark:bg-zinc-800 dark:text-white rounded-bl-sm' }} px-4 py-2">
                                {!! nl2br(e($message->body)) !!}
                            </div>
                            @if ($message->attachments)
                                <div class="flex flex-wrap gap-2 mt-1">
                                    @foreach ($message->attachments as $att)
                                        @if (str_starts_with($att['mime'], 'image/'))
                                            <a href="{{ asset('storage/' . $att['path']) }}" target="_blank" class="block">
                                                <img src="{{ asset('storage/' . $att['path']) }}" alt="{{ $att['name'] }}" class="h-24 w-auto rounded-lg border border-zinc-200 dark:border-zinc-700" loading="lazy">
                                            </a>
                                        @else
                                            <a href="{{ asset('storage/' . $att['path']) }}" target="_blank" class="inline-flex items-center gap-1 px-3 py-1.5 text-sm text-zinc-700 bg-zinc-100 rounded-lg dark:bg-zinc-800 dark:text-zinc-300">
                                                <flux:icon class="size-4" name="file-text" />
                                                {{ $att['name'] }}
                                            </a>
                                        @endif
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            @endif
        </div>

        <form action="{{ route('cars.messages.store', ['car' => $car, 'offer' => $offer?->id]) }}" method="POST" enctype="multipart/form-data" class="border-t border-zinc-200 p-4 dark:border-zinc-700" x-data="chatForm()">
            @csrf
            <div class="flex flex-col gap-3">
                <div x-show="attachments.length > 0" class="flex flex-wrap gap-2">
                    <template x-for="(file, index) in attachments" :key="index">
                        <div class="inline-flex items-center gap-1 px-2 py-1 text-xs bg-zinc-100 rounded dark:bg-zinc-800">
                            <span x-text="file.name"></span>
                            <button type="button" @click="removeAttachment(index)" class="text-zinc-500 hover:text-red-600" aria-label="Remove">
                                <flux:icon class="size-3.5" name="x-mark" />
                            </button>
                        </div>
                    </template>
                </div>
                <div class="flex gap-2">
                    <label class="flux:button variant="outline" size="sm" :class="{ 'opacity-50 cursor-not-allowed' : attachments.length >= 5 }" @click.prevent="$refs.fileInput.click()">
                        <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486l6.586-6.586a2 2 0 112.828 2.828l-6.414 6.586a4 4 0 01-5.656-5.656z"></path></svg>
                        Attach
                    </label>
                    <input type="file" x-ref="fileInput" @change="addAttachments($event)" multiple accept="image/*,application/pdf" class="hidden" :disabled="attachments.length >= 5">
                    <textarea x-model="body" rows="2" placeholder="Type a message..." class="flex-1 w-full min-h-[56px] resize-none rounded-xl border border-zinc-300 bg-white px-4 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500 dark:border-zinc-600 dark:bg-zinc-800" required></textarea>
                    <button type="submit" :disabled="!body.trim() || submitting" class="flux:button size="sm" variant="primary" :loading="submitting">Send</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function chatForm() {
    return {
        body: '',
        attachments: [],
        submitting: false,
        maxAttachments: 5,
        addAttachments(event) {
            const files = Array.from(event.target.files);
            const remaining = this.maxAttachments - this.attachments.length;
            const toAdd = files.slice(0, remaining);
            toAdd.forEach(file => this.attachments.push(file));
            event.target.value = '';
        },
        removeAttachment(index) {
            this.attachments.splice(index, 1);
        },
        async submitForm(form) {
            if (!this.body.trim() || this.submitting) return;
            this.submitting = true;
            const formData = new FormData(form);
            formData.append('body', this.body);
            this.attachments.forEach((file, i) => formData.append(`attachments[${i}]`, file));
            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'X-Requested-With': 'XMLHttpRequest' },
                    body: formData
                });
                if (response.ok) {
                    this.body = '';
                    this.attachments = [];
                    // Append new message via AJAX or reload
                    location.reload();
                } else {
                    alert('Failed to send message');
                }
            } catch (e) {
                alert('Error sending message');
            } finally {
                this.submitting = false;
            }
        }
    }
}
</script>
@endsection
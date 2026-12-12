@extends('layouts.app')

@section('title', 'Messages: ' . $car->title)

@php
    $isSeller = $car->user_id === auth()->id();
    $threadParams = ['car' => $car] + ($offer ? ['offer' => $offer->id] : []) + (! $offer && $isSeller ? ['with' => $other->id] : []);
    $storeUrl = $offer ? route('cars.messages.store.offer', $threadParams) : route('cars.messages.store', $threadParams);
    $pollUrl = $offer ? route('cars.messages.poll.offer', $threadParams) : route('cars.messages.poll', $threadParams);
    $phone = $other->phone ?: $other->whatsapp;
@endphp

@section('content')
<div class="mx-auto w-full max-w-4xl p-4 sm:p-6">
    <div class="mb-4">
        <a href="{{ route('messages.index') }}" class="inline-flex items-center gap-2 text-sm text-zinc-600 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white">
            <flux:icon.arrow-left class="size-4" /> Back to messages
        </a>
    </div>

    <div class="flex flex-col rounded-2xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900"
         x-data="chatThread(@js(['poll' => $pollUrl, 'lastId' => (int) $messages->max('id')]))">
        {{-- Header: the car and the person you're talking to --}}
        <div class="flex items-center gap-4 border-b border-zinc-200 px-4 py-4 dark:border-zinc-700">
            <div class="size-16 shrink-0 overflow-hidden rounded-xl bg-zinc-100 dark:bg-zinc-800">
                @if ($car->coverThumbUrl())
                    <img src="{{ $car->coverThumbUrl() }}" alt="" class="size-full object-cover" loading="lazy">
                @endif
            </div>
            <div class="min-w-0 flex-1">
                <a href="{{ route('cars.show', $car) }}" class="block truncate font-display font-semibold text-zinc-900 hover:text-brand-700 hover:underline dark:text-white">{{ $car->title }}</a>
                <p class="text-sm"><x-naira :kobo="$car->price" class="font-semibold text-brand-700 dark:text-brand-400" /></p>
                <p class="mt-0.5 truncate text-xs text-zinc-500" data-test="chat-with">
                    {{ $isSeller ? 'Buyer' : ($car->seller?->latestSellerApplication()?->seller_type === 'dealer' ? 'Dealer' : 'Seller') }}: {{ $other->name }}
                    @if ($offer) · Offer #{{ $offer->id }} ({{ ucfirst($offer->type) }}) @endif
                </p>
            </div>
            @if ($phone)
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" data-test="chat-call"
                   class="inline-flex shrink-0 items-center gap-1.5 rounded-lg bg-brand-600 px-3 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                    <flux:icon.phone variant="micro" class="size-4" /> <span class="hidden sm:inline">Call</span>
                </a>
            @endif
        </div>

        {{-- Messages (oldest first); new ones are appended live --}}
        <div class="h-[55vh] min-h-80 space-y-4 overflow-y-auto px-4 py-4" x-ref="list" data-test="messages">
            <p class="py-12 text-center text-zinc-500 dark:text-zinc-400" x-show="empty" @if ($messages->isNotEmpty()) style="display:none" @endif>No messages yet. Say hello!</p>
            @foreach ($messages->reverse() as $message)
                @include('messages.partials.message', ['message' => $message])
            @endforeach
        </div>

        <form action="{{ $storeUrl }}" method="POST" enctype="multipart/form-data" x-on:submit.prevent="send($el)"
              class="border-t border-zinc-200 p-4 dark:border-zinc-700" data-test="chat-form">
            @csrf
            <div x-show="attachments.length > 0" x-cloak class="mb-2 flex flex-wrap gap-2">
                <template x-for="(file, index) in attachments" :key="index">
                    <span class="inline-flex items-center gap-1 rounded bg-zinc-100 px-2 py-1 text-xs dark:bg-zinc-800">
                        <span x-text="file.name"></span>
                        <button type="button" x-on:click="attachments.splice(index, 1)" class="text-zinc-500 hover:text-red-600" aria-label="Remove attachment">×</button>
                    </span>
                </template>
            </div>
            <p x-show="error" x-text="error" x-cloak class="mb-2 text-sm text-red-600" role="alert"></p>
            <div class="flex items-end gap-2">
                <button type="button" x-on:click="$refs.file.click()" :disabled="attachments.length >= 5" title="Attach photos or PDF (max 5)"
                        class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl border border-zinc-300 text-zinc-600 hover:bg-zinc-50 disabled:opacity-50 dark:border-zinc-600 dark:text-zinc-300 dark:hover:bg-zinc-800">
                    <flux:icon.paper-clip class="size-5" /><span class="sr-only">Attach</span>
                </button>
                <input type="file" x-ref="file" x-on:change="addFiles($event)" multiple accept="image/jpeg,image/png,image/webp,application/pdf" class="hidden">
                <label for="chat-body" class="sr-only">Message</label>
                <textarea id="chat-body" name="body" x-model="body" rows="2" maxlength="5000" placeholder="Type a message…" required
                          x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); send($el.form) }"
                          class="min-h-11 w-full flex-1 resize-none rounded-xl border border-zinc-300 bg-white px-4 py-2 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500 focus:outline-none dark:border-zinc-600 dark:bg-zinc-800"></textarea>
                <button type="submit" :disabled="! body.trim() || sending" data-test="chat-send"
                        class="inline-flex h-11 shrink-0 items-center gap-1.5 rounded-xl bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-50">
                    <span x-text="sending ? 'Sending…' : 'Send'">Send</span>
                </button>
            </div>
            <p class="mt-1.5 text-xs text-zinc-500">Enter to send, Shift+Enter for a new line. New replies appear automatically.</p>
        </form>
    </div>
</div>

<script>
function chatThread({ poll, lastId }) {
    return {
        body: '', attachments: [], sending: false, error: '', lastId, empty: lastId === 0, timer: null,

        init() {
            this.scrollToEnd();
            this.timer = setInterval(() => this.fetchNew(), 4000);
            document.addEventListener('visibilitychange', () => { if (! document.hidden) this.fetchNew(); });
        },
        destroy() { clearInterval(this.timer); },

        scrollToEnd() { this.$nextTick(() => { this.$refs.list.scrollTop = this.$refs.list.scrollHeight; }); },

        append(html, id) {
            if (! html) return;
            const nearBottom = this.$refs.list.scrollHeight - this.$refs.list.scrollTop - this.$refs.list.clientHeight < 120;
            const tpl = document.createElement('template');
            tpl.innerHTML = html.trim();
            [...tpl.content.children].forEach(node => {
                if (! this.$refs.list.querySelector(`[data-message-id="${node.dataset.messageId}"]`)) this.$refs.list.appendChild(node);
            });
            this.lastId = Math.max(this.lastId, id || 0);
            this.empty = false;
            if (nearBottom) this.scrollToEnd();
        },

        async fetchNew() {
            if (document.hidden) return;
            try {
                const res = await fetch(`${poll}${poll.includes('?') ? '&' : '?'}after=${this.lastId}`, { headers: { Accept: 'application/json' } });
                if (! res.ok) return;
                const data = await res.json();
                this.append(data.html, data.last_id);
                (data.read_ids || []).forEach(id => {
                    const tick = this.$refs.list.querySelector(`[data-message-id="${id}"] [data-read-tick]`);
                    if (tick) { tick.classList.replace('text-zinc-400', 'text-brand-600'); tick.title = 'Read'; }
                });
            } catch (e) { /* offline: try again on the next tick */ }
        },

        addFiles(event) {
            [...event.target.files].slice(0, 5 - this.attachments.length).forEach(f => this.attachments.push(f));
            event.target.value = '';
        },

        async send(form) {
            if (! this.body.trim() || this.sending) return;
            this.sending = true; this.error = '';
            const data = new FormData(form);
            data.set('body', this.body);
            this.attachments.forEach((file, i) => data.append(`attachments[${i}]`, file));
            try {
                const res = await fetch(form.action, { method: 'POST', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: data });
                const json = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.body = ''; this.attachments = [];
                    this.append(json.html, json.message?.id);
                    this.scrollToEnd();
                } else {
                    this.error = json.message || 'Your message could not be sent. Please try again.';
                }
            } catch (e) {
                this.error = 'You seem to be offline. Your message was not sent.';
            } finally {
                this.sending = false;
            }
        },
    };
}
</script>
@endsection

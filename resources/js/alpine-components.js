/**
 * Alpine components for the public pages (car detail page, home page widgets, hero slider).
 *
 * They live in the Vite bundle instead of inline <script> tags so they are defined once and are
 * available both on a full page load and after a Livewire `wire:navigate` visit (where the
 * `alpine:init` event has already fired and inline body scripts would register them too late).
 */
const naira = (koboOrNaira, isKobo = true) => '₦' + Math.round((koboOrNaira || 0) / (isKobo ? 100 : 1)).toLocaleString('en-NG');
const digits = (v) => parseInt(String(v || '').replace(/\D/g, '') || '0', 10);
const comingSoon = (el, modal, message) => {
    if (modal) document.dispatchEvent(new CustomEvent('modal-close', { detail: { name: modal } }));
    el.dispatchEvent(new CustomEvent('notify', { bubbles: true, detail: { message } }));
});

const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
const apiPost = async (url, data) => {
    const res = await fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
        },
        body: JSON.stringify(data),
    });
    return res.json();
};
const apiPut = async (url, data) => {
    const res = await fetch(url, {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
        },
        body: JSON.stringify(data),
    });
    return res.json();
};
const apiDelete = async (url) => {
    const res = await fetch(url, {
        method: 'DELETE',
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
        },
    });
    return res.json();
};

// Hero slider. Autoplay pauses only while a mouse hovers the hero, while the tab is hidden, or when the user presses pause.
export const heroSlider = (count, intervalMs) => ({
    current: 0,
    count,
    hover: false,
    paused: false,
    timer: null,
    startX: null,
    onVisibility: null,
    init() {
        this.onVisibility = () => (document.hidden ? this.clear() : this.schedule());
        document.addEventListener('visibilitychange', this.onVisibility);
        this.schedule();
    },
    destroy() {
        this.clear();
        document.removeEventListener('visibilitychange', this.onVisibility);
    },
    clear() { clearTimeout(this.timer); this.timer = null; },
    schedule() {
        this.clear();
        if (this.count < 2 || this.paused || this.hover || document.hidden) return;
        this.timer = setTimeout(() => { this.go(this.current + 1); this.schedule(); }, intervalMs);
    },
    go(i) { this.current = (i + this.count) % this.count; },
    // User navigation: move, then restart the timer from this slide.
    show(i) { this.go(i); this.schedule(); },
    next() { this.show(this.current + 1); },
    prev() { this.show(this.current - 1); },
    toggle() { this.paused = !this.paused; this.schedule(); },
    // Hover pause applies to real mice only, so taps on touch screens never stall autoplay.
    pointerEnter(e) { if (e.pointerType === 'mouse') { this.hover = true; this.clear(); } },
    pointerLeave(e) { if (e.pointerType === 'mouse') { this.hover = false; this.schedule(); } },
    swipeStart(e) { this.startX = e.changedTouches[0].clientX; },
    swipeEnd(e) {
        if (this.startX === null || this.count < 2) return;
        const dx = e.changedTouches[0].clientX - this.startX;
        if (Math.abs(dx) > 50) { dx < 0 ? this.next() : this.prev(); }
        this.startX = null;
    },
});

export function registerAlpineComponents(Alpine) {
    // Photo gallery + lightbox
    Alpine.data('carGallery', (images) => ({
        images,
        index: 0,
        open: false,
        startX: null,
        get current() { return this.images[this.index]; },
        next() { this.index = (this.index + 1) % this.images.length; },
        prev() { this.index = (this.index - 1 + this.images.length) % this.images.length; },
        openLightbox() { this.open = true; },
        closeLightbox() { this.open = false; },
        swipeStart(e) { this.startX = e.changedTouches[0].clientX; },
        swipeEnd(e) {
            if (this.startX === null) return;
            const dx = e.changedTouches[0].clientX - this.startX;
            if (Math.abs(dx) > 40) { dx < 0 ? this.next() : this.prev(); }
            this.startX = null;
        },
    }));

    // Make an offer (amounts typed in naira)
    Alpine.data('offerForm', (priceKobo) => ({
        amount: '',
        message: '',
        errors: {},
        submitting: false,
        get naira() { return digits(this.amount); },
        get percentLabel() {
            const pct = Math.round(this.naira * 100 / (priceKobo / 100));
            return pct + '% of the asking price';
        },
        async submit() {
            this.errors = {};
            this.submitting = true;
            if (this.naira < 100000) this.errors.amount = 'Enter an offer of at least ₦100,000.';
            else if (this.naira * 100 > priceKobo * 2) this.errors.amount = 'That is more than double the asking price. Please check the amount.';
            if (this.message.length > 1000) this.errors.message = 'Keep your message under 1,000 characters.';
            if (Object.keys(this.errors).length) {
                this.submitting = false;
                return;
            }

            try {
                const carSlug = this.$el.closest('[data-car-slug]')?.dataset.carSlug;
                if (!carSlug) throw new Error('Car slug not found');

                const result = await apiPost(`/cars/${carSlug}/offers`, {
                    type: 'purchase',
                    amount: this.naira * 100,
                    message: this.message,
                });

                if (result.success) {
                    document.dispatchEvent(new CustomEvent('modal-close', { detail: { name: 'make-offer' } }));
                    document.dispatchEvent(new CustomEvent('notify', { detail: { message: result.message, type: 'success' } }));
                    this.amount = '';
                    this.message = '';
                } else {
                    this.errors.amount = result.message || 'Something went wrong. Please try again.';
                }
            } catch (e) {
                this.errors.amount = 'Failed to send offer. Please try again.';
            } finally {
                this.submitting = false;
            }
        },
    }));

    // Propose a swap
    Alpine.data('swapForm', (priceKobo, carTitle, options) => ({
        options,
        selected: options.length ? options[0].id : null,
        topup: '',
        direction: 'buyer_pays',
        message: '',
        errors: {},
        submitting: false,
        naira,
        get mine() { return this.options.find((o) => o.id === Number(this.selected)) || null; },
        get topupKobo() { return digits(this.topup) * 100; },
        get suggested() {
            if (!this.mine) return null;
            const diff = priceKobo - this.mine.value;
            return { amount: Math.round(Math.abs(diff) / 10000) * 10000, direction: diff >= 0 ? 'buyer_pays' : 'seller_pays' };
        },
        useSuggested() {
            if (!this.suggested) return;
            this.topup = Math.round(this.suggested.amount / 100).toLocaleString('en-NG');
            this.direction = this.suggested.direction;
        },
        get summary() {
            if (!this.mine) return 'Choose one of your cars.';
            let text = `Your ${this.mine.title} (~${naira(this.mine.value)})`;
            if (this.topupKobo > 0) {
                text += this.direction === 'buyer_pays'
                    ? ` + ${naira(this.topupKobo)} top-up from you`
                    : `, with the seller adding ${naira(this.topupKobo)}`;
            }
            return text + ` for this ${carTitle} (${naira(priceKobo)}).`;
        },
        async submit() {
            this.errors = {};
            this.submitting = true;
            if (!this.mine) this.errors.car = 'Choose one of your listings to offer.';
            if (Object.keys(this.errors).length) {
                this.submitting = false;
                return;
            }

            try {
                const carSlug = this.$el.closest('[data-car-slug]')?.dataset.carSlug;
                if (!carSlug) throw new Error('Car slug not found');

                const result = await apiPost(`/cars/${carSlug}/offers`, {
                    type: 'swap',
                    offered_car_id: this.mine.id,
                    amount: this.topupKobo,
                    topup_direction: this.direction,
                    message: this.message,
                });

                if (result.success) {
                    document.dispatchEvent(new CustomEvent('modal-close', { detail: { name: 'propose-swap' } }));
                    document.dispatchEvent(new CustomEvent('notify', { detail: { message: result.message, type: 'success' } }));
                    this.topup = '';
                    this.message = '';
                } else {
                    this.errors.amount = result.message || 'Something went wrong. Please try again.';
                }
            } catch (e) {
                this.errors.amount = 'Failed to send swap proposal. Please try again.';
            } finally {
                this.submitting = false;
            }
        },
    }));

    // Pay deposit / Buy now confirmation
    Alpine.data('payForm', (type) => ({
        agree: false,
        error: '',
        submitting: false,
        async submit(modal) {
            this.error = this.agree ? '' : 'Please confirm before continuing.';
            if (this.error) return;

            this.submitting = true;

            try {
                const carSlug = this.$el.closest('[data-car-slug]')?.dataset.carSlug;
                if (!carSlug) throw new Error('Car slug not found');

                const result = await apiPost(`/cars/${carSlug}/pay`, {
                    type,
                    agree: true,
                });

                if (result.success && result.authorization_url) {
                    // Close modal and redirect to Paystack
                    document.dispatchEvent(new CustomEvent('modal-close', { detail: { name: modal } }));
                    window.location.href = result.authorization_url;
                } else {
                    this.error = result.message || 'Failed to initialize payment. Please try again.';
                }
            } catch (e) {
                this.error = 'Failed to initialize payment. Please try again.';
            } finally {
                this.submitting = false;
                this.agree = false;
            }
        },
    }));

    // Mini loan calculator (standard amortisation)
    Alpine.data('loanMini', (priceNaira) => ({
        price: priceNaira,
        depositPct: 30,
        rate: 25,
        months: 36,
        get deposit() { return Math.round(this.price * this.depositPct / 100); },
        get monthly() {
            const p = Math.max(0, this.price - this.deposit), n = Number(this.months), r = Number(this.rate) / 100 / 12;
            if (p <= 0 || n <= 0) return 0;
            return r === 0 ? p / n : p * r * Math.pow(1 + r, n) / (Math.pow(1 + r, n) - 1);
        },
        naira: (v) => naira(v, false),
    }));

    // Hero search: make + model suggestions from /api/suggest
    Alpine.data('heroSearch', (endpoint) => ({
        term: '',
        make: '',
        model: '',
        items: [],
        open: false,
        active: -1,
        controller: null,
        async fetchSuggestions() {
            this.make = '';
            this.model = '';
            const q = this.term.trim();
            if (q.length < 2) { this.items = []; this.open = false; return; }
            this.controller?.abort();
            this.controller = new AbortController();
            try {
                const res = await fetch(endpoint + '?q=' + encodeURIComponent(q), {
                    headers: { 'Accept': 'application/json' },
                    signal: this.controller.signal,
                });
                if (!res.ok) return;
                this.items = (await res.json()).data;
                this.active = -1;
                this.open = this.items.length > 0;
            } catch (e) { /* aborted or offline: keep quiet */ }
        },
        move(step) {
            if (!this.items.length) return;
            this.open = true;
            this.active = (this.active + step + this.items.length) % this.items.length;
        },
        choose(item) {
            if (!item) return;
            this.term = item.label;
            this.make = item.make;
            this.model = item.model;
            this.open = false;
        },
    }));

    // Car loan calculator (standard amortisation formula)
    Alpine.data('loanCalculator', () => ({
        price: 15000000,
        depositPct: 30,
        rate: 25,
        months: 36,
        get deposit() { return Math.round(this.price * this.depositPct / 100); },
        get principal() { return Math.max(0, this.price - this.deposit); },
        get monthly() {
            const p = this.principal, n = Number(this.months), r = Number(this.rate) / 100 / 12;
            if (p <= 0 || n <= 0) return 0;
            if (r === 0) return p / n;
            return p * r * Math.pow(1 + r, n) / (Math.pow(1 + r, n) - 1);
        },
        get totalRepayable() { return this.monthly * this.months; },
        get totalInterest() { return Math.max(0, this.totalRepayable - this.principal); },
        naira(v) { return '₦' + Math.round(v || 0).toLocaleString('en-NG'); },
    }));

    // Hero slider (also exposed as window.autoswapHeroSlider for x-data="autoswapHeroSlider(...)")
    Alpine.data('heroSlider', heroSlider);

    // Sell form: format a whole-number input with thousands separators as the user types ("18500000" -> "18,500,000").
    // The caret keeps its place relative to the digits after it.
    Alpine.data('formattedNumber', () => ({
        format(input) {
            const raw = input.value;
            const caret = input.selectionStart ?? raw.length;
            const digitsAfter = raw.slice(caret).replace(/\D/g, '').length;
            const only = raw.replace(/\D/g, '').replace(/^0+(?=\d)/, '').slice(0, 12);
            const formatted = only === '' ? '' : Number(only).toLocaleString('en-NG');
            if (formatted === raw) return;
            input.value = formatted;
            // Put the caret back before the same number of digits.
            let pos = formatted.length, seen = 0;
            while (pos > 0 && seen < digitsAfter) { pos--; if (/\d/.test(formatted[pos])) seen++; }
            try { input.setSelectionRange(pos, pos); } catch (e) { /* some input types don't support selection */ }
        },
    }));

    // Sell form photo area: drag & drop onto the dropzone hands the files to the wire:model file input,
    // so Livewire uploads them exactly as if they were chosen with the file picker (and fires its
    // livewire-upload-* progress events). Only JPG/PNG/WebP files are passed on, up to the free slots.
    Alpine.data('photoDrop', () => ({
        over: false,
        uploading: false,
        failed: false,
        progress: 0,
        start() { this.uploading = true; this.failed = false; this.progress = 0; },
        finish() { this.uploading = false; this.progress = 100; },
        fail() { this.uploading = false; this.failed = true; },
        drop(event, max) {
            this.over = false;
            const input = this.$refs.input;
            if (!input || input.disabled) return;
            const room = Math.max(0, max - ((this.$wire.order || []).length));
            const files = [...(event.dataTransfer?.files || [])]
                .filter((f) => /^image\/(jpeg|png|webp)$/.test(f.type))
                .slice(0, room);
            if (!files.length) return;
            const transfer = new DataTransfer();
            files.forEach((f) => transfer.items.add(f));
            input.files = transfer.files;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        },
    }));
}

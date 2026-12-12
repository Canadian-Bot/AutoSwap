<?php

use App\Support\AdminLog;
use App\Support\SiteSettings;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

/** Admin: prices, contact details and the live chat widget. Only super admins can change the widget code. */
new #[Layout('components.layouts.admin')] #[Title('Site settings')] class extends Component {
    public string $featured_price = '';
    public string $ad_cost_per_click = '';
    public string $deposit_percent = '';
    public string $hero_interval = '';
    public string $whatsapp = '';
    public string $support_email = '';
    public string $support_phone = '';
    public bool $live_chat_enabled = false;
    public bool $live_chat_on_account = false;
    public string $live_chat_code = '';

    public function boot(): void
    {
        abort_unless(Gate::allows('admin'), 403);
    }

    public function mount(): void
    {
        foreach (SiteSettings::current() as $key => $value) {
            $this->{$key} = is_bool($this->{$key}) ? (bool) $value : (string) $value;
        }
    }

    public function save(): void
    {
        $canEditWidget = Gate::allows('manage-admins');

        $data = $this->validate([
            'featured_price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'ad_cost_per_click' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'deposit_percent' => ['required', 'integer', 'min:1', 'max:100'],
            'hero_interval' => ['required', 'integer', 'min:3', 'max:15'],
            'whatsapp' => ['nullable', 'regex:/^\+?[0-9 ]{7,20}$/'],
            'support_email' => ['nullable', 'email', 'max:120'],
            'support_phone' => ['nullable', 'regex:/^\+?[0-9 ()-]{7,20}$/'],
            'live_chat_enabled' => ['boolean'],
            'live_chat_on_account' => ['boolean'],
            'live_chat_code' => ['nullable', 'string', 'max:10000'],
        ], [
            'whatsapp.regex' => 'Use digits only, with the country code, e.g. 2348012345678.',
            'support_phone.regex' => 'Use a phone number like 0801 234 5678 or +234 801 234 5678.',
            'hero_interval.min' => 'Slides change every 3–15 seconds.',
            'hero_interval.max' => 'Slides change every 3–15 seconds.',
        ]);

        // The widget runs on every visitor's browser: only super admins may change it.
        if (! $canEditWidget) {
            unset($data['live_chat_enabled'], $data['live_chat_on_account'], $data['live_chat_code']);
        } elseif (! empty($data['live_chat_enabled']) && blank($data['live_chat_code'])) {
            $this->addError('live_chat_code', 'Paste the widget code before turning live chat on.');

            return;
        }

        $data['whatsapp'] = preg_replace('/\D/', '', (string) ($data['whatsapp'] ?? ''));
        $changed = SiteSettings::save($data);

        if ($changed === []) {
            session()->flash('status', 'No changes to save.');

            return;
        }

        $labels = collect($changed)->map(fn ($k) => str_replace('_', ' ', $k))->join(', ');
        AdminLog::flash('settings.updated', null, "Site settings updated: {$labels}.", ['changed' => implode(', ', $changed)]);
    }
}; ?>

<div class="mx-auto w-full max-w-3xl space-y-6">
    <div>
        <flux:heading size="xl" level="1">Site settings</flux:heading>
        <flux:subheading>Prices, contact details and the live chat widget. Changes apply immediately across the site.</flux:subheading>
    </div>

    @if (session('status'))
        <flux:callout variant="success" icon="check-circle" :heading="session('status')" data-test="admin-flash" />
    @endif

    <form wire:submit="save" class="space-y-6" data-test="settings-form">
        <flux:card class="space-y-5 p-6">
            <flux:heading size="lg">Prices</flux:heading>
            <div class="grid gap-5 sm:grid-cols-3">
                <flux:input wire:model="featured_price" type="number" min="0" label="Featured listing (₦ / 30 days)" />
                <flux:input wire:model="ad_cost_per_click" type="number" min="0" step="1" label="Ad cost per click (₦)" />
                <flux:input wire:model="deposit_percent" type="number" min="1" max="100" label="Car deposit (%)" />
            </div>
            <p class="text-xs text-zinc-500">New prices apply to new payments only; anything already paid is unchanged.</p>
        </flux:card>

        <flux:card class="space-y-5 p-6">
            <flux:heading size="lg">Contact &amp; homepage</flux:heading>
            <div class="grid gap-5 sm:grid-cols-2">
                <flux:input wire:model="support_email" type="email" label="Support email (footer)" placeholder="help@autoswap.ng" />
                <flux:input wire:model="support_phone" label="Support phone (footer)" placeholder="0801 234 5678" />
                <flux:input wire:model="whatsapp" label="WhatsApp support number" placeholder="2348012345678" description="Shows the floating WhatsApp button. Leave empty to hide it." />
                <flux:input wire:model="hero_interval" type="number" min="3" max="15" label="Hero slide interval (seconds)" />
            </div>
        </flux:card>

        <flux:card class="space-y-5 p-6" data-test="live-chat-settings">
            <div>
                <flux:heading size="lg">Live chat widget</flux:heading>
                <flux:subheading>Paste the install code from Tawk.to, Crisp, Tidio or similar. It loads on public pages, and optionally on signed-in account pages. Never on admin pages.</flux:subheading>
            </div>
            @can('manage-admins')
                <flux:switch wire:model="live_chat_enabled" label="Show the live chat widget" />
                <flux:switch wire:model="live_chat_on_account" label="Also show on signed-in account pages (dashboard, messages…)" />
                <flux:textarea wire:model="live_chat_code" label="Widget code" rows="7" class="font-mono text-xs" placeholder="<!--Start of Tawk.to Script--> <script>…</script>" />
                <p class="text-xs text-amber-700 dark:text-amber-400">Only paste code from your chat provider's dashboard. It runs on every visitor's browser.</p>
            @else
                <p class="rounded-lg bg-zinc-50 p-3 text-sm text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300" data-test="widget-locked">
                    Live chat is <strong>{{ $live_chat_enabled ? 'on' : 'off' }}</strong>. Only a super admin can change the widget, because its code runs on every visitor's browser.
                </p>
            @endcan
        </flux:card>

        <div class="flex justify-end">
            <flux:button type="submit" variant="primary" data-test="save-settings">Save settings</flux:button>
        </div>
    </form>
</div>

<?php

use App\Enums\HeroPage;
use App\Models\HeroSlide;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new #[Layout('components.layouts.admin')] #[Title('Hero slides')] class extends Component {
    use WithFileUploads;

    /** Page filter ('' = all pages). */
    #[Url(as: 'page')]
    public string $filter = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    // Form fields
    public string $page = 'home';
    public $image = null;
    public ?string $heading = null;
    public ?string $subheading = null;
    public ?string $button_label = null;
    public ?string $button_url = null;
    public int $overlay = 40;
    public bool $is_active = true;

    /** Runs on every request (including Livewire updates), not only the first page load. */
    public function boot(): void
    {
        abort_unless(Gate::allows('admin'), 403);
    }

    public function with(): array
    {
        $slides = HeroSlide::query()
            ->when($this->filter !== '', fn ($q) => $q->forPage($this->filter))
            ->orderBy('page')->ordered()->get()
            ->groupBy(fn (HeroSlide $s) => $s->page->value);

        $pages = collect(HeroPage::cases())
            ->filter(fn (HeroPage $p) => $this->filter === '' || $this->filter === $p->value)
            ->mapWithKeys(fn (HeroPage $p) => [$p->value => ['page' => $p, 'slides' => $slides->get($p->value, collect())]]);

        return [
            'pages' => $pages,
            'pageOptions' => HeroPage::options(),
            'editing' => $this->editingId ? HeroSlide::find($this->editingId) : null,
        ];
    }

    public function create(?string $page = null): void
    {
        $this->resetForm();
        $this->page = $page && HeroPage::tryFrom($page) ? $page : ($this->filter ?: HeroPage::Home->value);
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $slide = HeroSlide::findOrFail($id);

        $this->resetForm();
        $this->editingId = $slide->id;
        $this->page = $slide->page->value;
        $this->heading = $slide->heading;
        $this->subheading = $slide->subheading;
        $this->button_label = $slide->button_label;
        $this->button_url = $slide->button_url;
        $this->overlay = $slide->overlay;
        $this->is_active = $slide->is_active;
        $this->showForm = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(): void
    {
        $data = $this->validate([
            'page' => ['required', Rule::enum(HeroPage::class)],
            'image' => [$this->editingId ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'heading' => ['nullable', 'string', 'max:120'],
            'subheading' => ['nullable', 'string', 'max:300'],
            'button_label' => ['nullable', 'string', 'max:40', 'required_with:button_url'],
            // Relative site paths ("/cars") or http(s) URLs only, so no javascript: links.
            'button_url' => ['nullable', 'string', 'max:255', 'required_with:button_label', 'regex:#^(/(?!/)|https?://)#i'],
            'overlay' => ['required', 'integer', 'between:0,'.HeroSlide::MAX_OVERLAY],
            'is_active' => ['boolean'],
        ], [
            'image.required' => 'Choose an image for the slide.',
            'image.max' => 'The image must be 4MB or smaller.',
            'image.mimes' => 'Use a JPG, PNG or WebP image.',
            'button_url.regex' => 'Use a site path like /cars or a full https:// link.',
        ]);

        $attributes = collect($data)->except('image')
            ->map(fn ($v) => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v)
            ->all();

        $slide = $this->editingId ? HeroSlide::findOrFail($this->editingId) : new HeroSlide;
        $pageChanged = ! $slide->exists || $slide->page->value !== $attributes['page'];

        if ($this->image) {
            $oldPath = $slide->image_path;
            $attributes['image_path'] = $this->image->store('hero', 'public');
            // A new upload is the admin's own image, so the old photo credit no longer applies.
            $attributes += ['credit_name' => null, 'credit_url' => null, 'source_url' => null];
        }

        if ($pageChanged) {
            $attributes['position'] = (int) HeroSlide::forPage($attributes['page'])->max('position') + 1;
        }

        $slide->fill($attributes)->save();

        if (! empty($oldPath) && $oldPath !== $slide->image_path) {
            Storage::disk('public')->delete($oldPath);
        }

        $this->resetForm();
        $this->dispatch('slide-saved');
    }

    public function moveUp(int $id): void
    {
        $this->move($id, -1);
    }

    public function moveDown(int $id): void
    {
        $this->move($id, 1);
    }

    public function toggle(int $id): void
    {
        $slide = HeroSlide::findOrFail($id);
        $slide->update(['is_active' => ! $slide->is_active]);
    }

    public function delete(int $id): void
    {
        HeroSlide::findOrFail($id)->delete(); // the model removes the image file

        if ($this->editingId === $id) {
            $this->resetForm();
        }
    }

    private function move(int $id, int $direction): void
    {
        $slide = HeroSlide::findOrFail($id);
        $ordered = HeroSlide::forPage($slide->page)->ordered()->get()->values();
        $index = $ordered->search(fn (HeroSlide $s) => $s->id === $slide->id);
        $target = $index + $direction;

        if ($target < 0 || $target >= $ordered->count()) {
            return;
        }

        $items = $ordered->all();
        [$items[$index], $items[$target]] = [$items[$target], $items[$index]];

        foreach (array_values($items) as $position => $item) {
            if ($item->position !== $position + 1) {
                $item->update(['position' => $position + 1]);
            }
        }
    }

    private function resetForm(): void
    {
        $this->reset('editingId', 'image', 'heading', 'subheading', 'button_label', 'button_url', 'showForm');
        $this->overlay = 40;
        $this->is_active = true;
        $this->resetValidation();
    }
}; ?>

<div class="mx-auto w-full max-w-6xl space-y-8">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <flux:heading size="xl" level="1">Hero slides</flux:heading>
            <flux:subheading>Background images behind the hero on the home, cars and guides pages. Pages with no active slides use the default design.</flux:subheading>
            <p class="mt-1 text-xs text-zinc-500">Recommended image size: <strong>1920 × 800</strong> px, JPG/PNG/WebP up to 4MB. Slides autoplay every {{ max(3, min(15, (int) config('autoswap.hero_interval', 6))) }}s (set <code>AUTOSWAP_HERO_INTERVAL</code>, 3–15).</p>
        </div>
        <div class="flex items-center gap-2">
            <flux:select wire:model.live="filter" class="min-w-44" aria-label="Filter by page">
                <flux:select.option value="">All pages</flux:select.option>
                @foreach ($pageOptions as $value => $label)
                    <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:button variant="primary" icon="plus" wire:click="create">New slide</flux:button>
        </div>
    </div>

    {{-- Create / edit form --}}
    @if ($showForm)
        <form wire:submit="save" class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900" data-test="slide-form">
            <div class="mb-6 flex items-center justify-between">
                <flux:heading size="lg">{{ $editingId ? 'Edit slide' : 'New slide' }}</flux:heading>
                <flux:button variant="ghost" size="sm" icon="x-mark" wire:click="cancel" aria-label="Close form" />
            </div>

            <div class="grid gap-8 lg:grid-cols-2">
                <div class="space-y-5">
                    <flux:select wire:model="page" label="Page">
                        @foreach ($pageOptions as $value => $label)
                            <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <div>
                        <label for="slide-image" class="mb-2 block text-sm font-medium text-zinc-800 dark:text-white">Image {{ $editingId ? '(leave empty to keep the current one)' : '' }}</label>
                        <input id="slide-image" type="file" wire:model="image" accept="image/jpeg,image/png,image/webp"
                               class="block w-full text-sm text-zinc-600 file:mr-4 file:rounded-lg file:border-0 file:bg-zinc-100 file:px-4 file:py-2 file:text-sm file:font-medium file:text-zinc-800 hover:file:bg-zinc-200 dark:text-zinc-300 dark:file:bg-zinc-800 dark:file:text-zinc-100">
                        <p class="mt-2 text-xs text-zinc-500">JPG, PNG or WebP, up to 4MB. Recommended size <strong>1920 × 800</strong> px (wide landscape); the important part of the picture should be near the centre.</p>
                        <div wire:loading wire:target="image" class="mt-2 text-xs text-zinc-500">Uploading…</div>
                        <flux:error name="image" />
                    </div>

                    <flux:input wire:model="heading" label="Heading (optional)" placeholder="Shown instead of the default headline" />
                    <flux:textarea wire:model="subheading" label="Subheading (optional)" rows="2" />
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input wire:model="button_label" label="Button label (optional)" placeholder="e.g. Browse cars" />
                        <flux:input wire:model="button_url" label="Button link" placeholder="/cars or https://…" />
                    </div>

                    <div>
                        <label for="slide-overlay" class="mb-2 flex justify-between text-sm font-medium text-zinc-800 dark:text-white">
                            Overlay darkness <span class="text-zinc-500" x-text="$wire.overlay + '%'">{{ $overlay }}%</span>
                        </label>
                        <input id="slide-overlay" type="range" min="0" max="{{ \App\Models\HeroSlide::MAX_OVERLAY }}" step="5" wire:model="overlay" class="w-full accent-brand-600">
                        <p class="mt-1 text-xs text-zinc-500">Darker overlays keep white text readable on bright photos.</p>
                        <flux:error name="overlay" />
                    </div>

                    <flux:switch wire:model="is_active" label="Active (shown on the site)" />
                </div>

                {{-- Live preview --}}
                <div>
                    <p class="mb-2 text-sm font-medium text-zinc-800 dark:text-white">Preview</p>
                    @php
                        $previewUrl = null;
                        if ($image && method_exists($image, 'isPreviewable') && $image->isPreviewable()) {
                            $previewUrl = $image->temporaryUrl();
                        } elseif ($editing) {
                            $previewUrl = $editing->url();
                        }
                    @endphp
                    <div class="relative aspect-[12/5] overflow-hidden rounded-xl bg-zinc-900" data-test="slide-preview">
                        @if ($previewUrl)
                            <img src="{{ $previewUrl }}" alt="" class="absolute inset-0 size-full object-cover">
                        @else
                            <div class="absolute inset-0 flex items-center justify-center text-sm text-zinc-400">No image yet</div>
                        @endif
                        <div class="absolute inset-0 bg-black" :style="'opacity:' + ($wire.overlay / 100)" style="opacity: {{ $overlay / 100 }}"></div>
                        <div class="absolute inset-0 bg-gradient-to-r from-black/50 to-transparent"></div>
                        <div class="relative p-5 text-white">
                            <p class="font-display text-xl font-bold" x-text="$wire.heading || 'Default headline'">{{ $heading ?: 'Default headline' }}</p>
                            <p class="mt-1 max-w-sm text-xs text-white/80" x-text="$wire.subheading">{{ $subheading }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-2 border-t border-zinc-100 pt-5 dark:border-zinc-800">
                <flux:button wire:click="cancel">Cancel</flux:button>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save,image">Save slide</flux:button>
            </div>
        </form>
    @endif

    {{-- Slides grouped by page --}}
    @foreach ($pages as $value => $group)
        <section wire:key="page-{{ $value }}" data-test="page-group-{{ $value }}">
            <div class="mb-3 flex items-center justify-between">
                <flux:heading size="lg">{{ $group['page']->label() }}
                    <span class="ml-2 text-sm font-normal text-zinc-500">{{ $group['slides']->where('is_active', true)->count() }} active / {{ $group['slides']->count() }}</span>
                </flux:heading>
                <flux:button size="sm" variant="ghost" icon="plus" wire:click="create('{{ $value }}')">Add</flux:button>
            </div>

            @if ($group['slides']->isEmpty())
                <p class="rounded-xl border border-dashed border-zinc-300 p-6 text-center text-sm text-zinc-500 dark:border-zinc-700">No slides. This page shows its default hero.</p>
            @else
                <ul class="space-y-2">
                    @foreach ($group['slides'] as $slide)
                        <li wire:key="slide-{{ $slide->id }}" class="flex flex-col gap-4 rounded-xl border border-zinc-200 bg-white p-3 sm:flex-row sm:items-center dark:border-zinc-700 dark:bg-zinc-900 {{ $slide->is_active ? '' : 'opacity-60' }}">
                            <div class="relative aspect-[12/5] w-full shrink-0 overflow-hidden rounded-lg bg-zinc-800 sm:w-48">
                                <img src="{{ $slide->url() }}" alt="" class="size-full object-cover" loading="lazy">
                                <span class="absolute top-1.5 left-1.5 rounded bg-black/70 px-1.5 text-xs font-semibold text-white">#{{ $loop->iteration }}</span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium text-zinc-900 dark:text-white">{{ $slide->heading ?: 'No heading (default headline shown)' }}</p>
                                <p class="truncate text-sm text-zinc-500">{{ $slide->subheading }}</p>
                                <div class="mt-1 flex flex-wrap gap-2 text-xs text-zinc-500">
                                    <flux:badge size="sm" :color="$slide->is_active ? 'green' : 'zinc'">{{ $slide->is_active ? 'Active' : 'Inactive' }}</flux:badge>
                                    <span>Overlay {{ $slide->overlay }}%</span>
                                    @if ($slide->hasButton())
                                        <span>Button: “{{ $slide->button_label }}” → {{ $slide->button_url }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="flex shrink-0 items-center gap-1">
                                <flux:button size="sm" variant="ghost" icon="chevron-up" wire:click="moveUp({{ $slide->id }})" :disabled="$loop->first" aria-label="Move up" />
                                <flux:button size="sm" variant="ghost" icon="chevron-down" wire:click="moveDown({{ $slide->id }})" :disabled="$loop->last" aria-label="Move down" />
                                <flux:button size="sm" variant="ghost" :icon="$slide->is_active ? 'eye-slash' : 'eye'" wire:click="toggle({{ $slide->id }})">{{ $slide->is_active ? 'Deactivate' : 'Activate' }}</flux:button>
                                <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="edit({{ $slide->id }})" aria-label="Edit" />
                                <flux:button size="sm" variant="ghost" icon="trash" wire:click="delete({{ $slide->id }})" wire:confirm="Delete this slide and its image?" aria-label="Delete" class="text-red-600" />
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endforeach
</div>

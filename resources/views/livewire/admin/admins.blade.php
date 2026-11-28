<?php

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;
use Livewire\WithPagination;

/** Admin: manage other admins (super_admin only). */
new #[Layout('components.layouts.admin')] #[Title('Admins')] class extends Component {
    use WithPagination;

    public const PER_PAGE = 20;

    public string $search = '';
    public ?int $editingId = null;
    public string $newName = '';
    public string $newEmail = '';
    public string $newPassword = '';
    public string $newRole = User::ROLE_ADMIN;
    public ?int $deletingId = null;

    public function boot(): void
    {
        abort_unless(Gate::allows('manage-admins'), 403);
    }

    public function with(): array
    {
        return [
            'admins' => User::query()
                ->where(function ($q) {
                    $q->where('is_admin', true)
                      ->orWhere('role', User::ROLE_ADMIN)
                      ->orWhere('role', User::ROLE_SUPER_ADMIN);
                })
                ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%")
                    ->orWhere('email', 'like', "%{$this->search}%"))
                ->orderByDesc('created_at')
                ->paginate(self::PER_PAGE),
        ];
    }

    public function startCreate(): void
    {
        $this->reset(['newName', 'newEmail', 'newPassword', 'newRole', 'editingId']);
        $this->newRole = User::ROLE_ADMIN;
        $this->resetValidation();
        $this->modal('admin-form')->show();
    }

    public function startEdit(int $id): void
    {
        $admin = User::findOrFail($id);
        $this->editingId = $admin->id;
        $this->newName = $admin->name;
        $this->newEmail = $admin->email;
        $this->newPassword = '';
        $this->newRole = $admin->role ?? User::ROLE_ADMIN;
        $this->resetValidation();
        $this->modal('admin-form')->show();
    }

    public function save(): void
    {
        $this->validate([
            'newName' => ['required', 'string', 'max:255'],
            'newEmail' => ['required', 'email', 'max:255', 'unique:users,email,' . $this->editingId],
            'newPassword' => $this->editingId ? ['nullable', 'string', 'min:8'] : ['required', 'string', 'min:8'],
            'newRole' => ['required', 'in:' . User::ROLE_ADMIN . ',' . User::ROLE_SUPER_ADMIN],
        ]);

        if ($this->editingId) {
            $admin = User::findOrFail($this->editingId);

            // Prevent demoting the last super_admin
            if ($admin->isSuperAdmin() && $this->newRole !== User::ROLE_SUPER_ADMIN) {
                $superAdmins = User::where('role', User::ROLE_SUPER_ADMIN)->count();
                if ($superAdmins <= 1) {
                    $this->addError('newRole', 'Cannot demote the only super admin.');
                    return;
                }
            }

            $admin->name = $this->newName;
            $admin->email = $this->newEmail;
            $admin->role = $this->newRole;
            $admin->is_admin = $this->newRole === User::ROLE_SUPER_ADMIN || $this->newRole === User::ROLE_ADMIN;
            if ($this->newPassword) {
                $admin->password = $this->newPassword;
            }
            $admin->save();

            \App\Support\AdminLog::flash('admin.updated', $admin, "Admin {$admin->name} updated.");
        } else {
            $admin = User::create([
                'name' => $this->newName,
                'email' => $this->newEmail,
                'password' => $this->newPassword,
                'role' => $this->newRole,
                'is_admin' => $this->newRole === User::ROLE_SUPER_ADMIN || $this->newRole === User::ROLE_ADMIN,
                'verified_at' => now(),
            ]);

            \App\Support\AdminLog::flash('admin.created', $admin, "Admin {$admin->name} created.");
        }

        $this->reset('editingId', 'newName', 'newEmail', 'newPassword', 'newRole');
        $this->modal('admin-form')->close();
    }

    public function startDelete(int $id): void
    {
        $admin = User::findOrFail($id);

        // Prevent deleting yourself
        if ($admin->id === auth()->id()) {
            session()->flash('error', 'You cannot delete yourself.');
            return;
        }

        // Prevent deleting the last super_admin
        if ($admin->isSuperAdmin()) {
            $superAdmins = User::where('role', User::ROLE_SUPER_ADMIN)->count();
            if ($superAdmins <= 1) {
                session()->flash('error', 'Cannot delete the only super admin.');
                return;
            }
        }

        $this->deletingId = $admin->id;
        $this->modal('admin-delete')->show();
    }

    public function delete(): void
    {
        $admin = User::findOrFail($this->deletingId);
        $name = $admin->name;
        $admin->delete();

        $this->reset('deletingId');
        $this->modal('admin-delete')->close();
        \App\Support\AdminLog::flash('admin.deleted', null, "Admin {$name} deleted.");
    }
}; ?>

<div class="mx-auto w-full max-w-6xl space-y-8">
    <div class="flex items-center justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">Admins</flux:heading>
            <flux:subheading>Manage admin users. Only super admins can create or modify admins.</flux:subheading>
        </div>
        <flux:button icon="user-plus" wire:click="startCreate">Add Admin</flux:button>
    </div>

    @if (session('status'))
        <flux:callout variant="success" icon="check-circle" :heading="session('status')" data-test="admin-flash" />
    @endif
    @if (session('error'))
        <flux:callout variant="danger" icon="exclamation-triangle" :heading="session('error')" />
    @endif

    <div class="rounded-2xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        <div class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
            <flux:input wire:model.live.debounce.300ms="search" placeholder="Search by name or email" icon="magnifying-glass" clearable />
        </div>

        @if ($admins->isEmpty())
            <p class="px-5 py-12 text-center text-sm text-zinc-500 dark:text-zinc-400">No admins found.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[40rem] text-left text-sm">
                    <thead class="border-b border-zinc-200 text-xs text-zinc-500 uppercase dark:border-zinc-700">
                        <tr>
                            <th class="px-4 py-3 font-medium">Admin</th>
                            <th class="px-4 py-3 font-medium">Role</th>
                            <th class="px-4 py-3 font-medium">Verified Seller</th>
                            <th class="px-4 py-3 font-medium">Created</th>
                            <th class="px-4 py-3"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($admins as $admin)
                            <tr wire:key="admin-{{ $admin->id }}">
                                <td class="px-4 py-3">
                                    <span class="font-medium text-zinc-900 dark:text-white">{{ $admin->name }}</span>
                                    <br><span class="text-xs text-zinc-500">{{ $admin->email }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($admin->isSuperAdmin())
                                        <flux:badge color="violet">Super Admin</flux:badge>
                                    @elseif ($admin->isAdmin())
                                        <flux:badge color="blue">Admin</flux:badge>
                                    @else
                                        <flux:badge color="zinc">User</flux:badge>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($admin->isVerifiedSeller())
                                        <flux:badge color="emerald" icon="check-badge">Yes</flux:badge>
                                    @else
                                        <flux:badge color="zinc">No</flux:badge>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-zinc-600 dark:text-zinc-400">{{ $admin->created_at->format('j M Y') }}</td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <flux:button size="sm" variant="ghost" icon="pencil" wire:click="startEdit({{ $admin->id }})" data-test="edit-admin-{{ $admin->id }}">Edit</flux:button>
                                        <flux:button size="sm" variant="ghost" color="red" icon="trash" wire:click="startDelete({{ $admin->id }})" data-test="delete-admin-{{ $admin->id }}">Delete</flux:button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-zinc-200 px-5 py-4 dark:border-zinc-800">
                {{ $admins->links() }}
            </div>
        @endif
    </div>

    <flux:modal name="admin-form" class="w-full max-w-md">
        <form wire:submit="save" class="space-y-5">
            <div>
                <flux:heading size="lg">{{ $editingId ? 'Edit Admin' : 'Create Admin' }}</flux:heading>
                <flux:subheading>{{ $editingId ? 'Update admin details.' : 'Create a new admin user.' }}</flux:subheading>
            </div>

            <flux:input wire:model="newName" label="Name" placeholder="John Doe" required autocomplete="name" />

            <flux:input wire:model="newEmail" type="email" label="Email" placeholder="admin@example.com" required autocomplete="email" />
            @error('newEmail')
                <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror

            <flux:input wire:model="newPassword" type="password" label="Password" placeholder="Minimum 8 characters" autocomplete="new-password" :required="! $editingId" />
            @error('newPassword')
                <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror

            <flux:select wire:model="newRole" label="Role" required>
                <flux:select.option value="{{ \App\Models\User::ROLE_ADMIN }}">Admin</flux:select.option>
                <flux:select.option value="{{ \App\Models\User::ROLE_SUPER_ADMIN }}">Super Admin</flux:select.option>
            </flux:select>
            @error('newRole')
                <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror

            <div class="flex justify-end gap-2 border-t border-zinc-100 pt-4 dark:border-zinc-800">
                <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">{{ $editingId ? 'Update' : 'Create' }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="admin-delete" class="w-full max-w-md">
        <form wire:submit="delete" class="space-y-5">
            <div>
                <flux:heading size="lg">Delete Admin</flux:heading>
                <flux:subheading>Are you sure you want to delete this admin? This action cannot be undone.</flux:subheading>
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                <flux:button type="submit" variant="danger">Delete</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
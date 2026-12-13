<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

class UserRoleManager extends Component
{
    use WithPagination;

    private const ALLOWED_ROLES = ['admin', 'manager', 'customer'];

    public string $search = '';

    public string $roleFilter = 'all';

    public string $statusFilter = 'all';

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    public function updatedSearch(): void
    {
        $this->resetPage('usersPage');
    }

    public function updatedRoleFilter(): void
    {
        $this->resetPage('usersPage');
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage('usersPage');
    }

    public function toggleActive(int $userId): void
    {
        $user = User::findOrFail($userId);

        if ($user->id === Auth::id()) {
            $this->statusMessage = null;
            $this->errorMessage = 'You cannot deactivate your own currently signed-in account.';

            return;
        }

        $user->update(['is_active' => ! $user->is_active]);

        $this->errorMessage = null;
        $this->statusMessage = "Account \"{$user->email}\" is now ".($user->is_active ? 'active' : 'deactivated').'.';
    }

    public function updateRole(int $userId, string $roleName): void
    {
        if (! in_array($roleName, self::ALLOWED_ROLES, true)) {
            $this->statusMessage = null;
            $this->errorMessage = 'Invalid role selected.';

            return;
        }

        $user = User::findOrFail($userId);

        if ($user->id === Auth::id() && $roleName !== 'admin') {
            $this->statusMessage = null;
            $this->errorMessage = 'You cannot remove your own admin role while signed in.';

            return;
        }

        $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        $user->syncRoles([$role]);

        $this->errorMessage = null;
        $this->statusMessage = "Updated {$user->email} to role \"{$roleName}\".";
    }

    public function render()
    {
        $users = User::query()
            ->with(['roles', 'info'])
            ->when($this->roleFilter !== 'all', fn ($q) => $q->role($this->roleFilter))
            ->when($this->statusFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($this->statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhereHas('info', fn ($iq) => $iq->where('phone_number', 'like', $term)));
            })
            ->orderBy('name')
            ->paginate(10, ['*'], 'usersPage');

        return view('livewire.admin.user-role-manager', [
            'users' => $users,
            'availableRoles' => self::ALLOWED_ROLES,
        ]);
    }
}

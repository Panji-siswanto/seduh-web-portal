<?php

namespace App\Livewire\Operations;

use App\Models\Supplier;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class SupplierManager extends Component
{
    use WithPagination;

    public function boot(): void
    {
        abort_unless(Auth::user()?->can('manage-suppliers-restocks'), 403);
    }

    public string $search = '';

    public string $statusFilter = 'all';

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $contact_person = '';

    public string $phone = '';

    public string $email = '';

    public string $address = '';

    public bool $is_active = true;

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    public function updatedSearch(): void
    {
        $this->resetPage('suppliersPage');
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage('suppliersPage');
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEditModal(int $supplierId): void
    {
        $supplier = Supplier::findOrFail($supplierId);

        $this->resetValidation();
        $this->statusMessage = null;
        $this->errorMessage = null;

        $this->editingId = $supplier->id;
        $this->name = $supplier->name;
        $this->contact_person = $supplier->contact_person ?? '';
        $this->phone = $supplier->phone ?? '';
        $this->email = $supplier->email ?? '';
        $this->address = $supplier->address ?? '';
        $this->is_active = (bool) $supplier->is_active;
        $this->showModal = true;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:160'],
            'address' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ]);

        $payload = [
            'name' => trim($validated['name']),
            'contact_person' => trim($validated['contact_person'] ?? '') ?: null,
            'phone' => trim($validated['phone'] ?? '') ?: null,
            'email' => trim($validated['email'] ?? '') ?: null,
            'address' => trim($validated['address'] ?? '') ?: null,
            'is_active' => (bool) $validated['is_active'],
        ];

        if ($this->editingId) {
            Supplier::findOrFail($this->editingId)->update($payload);
            $this->statusMessage = 'Supplier updated successfully.';
        } else {
            Supplier::create($payload);
            $this->statusMessage = 'Supplier created successfully.';
        }

        $this->errorMessage = null;
        $this->showModal = false;
        $this->resetForm(keepFlash: true);
    }

    public function toggleActive(int $supplierId): void
    {
        $supplier = Supplier::findOrFail($supplierId);
        $supplier->update(['is_active' => ! $supplier->is_active]);

        $this->errorMessage = null;
        $this->statusMessage = $supplier->is_active
            ? "Supplier '{$supplier->name}' activated."
            : "Supplier '{$supplier->name}' deactivated.";
    }

    public function deleteSupplier(int $supplierId): void
    {
        $supplier = Supplier::findOrFail($supplierId);

        if ($supplier->restocks()->exists()) {
            $this->statusMessage = null;
            $this->errorMessage = "Cannot delete '{$supplier->name}' because restock batches reference it. Deactivate it instead.";

            return;
        }

        $name = $supplier->name;
        $supplier->delete();

        $this->errorMessage = null;
        $this->statusMessage = "Supplier '{$name}' deleted.";
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetValidation();
    }

    private function resetForm(bool $keepFlash = false): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->name = '';
        $this->contact_person = '';
        $this->phone = '';
        $this->email = '';
        $this->address = '';
        $this->is_active = true;

        if (! $keepFlash) {
            $this->statusMessage = null;
            $this->errorMessage = null;
        }
    }

    public function render()
    {
        $suppliers = Supplier::query()
            ->withCount('restocks')
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', $term)
                        ->orWhere('contact_person', 'like', $term)
                        ->orWhere('phone', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->when($this->statusFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($this->statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(10, ['*'], 'suppliersPage');

        return view('livewire.operations.supplier-manager', [
            'suppliers' => $suppliers,
        ]);
    }
}
<?php

namespace App\Livewire\Admin;

use App\Models\PickupPoint;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class PickupPointManager extends Component
{
    public function boot(): void
    {
        abort_unless(Auth::user()?->can('manage-cms'), 403);
    }

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $location_detail = '';

    public string $open_time = '08:00';

    public string $close_time = '17:00';

    public bool $is_active = true;

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEditModal(int $pickupPointId): void
    {
        $point = PickupPoint::findOrFail($pickupPointId);

        $this->resetValidation();
        $this->statusMessage = null;
        $this->errorMessage = null;

        $this->editingId = $point->id;
        $this->name = $point->name;
        $this->location_detail = (string) ($point->location_detail ?? '');
        $this->open_time = $point->open_time ? substr($point->open_time, 0, 5) : '08:00';
        $this->close_time = $point->close_time ? substr($point->close_time, 0, 5) : '17:00';
        $this->is_active = $point->is_active;
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetValidation();
    }

    public function save(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'location_detail' => ['nullable', 'string', 'max:255'],
            'open_time' => ['nullable', 'date_format:H:i'],
            'close_time' => ['nullable', 'date_format:H:i'],
            'is_active' => ['boolean'],
        ]);

        $payload = [
            'name' => $validated['name'],
            'location_detail' => $validated['location_detail'] !== '' ? $validated['location_detail'] : null,
            'open_time' => $this->open_time !== '' ? $this->open_time.':00' : null,
            'close_time' => $this->close_time !== '' ? $this->close_time.':00' : null,
            'is_active' => $validated['is_active'],
        ];

        if ($this->editingId) {
            $point = PickupPoint::findOrFail($this->editingId);
            $point->update($payload);
            $this->statusMessage = "Pickup point \"{$point->name}\" updated.";
        } else {
            $point = PickupPoint::create($payload);
            $this->statusMessage = "Pickup point \"{$point->name}\" created.";
        }

        $this->errorMessage = null;
        $this->showModal = false;
        $this->resetForm();
    }

    public function toggleActive(int $pickupPointId): void
    {
        $point = PickupPoint::findOrFail($pickupPointId);
        $point->update(['is_active' => ! $point->is_active]);

        $this->errorMessage = null;
        $this->statusMessage = "Pickup point \"{$point->name}\" is now ".($point->is_active ? 'active' : 'closed').'.';
    }

    public function deletePickupPoint(int $pickupPointId): void
    {
        $point = PickupPoint::findOrFail($pickupPointId);

        if ($point->orders()->exists()) {
            $this->statusMessage = null;
            $this->errorMessage = "Cannot delete \"{$point->name}\" because past orders reference this booth. Set it to Closed instead.";

            return;
        }

        $name = $point->name;
        $point->delete();

        $this->errorMessage = null;
        $this->statusMessage = "Pickup point \"{$name}\" deleted.";
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->name = '';
        $this->location_detail = '';
        $this->open_time = '08:00';
        $this->close_time = '17:00';
        $this->is_active = true;
    }

    public function render()
    {
        return view('livewire.admin.pickup-point-manager', [
            'pickupPoints' => PickupPoint::withCount('orders')->orderBy('name')->get(),
        ]);
    }
}

<?php

namespace App\Livewire\Customer;

use App\Models\Address;
use App\Models\City;
use App\Models\Province;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

class AddressBook extends Component
{
    public bool $showModal = false;

    public ?int $editingId = null;

    public string $label = '';

    public string $recipient_name = '';

    public string $recipient_phone = '';

    public string $province_id = '';

    public string $city_id = '';

    public string $street_line = '';

    public string $district = '';

    public string $postal_code = '';

    public bool $is_default = false;

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    public function updatedProvinceId(): void
    {
        $this->city_id = '';
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->recipient_name = Auth::user()?->name ?? '';
        $this->recipient_phone = Auth::user()?->contactPhone() ?? '';
        $this->is_default = ! Address::where('user_id', Auth::id())->exists();
        $this->showModal = true;
    }

    public function openEditModal(int $addressId): void
    {
        $address = Address::where('user_id', Auth::id())
            ->with('city')
            ->whereKey($addressId)
            ->first();

        if (! $address) {
            $this->statusMessage = null;
            $this->errorMessage = 'Address not found.';

            return;
        }

        $this->resetValidation();
        $this->statusMessage = null;
        $this->errorMessage = null;

        $this->editingId = $address->id;
        $this->label = $address->label;
        $this->recipient_name = $address->recipient_name;
        $this->recipient_phone = $address->recipient_phone;
        $this->province_id = (string) ($address->city?->province_id ?? '');
        $this->city_id = (string) $address->city_id;
        $this->street_line = $address->street_line;
        $this->district = $address->district;
        $this->postal_code = $address->postal_code;
        $this->is_default = (bool) $address->is_default;
        $this->showModal = true;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'label' => ['required', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:120'],
            'recipient_phone' => ['required', 'string', 'max:20'],
            'province_id' => ['required', 'integer', 'exists:provinces,id'],
            'city_id' => [
                'required',
                'integer',
                Rule::exists('cities', 'id')->where('province_id', (int) $this->province_id),
            ],
            'street_line' => ['required', 'string', 'max:500'],
            'district' => ['required', 'string', 'max:100'],
            'postal_code' => ['required', 'string', 'max:10'],
            'is_default' => ['boolean'],
        ]);

        $userId = Auth::id();

        DB::transaction(function () use ($validated, $userId) {
            $hasExisting = Address::where('user_id', $userId)->exists();
            $makeDefault = (bool) $validated['is_default'] || ! $hasExisting;

            if ($makeDefault) {
                Address::where('user_id', $userId)->update(['is_default' => false]);
            }

            $payload = [
                'user_id' => $userId,
                'city_id' => (int) $validated['city_id'],
                'label' => trim($validated['label']),
                'recipient_name' => trim($validated['recipient_name']),
                'recipient_phone' => trim($validated['recipient_phone']),
                'street_line' => trim($validated['street_line']),
                'district' => trim($validated['district']),
                'postal_code' => trim($validated['postal_code']),
                'is_default' => $makeDefault,
            ];

            if ($this->editingId) {
                $address = Address::where('user_id', $userId)
                    ->whereKey($this->editingId)
                    ->firstOrFail();

                $address->update($payload);
            } else {
                Address::create($payload);
            }

            if (! Address::where('user_id', $userId)->where('is_default', true)->exists()) {
                Address::where('user_id', $userId)->latest('id')->first()?->update(['is_default' => true]);
            }
        });

        $this->showModal = false;
        $this->errorMessage = null;
        $this->statusMessage = $this->editingId ? 'Saved address updated.' : 'New delivery address added.';
        $this->resetForm(keepFlash: true);
    }

    public function setDefault(int $addressId): void
    {
        $userId = Auth::id();
        $address = Address::where('user_id', $userId)->whereKey($addressId)->first();

        if (! $address) {
            $this->statusMessage = null;
            $this->errorMessage = 'Address not found.';

            return;
        }

        DB::transaction(function () use ($userId, $address) {
            Address::where('user_id', $userId)->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });

        $this->errorMessage = null;
        $this->statusMessage = "'{$address->label}' set as your default delivery address.";
    }

    public function deleteAddress(int $addressId): void
    {
        $userId = Auth::id();
        $address = Address::where('user_id', $userId)->whereKey($addressId)->first();

        if (! $address) {
            $this->statusMessage = null;
            $this->errorMessage = 'Address not found.';

            return;
        }

        $wasDefault = $address->is_default;
        $label = $address->label;

        DB::transaction(function () use ($userId, $address, $wasDefault) {
            $address->delete();

            if ($wasDefault) {
                Address::where('user_id', $userId)->latest('id')->first()?->update(['is_default' => true]);
            }
        });

        $this->errorMessage = null;
        $this->statusMessage = "Address '{$label}' removed.";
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
        $this->label = '';
        $this->recipient_name = '';
        $this->recipient_phone = '';
        $this->province_id = '';
        $this->city_id = '';
        $this->street_line = '';
        $this->district = '';
        $this->postal_code = '';
        $this->is_default = false;

        if (! $keepFlash) {
            $this->statusMessage = null;
            $this->errorMessage = null;
        }
    }

    public function render()
    {
        $addresses = Address::where('user_id', Auth::id())
            ->with('city.province')
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get();

        $provinces = Province::orderBy('name')->get();
        $cities = $this->province_id !== ''
            ? City::where('province_id', (int) $this->province_id)->orderBy('name')->get()
            : collect();

        return view('livewire.customer.address-book', [
            'addresses' => $addresses,
            'provinces' => $provinces,
            'cities' => $cities,
        ]);
    }
}
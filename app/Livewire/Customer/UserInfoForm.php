<?php

namespace App\Livewire\Customer;

use App\Enums\Gender;
use App\Models\UserInfo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

class UserInfoForm extends Component
{
    public string $phone_number = '';

    public string $gender = '';

    public string $birth_date = '';

    public ?string $statusMessage = null;

    public function mount(): void
    {
        $user = Auth::user();
        $user?->loadMissing('info');
        $info = $user?->info;

        $this->phone_number = (string) ($info?->phone_number ?? $user?->phone ?? '');
        $this->gender = $info?->gender?->value ?? '';
        $this->birth_date = $info?->birth_date?->format('Y-m-d') ?? '';
    }

    public function save(): void
    {
        $this->phone_number = trim(preg_replace('/\s+/', ' ', $this->phone_number) ?? '');
        $this->gender = trim($this->gender);
        $this->birth_date = trim($this->birth_date);

        $genderValues = array_map(fn (Gender $g) => $g->value, Gender::cases());

        $validated = $this->validate([
            'phone_number' => ['nullable', 'string', 'max:20', 'regex:/^(\+62|62|0)[0-9\-\s]{7,16}$/'],
            'gender' => ['nullable', 'string', Rule::in($genderValues)],
            'birth_date' => ['nullable', 'date', 'before:today', 'after:1900-01-01'],
        ]);

        $phone = ($validated['phone_number'] ?? '') !== '' ? trim((string) $validated['phone_number']) : null;
        $gender = ($validated['gender'] ?? '') !== '' ? (string) $validated['gender'] : null;
        $birthDate = ($validated['birth_date'] ?? '') !== '' ? (string) $validated['birth_date'] : null;

        $user = Auth::user();

        if (! $user) {
            return;
        }

        DB::transaction(function () use ($user, $phone, $gender, $birthDate) {
            if ($phone === null && $gender === null && $birthDate === null) {
                $user->info()->delete();
                $user->update(['phone' => null]);
                $this->statusMessage = __('seduh.user_info.cleared_notice');

                return;
            }

            UserInfo::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'phone_number' => $phone,
                    'gender' => $gender,
                    'birth_date' => $birthDate,
                ]
            );

            $user->update(['phone' => $phone]);
            $this->statusMessage = __('seduh.user_info.saved_notice');
        });
    }

    public function clearInfo(): void
    {
        $user = Auth::user();

        if (! $user) {
            return;
        }

        $this->resetValidation();

        DB::transaction(function () use ($user) {
            $user->info()->delete();
            $user->update(['phone' => null]);
        });

        $this->phone_number = '';
        $this->gender = '';
        $this->birth_date = '';
        $this->statusMessage = __('seduh.user_info.cleared_notice');
    }

    public function render()
    {
        $user = Auth::user();
        $hasPersistedInfo = $user ? $user->info()->exists() : false;

        return view('livewire.customer.user-info-form', [
            'genders' => Gender::cases(),
            'hasPersistedInfo' => $hasPersistedInfo,
        ]);
    }
}

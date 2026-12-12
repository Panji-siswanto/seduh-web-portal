<?php

namespace App\Livewire\Operations;

use App\Enums\VoucherDiscountType;
use App\Models\OrderVoucher;
use App\Models\Voucher;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class VoucherManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'all';

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $code = '';

    public string $name = '';

    public string $discount_type = 'percentage';

    public string $discount_value = '10';

    public string $max_discount_amount = '';

    public string $min_order_subtotal = '0';

    public string $usage_limit = '';

    public string $usage_limit_per_user = '';

    public string $starts_at = '';

    public string $ends_at = '';

    public bool $is_active = true;

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    public function updatedSearch(): void
    {
        $this->resetPage('vouchersPage');
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage('vouchersPage');
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEditModal(int $voucherId): void
    {
        $voucher = Voucher::findOrFail($voucherId);

        $this->resetValidation();
        $this->statusMessage = null;
        $this->errorMessage = null;

        $this->editingId = $voucher->id;
        $this->code = $voucher->code;
        $this->name = $voucher->name;
        $this->discount_type = $voucher->discount_type->value;
        $this->discount_value = (string) $voucher->discount_value;
        $this->max_discount_amount = $voucher->max_discount_amount !== null ? (string) $voucher->max_discount_amount : '';
        $this->min_order_subtotal = (string) $voucher->min_order_subtotal;
        $this->usage_limit = $voucher->usage_limit !== null ? (string) $voucher->usage_limit : '';
        $this->usage_limit_per_user = $voucher->usage_limit_per_user !== null ? (string) $voucher->usage_limit_per_user : '';
        $this->starts_at = $voucher->starts_at?->format('Y-m-d\TH:i') ?? '';
        $this->ends_at = $voucher->ends_at?->format('Y-m-d\TH:i') ?? '';
        $this->is_active = $voucher->is_active;
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->code = strtoupper(trim($this->code));
        $typeValues = array_map(fn (VoucherDiscountType $t) => $t->value, VoucherDiscountType::cases());

        $isPercentage = $this->discount_type === VoucherDiscountType::Percentage->value;

        $validated = $this->validate([
            'code' => [
                'required',
                'string',
                'max:40',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('vouchers', 'code')->ignore($this->editingId),
            ],
            'name' => ['required', 'string', 'max:120'],
            'discount_type' => ['required', 'string', Rule::in($typeValues)],
            'discount_value' => $isPercentage
                ? ['required', 'integer', 'min:1', 'max:100']
                : ['required', 'integer', 'min:1000', 'max:10000000'],
            'max_discount_amount' => ['nullable', 'integer', 'min:1000'],
            'min_order_subtotal' => ['required', 'integer', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'usage_limit_per_user' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['boolean'],
        ]);

        $payload = [
            'code' => $validated['code'],
            'name' => trim($validated['name']),
            'discount_type' => $validated['discount_type'],
            'discount_value' => (int) $validated['discount_value'],
            'max_discount_amount' => $isPercentage && $validated['max_discount_amount'] !== null && $validated['max_discount_amount'] !== ''
                ? (int) $validated['max_discount_amount']
                : null,
            'min_order_subtotal' => (int) $validated['min_order_subtotal'],
            'usage_limit' => $validated['usage_limit'] !== null && $validated['usage_limit'] !== ''
                ? (int) $validated['usage_limit']
                : null,
            'usage_limit_per_user' => $validated['usage_limit_per_user'] !== null && $validated['usage_limit_per_user'] !== ''
                ? (int) $validated['usage_limit_per_user']
                : null,
            'starts_at' => $validated['starts_at'] ?: null,
            'ends_at' => $validated['ends_at'] ?: null,
            'is_active' => (bool) $validated['is_active'],
        ];

        if ($this->editingId) {
            $voucher = Voucher::findOrFail($this->editingId);
            $voucher->update($payload);
            $this->statusMessage = "Voucher \"{$voucher->code}\" updated.";
        } else {
            $voucher = Voucher::create($payload);
            $this->statusMessage = "Voucher \"{$voucher->code}\" created.";
        }

        $this->errorMessage = null;
        $this->showModal = false;
        $this->resetForm();
    }

    public function toggleActive(int $voucherId): void
    {
        $voucher = Voucher::findOrFail($voucherId);
        $voucher->update(['is_active' => ! $voucher->is_active]);

        $this->errorMessage = null;
        $this->statusMessage = "Voucher \"{$voucher->code}\" is now ".($voucher->is_active ? 'active' : 'inactive').'.';
    }

    public function deleteVoucher(int $voucherId): void
    {
        $voucher = Voucher::findOrFail($voucherId);

        if ($voucher->orderVouchers()->exists()) {
            $this->statusMessage = null;
            $this->errorMessage = "Cannot delete voucher \"{$voucher->code}\" because it has been redeemed on existing orders. Deactivate it instead.";

            return;
        }

        $code = $voucher->code;
        $voucher->delete();

        $this->errorMessage = null;
        $this->statusMessage = "Voucher \"{$code}\" deleted.";
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->code = '';
        $this->name = '';
        $this->discount_type = VoucherDiscountType::Percentage->value;
        $this->discount_value = '10';
        $this->max_discount_amount = '';
        $this->min_order_subtotal = '0';
        $this->usage_limit = '';
        $this->usage_limit_per_user = '1';
        $this->starts_at = '';
        $this->ends_at = '';
        $this->is_active = true;
    }

    public function render()
    {
        $vouchers = Voucher::query()
            ->withCount('orderVouchers')
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(fn ($q) => $q->where('code', 'like', $term)
                    ->orWhere('name', 'like', $term));
            })
            ->when($this->statusFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($this->statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($this->statusFilter === 'valid_now', fn ($q) => $q->valid())
            ->latest('id')
            ->paginate(10, ['*'], 'vouchersPage');

        return view('livewire.operations.voucher-manager', [
            'vouchers' => $vouchers,
            'discountTypes' => VoucherDiscountType::cases(),
            'summary' => [
                'total' => Voucher::count(),
                'valid_now' => Voucher::valid()->count(),
                'redemptions' => OrderVoucher::count(),
            ],
        ]);
    }
}
<div class="space-y-6">
    @if ($statusMessage)
        <div class="rounded-2xl bg-seaweed-50 border border-seaweed-200 px-5 py-3.5 text-sm font-medium text-seaweed-800 flex items-center justify-between gap-4">
            <span>{{ $statusMessage }}</span>
            <button type="button" wire:click="$set('statusMessage', null)" class="text-xs font-bold uppercase tracking-wider text-seaweed-700 hover:underline">Dismiss</button>
        </div>
    @endif

    @if ($errorMessage)
        <div class="rounded-2xl bg-red-50 border border-red-200 px-5 py-3.5 text-sm font-medium text-red-800 flex items-center justify-between gap-4">
            <span>{{ $errorMessage }}</span>
            <button type="button" wire:click="$set('errorMessage', null)" class="text-xs font-bold uppercase tracking-wider text-red-700 hover:underline">Dismiss</button>
        </div>
    @endif

    {{-- Summary Strip --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-5 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-coffee-500">Total Vouchers</p>
            <p class="font-serif text-3xl font-bold text-coffee-950 mt-1">{{ $summary['total'] }}</p>
        </div>
        <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-5 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-seaweed-700">Active &amp; Valid Now</p>
            <p class="font-serif text-3xl font-bold text-seaweed-700 mt-1">{{ $summary['valid_now'] }}</p>
        </div>
        <div class="rounded-3xl bg-cream-50 border border-coffee-200 p-5 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-coffee-500">Total Redemptions</p>
            <p class="font-serif text-3xl font-bold text-coffee-950 mt-1">{{ $summary['redemptions'] }}</p>
        </div>
    </div>

    {{-- Filters & Create Action --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex flex-col sm:flex-row sm:items-center gap-3 flex-1">
            <input type="search"
                   wire:model.live.debounce.300ms="search"
                   placeholder="Search voucher code or promo name..."
                   class="flex-1 rounded-xl border-coffee-200 bg-cream-50 text-sm text-coffee-950 placeholder-coffee-400 focus:border-seaweed-600 focus:ring-seaweed-600">

            <select wire:model.live="statusFilter"
                    class="sm:w-48 rounded-xl border-coffee-200 bg-cream-50 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                <option value="all">All Vouchers</option>
                <option value="valid_now">Valid Now</option>
                <option value="active">Active Flag</option>
                <option value="inactive">Inactive Only</option>
            </select>
        </div>

        <button type="button"
                wire:click="openCreateModal"
                class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 shadow-sm transition shrink-0">
            + Create Voucher
        </button>
    </div>

    {{-- Vouchers Table --}}
    <div class="rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-coffee-200 text-sm">
                <thead class="bg-cream-200/70 text-coffee-700 text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5 text-left font-bold">Code &amp; Promo Name</th>
                        <th class="px-5 py-3.5 text-left font-bold">Discount Rule</th>
                        <th class="px-5 py-3.5 text-left font-bold">Usage &amp; Window</th>
                        <th class="px-5 py-3.5 text-center font-bold">Status</th>
                        <th class="px-5 py-3.5 text-right font-bold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-coffee-200/70">
                    @forelse ($vouchers as $voucher)
                        <tr wire:key="voucher-{{ $voucher->id }}" class="hover:bg-cream-100/70 transition">
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="inline-block px-2.5 py-0.5 rounded-lg bg-coffee-900 text-cream-50 font-mono text-xs font-bold tracking-wider">
                                        {{ $voucher->code }}
                                    </span>
                                    @if (filled($voucher->name_id))
                                        <span class="px-2 py-0.5 rounded-full bg-seaweed-100 text-seaweed-800 text-[10px] font-bold uppercase tracking-wider">
                                            ID
                                        </span>
                                    @endif
                                </div>
                                <div class="font-semibold text-coffee-950 mt-1">{{ $voucher->name }}</div>
                                @if (filled($voucher->name_id))
                                    <div class="text-xs text-coffee-600 mt-0.5">ID: {{ $voucher->name_id }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-xs">
                                <div class="font-bold text-coffee-950">
                                    @if ($voucher->discount_type === \App\Enums\VoucherDiscountType::Percentage)
                                        {{ $voucher->discount_value }}% Off
                                        @if ($voucher->max_discount_amount)
                                            <span class="text-coffee-600 font-normal">(max Rp {{ number_format($voucher->max_discount_amount, 0, ',', '.') }})</span>
                                        @endif
                                    @else
                                        Rp {{ number_format($voucher->discount_value, 0, ',', '.') }} Flat Off
                                    @endif
                                </div>
                                <div class="text-coffee-600 mt-0.5">
                                    Min. order Rp {{ number_format($voucher->min_order_subtotal, 0, ',', '.') }}
                                </div>
                            </td>
                            <td class="px-5 py-4 text-xs text-coffee-700">
                                <div>
                                    Used: <strong class="text-coffee-950">{{ $voucher->order_vouchers_count }}</strong>
                                    / {{ $voucher->usage_limit ?? 'Unlimited' }}
                                    @if ($voucher->usage_limit_per_user)
                                        &middot; {{ $voucher->usage_limit_per_user }}/user
                                    @endif
                                </div>
                                <div class="text-[11px] text-coffee-500 mt-0.5">
                                    @if ($voucher->starts_at || $voucher->ends_at)
                                        {{ $voucher->starts_at?->format('d M Y H:i') ?? 'Now' }} &ndash; {{ $voucher->ends_at?->format('d M Y H:i') ?? 'No Expiry' }}
                                    @else
                                        Always valid while active
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-4 text-center">
                                <button type="button"
                                        wire:click="toggleActive({{ $voucher->id }})"
                                        class="px-3 py-1 rounded-full text-xs font-bold transition {{ $voucher->is_active ? 'bg-seaweed-100 text-seaweed-800 hover:bg-seaweed-200' : 'bg-coffee-200/70 text-coffee-700 hover:bg-coffee-200' }}">
                                    {{ $voucher->is_active ? 'Active' : 'Inactive' }}
                                </button>
                            </td>
                            <td class="px-5 py-4 text-right space-x-1.5 whitespace-nowrap">
                                <button type="button"
                                        wire:click="openEditModal({{ $voucher->id }})"
                                        class="px-3 py-1.5 rounded-lg border border-coffee-200 bg-cream-100 text-xs font-semibold text-coffee-900 hover:bg-cream-200 transition">
                                    Edit
                                </button>
                                <button type="button"
                                        wire:click="deleteVoucher({{ $voucher->id }})"
                                        wire:confirm="Delete voucher {{ $voucher->code }}?"
                                        class="px-3 py-1.5 rounded-lg border border-red-200 bg-red-50 text-xs font-semibold text-red-700 hover:bg-red-100 transition">
                                    Delete
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-coffee-600">
                                No promo vouchers found. Create your first voucher to run campus discounts.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($vouchers->hasPages())
            <div class="px-5 py-4 border-t border-coffee-200 bg-cream-100/50">
                {{ $vouchers->links() }}
            </div>
        @endif
    </div>

    {{-- Create / Edit Modal --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-coffee-950/60 backdrop-blur-sm overflow-y-auto">
            <div class="w-full max-w-2xl rounded-3xl bg-cream-50 border border-coffee-200 shadow-2xl overflow-hidden my-8">
                <div class="px-6 py-5 bg-coffee-900 text-cream-50 flex items-center justify-between">
                    <h3 class="font-serif text-2xl font-bold">{{ $editingId ? 'Edit Promo Voucher' : 'New Promo Voucher' }}</h3>
                    <button type="button" wire:click="closeModal" class="text-cream-200 hover:text-cream-50 text-sm font-bold">Close</button>
                </div>

                <form wire:submit="save" class="p-6 space-y-4 overflow-y-auto max-h-[80vh]">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Voucher Code *</label>
                            <input type="text" wire:model="code" placeholder="SEDUH10" class="w-full rounded-xl border-coffee-200 bg-white font-mono uppercase text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            @error('code') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Promo Name (EN) *</label>
                            <input type="text" wire:model="name" placeholder="BINUS Welcome 10% Off" class="w-full rounded-xl border-coffee-200 bg-white text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="rounded-2xl border border-seaweed-200 bg-seaweed-50/60 p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-seaweed-800">Indonesian Translation (ID)</p>
                                <p class="text-[11px] text-coffee-600">Optional — falls back to English if blank. Edit anytime after auto-fill.</p>
                            </div>
                            <button type="button"
                                    wire:click="autoFillIndonesian"
                                    wire:loading.attr="disabled"
                                    wire:target="autoFillIndonesian"
                                    class="px-3 py-1.5 rounded-lg bg-coffee-900 text-cream-50 text-[11px] font-bold uppercase tracking-wider hover:bg-coffee-800 transition shrink-0">
                                <span wire:loading.remove wire:target="autoFillIndonesian">Auto-fill ID</span>
                                <span wire:loading wire:target="autoFillIndonesian">Translating...</span>
                            </button>
                        </div>

                        @if ($translationNotice)
                            <p class="text-[11px] font-medium text-coffee-800 bg-white border border-seaweed-200 rounded-lg px-3 py-1.5">{{ $translationNotice }}</p>
                        @endif

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-coffee-700 mb-1">Promo Name (ID)</label>
                            <input type="text"
                                   wire:model="name_id"
                                   placeholder="Nama promo dalam Bahasa Indonesia..."
                                   class="w-full rounded-xl border-coffee-200 bg-white text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            @error('name_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Discount Type *</label>
                            <select wire:model.live="discount_type" class="w-full rounded-xl border-coffee-200 bg-white text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                @foreach ($discountTypes as $dt)
                                    <option value="{{ $dt->value }}">{{ $dt === \App\Enums\VoucherDiscountType::Percentage ? 'Percentage (%)' : 'Fixed Amount (Rp)' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">
                                {{ $discount_type === 'percentage' ? 'Discount (%)' : 'Discount (Rp)' }} *
                            </label>
                            <input type="number" min="1" wire:model="discount_value" class="w-full rounded-xl border-coffee-200 bg-white text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            @error('discount_value') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Max Cap (Rp)</label>
                            <input type="number" min="1000" wire:model="max_discount_amount" placeholder="Optional" {{ $discount_type !== 'percentage' ? 'disabled' : '' }} class="w-full rounded-xl border-coffee-200 bg-white disabled:bg-cream-200 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            @error('max_discount_amount') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Min. Subtotal (Rp) *</label>
                            <input type="number" min="0" wire:model="min_order_subtotal" class="w-full rounded-xl border-coffee-200 bg-white text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            @error('min_order_subtotal') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Total Usage Limit</label>
                            <input type="number" min="1" wire:model="usage_limit" placeholder="Unlimited" class="w-full rounded-xl border-coffee-200 bg-white text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            @error('usage_limit') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Limit Per User</label>
                            <input type="number" min="1" wire:model="usage_limit_per_user" placeholder="Unlimited" class="w-full rounded-xl border-coffee-200 bg-white text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            @error('usage_limit_per_user') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Starts At (Optional)</label>
                            <input type="datetime-local" wire:model="starts_at" class="w-full rounded-xl border-coffee-200 bg-white text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            @error('starts_at') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Ends At (Optional)</label>
                            <input type="datetime-local" wire:model="ends_at" class="w-full rounded-xl border-coffee-200 bg-white text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            @error('ends_at') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-coffee-900 cursor-pointer">
                        <input type="checkbox" wire:model="is_active" class="rounded border-coffee-300 text-seaweed-600 focus:ring-seaweed-600">
                        <span>Active (customers can redeem at checkout)</span>
                    </label>

                    <div class="pt-4 border-t border-coffee-200 flex items-center justify-end gap-3">
                        <button type="button" wire:click="closeModal" class="px-4 py-2.5 rounded-xl border border-coffee-200 bg-cream-100 text-xs font-bold uppercase tracking-wider text-coffee-800 hover:bg-cream-200 transition">Cancel</button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                            {{ $editingId ? 'Save Changes' : 'Create Voucher' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

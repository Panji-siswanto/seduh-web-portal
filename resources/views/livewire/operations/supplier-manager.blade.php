<div class="space-y-6">
    @if ($statusMessage)
        <div class="rounded-2xl bg-seaweed-100 border border-seaweed-200 px-4 py-3 text-sm font-medium text-seaweed-900">
            {{ $statusMessage }}
        </div>
    @endif

    @if ($errorMessage)
        <div class="rounded-2xl bg-red-50 border border-red-200 px-4 py-3 text-sm font-medium text-red-800">
            {{ $errorMessage }}
        </div>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex flex-col sm:flex-row gap-3 w-full sm:max-w-xl">
            <input type="text"
                   wire:model.live.debounce.300ms="search"
                   placeholder="Search suppliers by name, contact, or email..."
                   class="flex-1 rounded-xl border-coffee-300 bg-cream-50 text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />

            <select wire:model.live="statusFilter"
                    class="rounded-xl border-coffee-300 bg-cream-50 text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500">
                <option value="all">All Statuses</option>
                <option value="active">Active Only</option>
                <option value="inactive">Inactive Only</option>
            </select>
        </div>

        <button type="button"
                wire:click="openCreateModal"
                class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition shrink-0">
            + Add Supplier
        </button>
    </div>

    <div class="rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-coffee-200 text-sm">
                <thead class="bg-cream-200/70 text-left text-xs font-bold uppercase tracking-wider text-coffee-700">
                    <tr>
                        <th class="px-5 py-3.5">Supplier</th>
                        <th class="px-5 py-3.5">Contact</th>
                        <th class="px-5 py-3.5 text-center">Restocks</th>
                        <th class="px-5 py-3.5 text-center">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-coffee-200/70">
                    @forelse ($suppliers as $supplier)
                        <tr class="hover:bg-cream-100/70 transition">
                            <td class="px-5 py-4">
                                <p class="font-bold text-coffee-950">{{ $supplier->name }}</p>
                                @if ($supplier->address)
                                    <p class="text-xs text-coffee-600 mt-0.5 line-clamp-1">{{ $supplier->address }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-xs text-coffee-700 space-y-0.5">
                                <p class="font-semibold text-coffee-900">{{ $supplier->contact_person ?: 'No PIC assigned' }}</p>
                                <p>{{ $supplier->phone ?: '-' }} @if ($supplier->email) &middot; {{ $supplier->email }} @endif</p>
                            </td>
                            <td class="px-5 py-4 text-center font-semibold text-coffee-900">
                                {{ $supplier->restocks_count }}
                            </td>
                            <td class="px-5 py-4 text-center">
                                <button type="button"
                                        wire:click="toggleActive({{ $supplier->id }})"
                                        class="px-3 py-1 rounded-full text-xs font-bold transition {{ $supplier->is_active ? 'bg-seaweed-100 text-seaweed-800 hover:bg-seaweed-200' : 'bg-coffee-200 text-coffee-700 hover:bg-coffee-300' }}">
                                    {{ $supplier->is_active ? 'Active' : 'Inactive' }}
                                </button>
                            </td>
                            <td class="px-5 py-4 text-right space-x-2 whitespace-nowrap">
                                <button type="button"
                                        wire:click="openEditModal({{ $supplier->id }})"
                                        class="px-3 py-1.5 rounded-lg border border-coffee-300 bg-cream-100 text-xs font-semibold text-coffee-900 hover:bg-cream-200 transition">
                                    Edit
                                </button>
                                <button type="button"
                                        wire:click="deleteSupplier({{ $supplier->id }})"
                                        wire:confirm="Delete supplier '{{ $supplier->name }}'?"
                                        class="px-3 py-1.5 rounded-lg border border-red-200 bg-red-50 text-xs font-semibold text-red-700 hover:bg-red-100 transition">
                                    Delete
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-coffee-600">
                                No suppliers found yet. Click "+ Add Supplier" to register a raw-material or packaging vendor.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($suppliers->hasPages())
            <div class="px-5 py-4 border-t border-coffee-200 bg-cream-100/50">
                {{ $suppliers->links() }}
            </div>
        @endif
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-coffee-950/60 backdrop-blur-sm p-4">
            <div class="w-full max-w-lg rounded-3xl bg-cream-50 border border-coffee-200 shadow-2xl overflow-hidden">
                <div class="px-6 py-4 bg-coffee-900 text-cream-50 flex items-center justify-between">
                    <h3 class="font-serif text-2xl font-bold">
                        {{ $editingId ? 'Edit Supplier' : 'New Supplier' }}
                    </h3>
                    <button type="button" wire:click="closeModal" class="text-cream-200 hover:text-cream-50 text-sm font-bold">
                        Close
                    </button>
                </div>

                <form wire:submit="save" class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Supplier Name *</label>
                        <input type="text"
                               wire:model="name"
                               placeholder="e.g., PT Rumput Laut Nusantara"
                               class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                        @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Contact Person</label>
                            <input type="text"
                                   wire:model="contact_person"
                                   class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                            @error('contact_person') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Phone</label>
                            <input type="text"
                                   wire:model="phone"
                                   placeholder="0812-xxxx-xxxx"
                                   class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                            @error('phone') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Email</label>
                        <input type="email"
                               wire:model="email"
                               class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                        @error('email') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Address</label>
                        <textarea rows="2"
                                  wire:model="address"
                                  class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500"></textarea>
                        @error('address') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="pt-1">
                        <label class="inline-flex items-center gap-2 text-sm font-medium text-coffee-900 cursor-pointer">
                            <input type="checkbox" wire:model="is_active" class="rounded border-coffee-300 text-seaweed-600 focus:ring-seaweed-500" />
                            <span>Active Supplier</span>
                        </label>
                    </div>

                    <div class="pt-4 border-t border-coffee-200 flex justify-end gap-3">
                        <button type="button"
                                wire:click="closeModal"
                                class="px-4 py-2 rounded-xl border border-coffee-300 bg-cream-100 text-xs font-bold uppercase tracking-wider text-coffee-900 hover:bg-cream-200 transition">
                            Cancel
                        </button>
                        <button type="submit"
                                class="px-5 py-2 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                            {{ $editingId ? 'Save Changes' : 'Create Supplier' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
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

    <div class="flex items-center justify-between gap-4">
        <p class="text-sm text-coffee-700">Configure BINUS campus pick-up booths and daily operating hours.</p>
        <button type="button"
                wire:click="openCreateModal"
                class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 shadow-sm transition shrink-0">
            + Add Pickup Point
        </button>
    </div>

    <div class="rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-coffee-200 text-sm">
                <thead class="bg-cream-200/70 text-coffee-700 text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5 text-left font-bold">Booth Name</th>
                        <th class="px-5 py-3.5 text-left font-bold">Hours</th>
                        <th class="px-5 py-3.5 text-center font-bold">Orders</th>
                        <th class="px-5 py-3.5 text-center font-bold">Status</th>
                        <th class="px-5 py-3.5 text-right font-bold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-coffee-200/70">
                    @forelse ($pickupPoints as $point)
                        <tr wire:key="pickup-{{ $point->id }}" class="hover:bg-cream-100/70 transition">
                            <td class="px-5 py-4">
                                <div class="font-bold text-coffee-950">{{ $point->name }}</div>
                                @if ($point->location_detail)
                                    <div class="text-xs text-coffee-600 mt-0.5">{{ $point->location_detail }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-4 font-mono text-xs text-coffee-700 whitespace-nowrap">
                                {{ $point->open_time ? substr($point->open_time, 0, 5) : '--:--' }}
                                &ndash;
                                {{ $point->close_time ? substr($point->close_time, 0, 5) : '--:--' }}
                            </td>
                            <td class="px-5 py-4 text-center">
                                <span class="px-2.5 py-1 rounded-full bg-cream-200 text-coffee-800 text-xs font-semibold">{{ $point->orders_count }}</span>
                            </td>
                            <td class="px-5 py-4 text-center">
                                <button type="button"
                                        wire:click="toggleActive({{ $point->id }})"
                                        class="px-3 py-1 rounded-full text-xs font-bold transition {{ $point->is_active ? 'bg-seaweed-100 text-seaweed-800 hover:bg-seaweed-200' : 'bg-coffee-200/70 text-coffee-700 hover:bg-coffee-200' }}">
                                    {{ $point->is_active ? 'Open' : 'Closed' }}
                                </button>
                            </td>
                            <td class="px-5 py-4 text-right space-x-2 whitespace-nowrap">
                                <button type="button" wire:click="openEditModal({{ $point->id }})" class="px-3 py-1.5 rounded-lg border border-coffee-200 bg-cream-100 text-xs font-semibold text-coffee-900 hover:bg-cream-200 transition">Edit</button>
                                <button type="button" wire:click="deletePickupPoint({{ $point->id }})" wire:confirm="Delete pickup point {{ $point->name }}?" class="px-3 py-1.5 rounded-lg border border-red-200 bg-red-50 text-xs font-semibold text-red-700 hover:bg-red-100 transition">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-coffee-600">No pickup points added yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-coffee-950/60 backdrop-blur-sm">
            <div class="w-full max-w-lg rounded-3xl bg-cream-50 border border-coffee-200 shadow-2xl overflow-hidden">
                <div class="px-6 py-5 bg-coffee-900 text-cream-50 flex items-center justify-between">
                    <h3 class="font-serif text-2xl font-bold">{{ $editingId ? 'Edit Pickup Point' : 'New Pickup Point' }}</h3>
                    <button type="button" wire:click="closeModal" class="text-cream-200 hover:text-cream-50 text-sm font-bold">Close</button>
                </div>

                <form wire:submit="save" class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Booth Name</label>
                        <input type="text" wire:model="name" class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                        @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Location Detail</label>
                        <input type="text" wire:model="location_detail" class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                        @error('location_detail') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Open Time</label>
                            <input type="time" wire:model="open_time" class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">Close Time</label>
                            <input type="time" wire:model="close_time" class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-coffee-900 cursor-pointer">
                        <input type="checkbox" wire:model="is_active" class="rounded border-coffee-300 text-seaweed-600 focus:ring-seaweed-600">
                        <span>Open for customer pick-up</span>
                    </label>

                    <div class="pt-4 border-t border-coffee-200 flex items-center justify-end gap-3">
                        <button type="button" wire:click="closeModal" class="px-4 py-2.5 rounded-xl border border-coffee-200 bg-cream-100 text-xs font-bold uppercase tracking-wider text-coffee-800 hover:bg-cream-200 transition">Cancel</button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                            {{ $editingId ? 'Save Changes' : 'Create Pickup Point' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>


<<<<<<< HEAD
<div>
    {{-- Life is available only in the present moment. - Thich Nhat Hanh --}}
</div>
=======
>>>>>>> 393b72e41e5bc37beb76a858b9db4a1d23006630
<div class="space-y-6">
    @if ($statusMessage)
        <div class="rounded-2xl bg-seaweed-50 border border-seaweed-200 px-5 py-3.5 text-sm font-medium text-seaweed-800 flex items-center justify-between gap-4">
            <span>{{ $statusMessage }}</span>
            <button type="button" wire:click="$set('statusMessage', null)" class="text-xs font-bold uppercase tracking-wider text-seaweed-700 hover:underline">
                Dismiss
            </button>
        </div>
    @endif

    @if ($errorMessage)
        <div class="rounded-2xl bg-red-50 border border-red-200 px-5 py-3.5 text-sm font-medium text-red-800 flex items-center justify-between gap-4">
            <span>{{ $errorMessage }}</span>
            <button type="button" wire:click="$set('errorMessage', null)" class="text-xs font-bold uppercase tracking-wider text-red-700 hover:underline">
                Dismiss
            </button>
        </div>
    @endif

    {{-- Create Option Type Bar --}}
    <form wire:submit="createType" class="rounded-3xl bg-cream-50 border border-coffee-200 p-5 shadow-sm flex flex-col sm:flex-row sm:items-end gap-4">
        <div class="flex-1">
            <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1.5">
                New Option Type (e.g., Serving, Sweetness, Pack Size)
            </label>
            <input type="text"
                   wire:model="newTypeName"
                   placeholder="Enter option type name..."
                   class="w-full rounded-xl border-coffee-200 bg-cream-100 text-sm text-coffee-950 placeholder-coffee-400 focus:border-seaweed-600 focus:ring-seaweed-600">
            @error('newTypeName') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <button type="submit"
                class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 shadow-sm transition shrink-0">
            + Add Option Type
        </button>
    </form>

    {{-- Option Types Section Header & Archive Filter --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-xs font-bold uppercase tracking-wider text-coffee-600">
            Option Types ({{ $optionTypes->count() }})
            @if ($showArchived)
                &middot; Showing Active &amp; Archived Values
            @endif
        </p>

        <button type="button"
                wire:click="$toggle('showArchived')"
                class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full border text-xs font-bold uppercase tracking-wider transition {{ $showArchived ? 'bg-coffee-900 text-cream-50 border-coffee-900' : 'bg-cream-50 text-coffee-800 border-coffee-200 hover:bg-cream-200' }}">
            <span>{{ $showArchived ? 'Hide Archived' : 'Show Archived' }}</span>
            @if ($archivedValuesCount > 0)
                <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $showArchived ? 'bg-seaweed-600 text-cream-50' : 'bg-cream-200 text-coffee-800' }}">
                    {{ $archivedValuesCount }}
                </span>
            @endif
        </button>
    </div>

    {{-- Option Types Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        @forelse ($optionTypes as $type)
            <div wire:key="option-type-{{ $type->id }}" class="rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden flex flex-col">
                <div class="px-6 py-4 bg-cream-200/70 border-b border-coffee-200 flex items-center justify-between gap-3">
                    @if ($editingTypeId === $type->id)
                        <form wire:submit="saveType" class="flex-1 flex items-center gap-2">
                            <input type="text"
                                   wire:model="editingTypeName"
                                   class="flex-1 rounded-lg border-coffee-300 bg-cream-50 text-sm font-bold text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-seaweed-600 text-cream-50 text-xs font-bold">
                                Save
                            </button>
                            <button type="button" wire:click="cancelEditType" class="px-3 py-1.5 rounded-lg border border-coffee-300 text-xs font-semibold text-coffee-800">
                                Cancel
                            </button>
                        </form>
                    @else
                        <div>
                            <h3 class="font-serif text-2xl font-bold text-coffee-950">{{ $type->name }}</h3>
                            <p class="text-xs text-coffee-600">
                                {{ $type->optionValues->count() }} {{ $type->optionValues->count() === 1 ? 'value' : 'values' }}
                                &middot; sorted by Display Order (lowest first)
                            </p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button"
                                    wire:click="startEditType({{ $type->id }})"
                                    class="px-3 py-1.5 rounded-lg border border-coffee-200 bg-cream-50 text-xs font-semibold text-coffee-900 hover:bg-cream-200 transition">
                                Rename
                            </button>
                            <button type="button"
                                    wire:click="deleteType({{ $type->id }})"
                                    wire:confirm="Delete option type {{ $type->name }} and all unused values?"
                                    class="px-3 py-1.5 rounded-lg border border-red-200 bg-red-50 text-xs font-semibold text-red-700 hover:bg-red-100 transition">
                                Delete
                            </button>
                        </div>
                    @endif
                </div>

                @if ($editingTypeId === $type->id)
                    @error('editingTypeName') <p class="px-6 pt-2 text-xs text-red-600">{{ $message }}</p> @enderror
                @endif

                <div class="p-6 space-y-4 flex-1 flex flex-col justify-between">
                    <div class="space-y-2.5">
                        @forelse ($type->optionValues as $val)
                            @php
                                $activeCount = $val->product_variants_count;
                                $allCount = $val->all_variants_count;
                                $linkedLabels = $val->productVariants
                                    ->map(fn ($v) => ($v->product?->name ?? 'Product').' ('.$v->label.')')
                                    ->unique()
                                    ->values();
                            @endphp
                            <div wire:key="option-value-{{ $val->id }}"
                                 class="rounded-2xl border px-4 py-3 transition {{ $val->trashed() ? 'bg-cream-200/40 border-coffee-200/70 opacity-75' : 'bg-cream-100 border-coffee-200/80' }}">
                                @if ($editingValueId === $val->id)
                                    <form wire:submit="saveValue" class="space-y-3">
                                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                                            <div class="sm:col-span-7">
                                                <label class="block text-[10px] font-bold uppercase tracking-wider text-coffee-600 mb-1">
                                                    Option Label *
                                                </label>
                                                <input type="text"
                                                       wire:model="editingValueName"
                                                       placeholder="e.g., Iced, Hot, Less Sugar"
                                                       class="w-full rounded-lg border-coffee-300 bg-cream-50 text-xs font-semibold text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                            </div>
                                            <div class="sm:col-span-5">
                                                <label class="block text-[10px] font-bold uppercase tracking-wider text-coffee-600 mb-1"
                                                       title="Controls the position of this option in dropdowns and storefront menus (lower numbers appear first).">
                                                    Display Order
                                                </label>
                                                <input type="number"
                                                       min="0"
                                                       wire:model="editingValueSortOrder"
                                                       class="w-full rounded-lg border-coffee-300 bg-cream-50 text-xs text-coffee-950 focus:border-seaweed-600 focus:ring-seaweed-600">
                                            </div>
                                        </div>

                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <p class="text-[11px] text-coffee-500">
                                                Display Order controls menu sequence (lower number = shown first).
                                            </p>
                                            <div class="flex items-center gap-1.5">
                                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-seaweed-600 text-cream-50 text-xs font-bold hover:bg-seaweed-700 transition">
                                                    Save
                                                </button>
                                                <button type="button" wire:click="cancelEditValue" class="px-3 py-1.5 rounded-lg border border-coffee-300 bg-cream-50 text-xs font-semibold text-coffee-800 hover:bg-cream-200 transition">
                                                    Cancel
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                @else
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0 space-y-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="px-2 py-0.5 rounded-md bg-cream-200/80 text-[10px] font-mono font-semibold text-coffee-600"
                                                      title="Display Order: lower numbers appear first in menus">
                                                    Order {{ $val->sort_order }}
                                                </span>
                                                <span class="font-bold text-sm text-coffee-950">{{ $val->value }}</span>
                                                @if ($val->trashed())
                                                    <span class="px-2 py-0.5 rounded-full bg-coffee-800 text-cream-100 text-[10px] font-bold uppercase">
                                                        Archived
                                                    </span>
                                                @elseif ($activeCount > 0)
                                                    <span class="px-2 py-0.5 rounded-full bg-seaweed-100 text-seaweed-800 text-[10px] font-bold"
                                                          title="Number of active product variants using this option">
                                                        Used by {{ $activeCount }} {{ $activeCount === 1 ? 'variant' : 'variants' }}
                                                    </span>
                                                @elseif ($allCount > 0)
                                                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px] font-bold">
                                                        Used by {{ $allCount }} archived {{ $allCount === 1 ? 'variant' : 'variants' }}
                                                    </span>
                                                @else
                                                    <span class="px-2 py-0.5 rounded-full bg-cream-200 text-coffee-600 text-[10px] font-semibold">
                                                        Unused
                                                    </span>
                                                @endif
                                            </div>

                                            @if ($linkedLabels->isNotEmpty() && ! $val->trashed())
                                                <p class="text-[11px] text-coffee-600 truncate" title="{{ $linkedLabels->implode(', ') }}">
                                                    {{ $linkedLabels->implode(' · ') }}
                                                </p>
                                            @endif
                                        </div>

                                        <div class="flex items-center gap-1.5 shrink-0">
                                            @if ($val->trashed())
                                                <button type="button"
                                                        wire:click="restoreValue({{ $val->id }})"
                                                        class="px-3 py-1 rounded-lg bg-seaweed-600 text-cream-50 text-xs font-semibold hover:bg-seaweed-700 transition">
                                                    Restore
                                                </button>
                                            @else
                                                <button type="button"
                                                        wire:click="startEditValue({{ $val->id }})"
                                                        class="px-2.5 py-1 rounded-lg border border-coffee-200 bg-cream-50 text-xs font-semibold text-coffee-800 hover:bg-cream-200 transition">
                                                    Edit
                                                </button>

                                                @if ($allCount > 0)
                                                    <button type="button"
                                                            wire:click="openArchiveValueModal({{ $val->id }})"
                                                            class="px-2.5 py-1 rounded-lg border border-amber-300 bg-amber-50 text-xs font-semibold text-amber-900 hover:bg-amber-100 transition">
                                                        Archive
                                                    </button>
                                                @else
                                                    <button type="button"
                                                            wire:click="deleteValue({{ $val->id }})"
                                                            wire:confirm="Permanently delete unused option value {{ $val->value }}?"
                                                            class="px-2.5 py-1 rounded-lg border border-red-200 bg-red-50 text-xs font-semibold text-red-700 hover:bg-red-100 transition">
                                                        Delete
                                                    </button>
                                                @endif
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            </div>
                            @if ($editingValueId === $val->id)
                                @error('editingValueName') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                                @error('editingValueSortOrder') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                            @endif
                        @empty
                            <p class="text-xs text-coffee-500 py-2">No active values under {{ $type->name }}.</p>
                        @endforelse
                    </div>

                    {{-- Inline Add Value Form --}}
                    <form wire:submit="addValue({{ $type->id }})" class="pt-3 border-t border-coffee-200/70 space-y-1.5">
                        <div class="flex items-center gap-2">
                            <input type="text"
                                   wire:model="newValueNames.{{ $type->id }}"
                                   placeholder="Add value to {{ $type->name }}..."
                                   class="flex-1 rounded-xl border-coffee-200 bg-cream-100 text-xs text-coffee-950 placeholder-coffee-400 focus:border-seaweed-600 focus:ring-seaweed-600">
                            <button type="submit"
                                    class="px-3.5 py-2 rounded-xl bg-coffee-900 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-coffee-800 transition shrink-0">
                                + Add
                            </button>
                        </div>
                        @error("newValueNames.{$type->id}") <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    </form>
                </div>
            </div>
        @empty
            <div class="lg:col-span-2 rounded-3xl bg-cream-50 border border-coffee-200 p-10 text-center text-coffee-600">
                No option types created yet. Add your first option type above (e.g., Serving or Sweetness).
            </div>
        @endforelse
    </div>

    {{-- Clean Archive Confirmation Modal --}}
    @if ($showArchiveModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-coffee-950/60 backdrop-blur-sm overflow-y-auto">
            <div class="w-full max-w-xl rounded-3xl bg-cream-50 border border-coffee-200 shadow-2xl overflow-hidden my-8">
                <div class="px-6 py-5 bg-coffee-900 text-cream-50 flex items-center justify-between gap-4">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-amber-200">Confirm Archive</p>
                        <h3 class="font-serif text-2xl font-bold">
                            Archive &ldquo;{{ $archivingValueLabel }}&rdquo; ({{ $archivingTypeName }})
                        </h3>
                    </div>
                    <button type="button" wire:click="closeArchiveModal" class="text-cream-200 hover:text-cream-50 text-sm font-bold">
                        Close
                    </button>
                </div>

                <form wire:submit="confirmArchiveValue" class="p-6 space-y-4 max-h-[75vh] overflow-y-auto">
                    @if ($archiveModalError)
                        <div class="rounded-2xl bg-red-50 border border-red-200 px-4 py-3 text-xs font-semibold text-red-800">
                            {{ $archiveModalError }}
                        </div>
                    @endif

                    <p class="text-sm text-coffee-800 leading-relaxed">
                        Archiving <strong>{{ $archivingValueLabel }}</strong> hides it from menus and archives the linked variants below so customers cannot order them. Clicking <strong>Restore</strong> under <em>Show Archived</em> brings both the option and its variants right back.
                    </p>

                    @if (count($archiveImpacts) > 0)
                        <div class="space-y-2">
                            <p class="text-xs font-bold uppercase tracking-wider text-coffee-600">
                                Affected Variants ({{ count($archiveImpacts) }})
                            </p>
                            <div class="divide-y divide-coffee-200/70 rounded-2xl border border-coffee-200 bg-white">
                                @foreach ($archiveImpacts as $impact)
                                    <div wire:key="archive-impact-{{ $impact['variant_id'] }}" class="px-4 py-3 space-y-0.5">
                                        <div class="flex items-center justify-between gap-2 text-xs">
                                            <span class="font-bold text-coffee-950">{{ $impact['product_name'] }} &mdash; {{ $impact['variant_label'] }}</span>
                                            <span class="font-mono text-[11px] text-coffee-500">{{ $impact['sku'] }}</span>
                                        </div>
                                        <p class="text-[11px] text-seaweed-800">{{ $impact['note'] }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="pt-4 border-t border-coffee-200 flex items-center justify-end gap-3">
                        <button type="button"
                                wire:click="closeArchiveModal"
                                class="px-4 py-2.5 rounded-xl border border-coffee-300 bg-cream-100 text-xs font-bold uppercase tracking-wider text-coffee-900 hover:bg-cream-200 transition">
                            Cancel
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-amber-700 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-amber-800 transition">
                            Confirm Archive
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
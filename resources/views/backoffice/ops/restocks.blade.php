<x-layouts.backoffice title="Suppliers &amp; Restocks — Seduh Back-Office" heading="Suppliers &amp; Restocks">
    <div x-data="{ tab: 'restocks' }" class="max-w-7xl mx-auto space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-coffee-200 pb-4">
            <div class="flex flex-wrap gap-2">
                <button type="button"
                        @click="tab = 'restocks'"
                        :class="tab === 'restocks' ? 'bg-coffee-900 text-cream-50 shadow-sm' : 'bg-cream-50 text-coffee-800 border border-coffee-200 hover:bg-cream-200'"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider transition">
                    Restock Batches
                </button>
                <button type="button"
                        @click="tab = 'suppliers'"
                        :class="tab === 'suppliers' ? 'bg-coffee-900 text-cream-50 shadow-sm' : 'bg-cream-50 text-coffee-800 border border-coffee-200 hover:bg-cream-200'"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider transition">
                    Suppliers Directory
                </button>
            </div>

            <a href="{{ route('manage.ops.inventory') }}"
               class="text-xs font-bold uppercase tracking-wider text-seaweed-700 hover:underline">
                View Inventory Monitor &rarr;
            </a>
        </div>

        <div x-show="tab === 'restocks'" x-cloak>
            <livewire:operations.restock-manager />
        </div>

        <div x-show="tab === 'suppliers'" x-cloak>
            <livewire:operations.supplier-manager />
        </div>
    </div>
</x-layouts.backoffice>
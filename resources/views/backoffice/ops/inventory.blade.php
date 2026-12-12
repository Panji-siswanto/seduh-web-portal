<x-layouts.backoffice title="Inventory &amp; Stock — Seduh Back-Office" heading="Inventory &amp; Stock">
    <div x-data="{ tab: 'monitor' }" class="max-w-7xl mx-auto space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-coffee-200 pb-4">
            <div class="flex flex-wrap gap-2">
                <button type="button"
                        @click="tab = 'monitor'"
                        :class="tab === 'monitor' ? 'bg-coffee-900 text-cream-50 shadow-sm' : 'bg-cream-50 text-coffee-800 border border-coffee-200 hover:bg-cream-200'"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider transition">
                    Inventory Monitor
                </button>
                <button type="button"
                        @click="tab = 'ledger'"
                        :class="tab === 'ledger' ? 'bg-coffee-900 text-cream-50 shadow-sm' : 'bg-cream-50 text-coffee-800 border border-coffee-200 hover:bg-cream-200'"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider transition">
                    Stock Movements Ledger
                </button>
            </div>

            <a href="{{ route('manage.ops.restocks') }}"
               class="text-xs font-bold uppercase tracking-wider text-seaweed-700 hover:underline">
                Go to Suppliers &amp; Restocks &rarr;
            </a>
        </div>

        <div x-show="tab === 'monitor'" x-cloak>
            <livewire:operations.inventory-monitor />
        </div>

        <div x-show="tab === 'ledger'" x-cloak>
            <livewire:operations.stock-movement-ledger />
        </div>
    </div>
</x-layouts.backoffice>
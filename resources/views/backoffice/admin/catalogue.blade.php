<x-layouts.backoffice title="Categories & Products — Seduh Back-Office" heading="Categories & Products">
    <div x-data="{ tab: 'products' }" class="max-w-7xl mx-auto space-y-6">
        {{-- Workspace Tabs --}}
        <div class="inline-flex flex-wrap sm:flex-nowrap p-1.5 rounded-2xl bg-cream-50 border border-coffee-200 gap-1">
            <button type="button"
                    @click="tab = 'products'"
                    :class="tab === 'products' ? 'bg-coffee-900 text-cream-50 shadow-sm' : 'text-coffee-700 hover:text-coffee-950'"
                    class="px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider whitespace-nowrap transition">
                Products &amp; Images
            </button>
            <button type="button"
                    @click="tab = 'variants'"
                    :class="tab === 'variants' ? 'bg-coffee-900 text-cream-50 shadow-sm' : 'text-coffee-700 hover:text-coffee-950'"
                    class="px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider whitespace-nowrap transition">
                Variants &amp; SKUs
            </button>
            <button type="button"
                    @click="tab = 'categories'"
                    :class="tab === 'categories' ? 'bg-coffee-900 text-cream-50 shadow-sm' : 'text-coffee-700 hover:text-coffee-950'"
                    class="px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider whitespace-nowrap transition">
                Categories
            </button>
            <button type="button"
                    @click="tab = 'options'"
                    :class="tab === 'options' ? 'bg-coffee-900 text-cream-50 shadow-sm' : 'text-coffee-700 hover:text-coffee-950'"
                    class="px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider whitespace-nowrap transition">
                Option Types
            </button>
        </div>

        <div x-show="tab === 'products'">
            <livewire:admin.product-manager />
        </div>

        <div x-show="tab === 'variants'" x-cloak>
            <livewire:admin.variant-manager />
        </div>

        <div x-show="tab === 'categories'" x-cloak>
            <livewire:admin.category-manager />
        </div>

        <div x-show="tab === 'options'" x-cloak>
            <livewire:admin.option-manager />
        </div>
    </div>
</x-layouts.backoffice>
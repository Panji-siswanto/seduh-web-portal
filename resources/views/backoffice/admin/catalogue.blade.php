<x-layouts.backoffice title="Categories & Products — Seduh Back-Office" heading="Categories & Products">
    <div x-data="{ tab: 'products' }" class="max-w-7xl mx-auto space-y-6">
        {{-- Workspace Header & Tabs --}}
        <div class="flex items-center">
            <div class="inline-flex flex-wrap sm:flex-nowrap items-center gap-1 p-1.5 rounded-2xl bg-cream-50 border border-coffee-200 self-start">
                <button type="button"
                        @click="tab = 'products'"
                        :class="tab === 'products' ? 'bg-coffee-900 text-cream-50 shadow-sm' : 'text-coffee-700 hover:text-coffee-950'"
                        class="px-5 py-2 rounded-xl text-xs font-bold uppercase tracking-wider transition whitespace-nowrap">
                    Products &amp; Images
                </button>
                <button type="button"
                        @click="tab = 'categories'"
                        :class="tab === 'categories' ? 'bg-coffee-900 text-cream-50 shadow-sm' : 'text-coffee-700 hover:text-coffee-950'"
                        class="px-5 py-2 rounded-xl text-xs font-bold uppercase tracking-wider transition whitespace-nowrap">
                    Categories
                </button>
            </div>
        </div>

        <div x-show="tab === 'products'">
            <livewire:admin.product-manager />
        </div>

        <div x-show="tab === 'categories'" x-cloak>
            <livewire:admin.category-manager />
        </div>
    </div>
</x-layouts.backoffice>
<x-layouts.backoffice title="Website CMS — Seduh Back-Office" heading="Website CMS">
    <div x-data="{ tab: 'sections' }" class="max-w-7xl mx-auto space-y-6">
        <div class="inline-flex flex-wrap p-1.5 rounded-2xl bg-cream-50 border border-coffee-200 gap-1">
            <button type="button"
                    @click="tab = 'sections'"
                    :class="tab === 'sections' ? 'bg-coffee-900 text-cream-50 shadow-sm' : 'text-coffee-700 hover:text-coffee-950'"
                    class="px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider transition">
                Homepage Sections
            </button>
            <button type="button"
                    @click="tab = 'banners'"
                    :class="tab === 'banners' ? 'bg-coffee-900 text-cream-50 shadow-sm' : 'text-coffee-700 hover:text-coffee-950'"
                    class="px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider transition">
                Banners
            </button>
            <button type="button"
                    @click="tab = 'faqs'"
                    :class="tab === 'faqs' ? 'bg-coffee-900 text-cream-50 shadow-sm' : 'text-coffee-700 hover:text-coffee-950'"
                    class="px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider transition">
                FAQs
            </button>
            <button type="button"
                    @click="tab = 'pickup'"
                    :class="tab === 'pickup' ? 'bg-coffee-900 text-cream-50 shadow-sm' : 'text-coffee-700 hover:text-coffee-950'"
                    class="px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider transition">
                Pickup Points
            </button>
            <button type="button"
                    @click="tab = 'settings'"
                    :class="tab === 'settings' ? 'bg-coffee-900 text-cream-50 shadow-sm' : 'text-coffee-700 hover:text-coffee-950'"
                    class="px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider transition">
                Site Settings
            </button>
        </div>

        <div x-show="tab === 'sections'">
            <livewire:admin.homepage-section-manager />
        </div>

        <div x-show="tab === 'banners'" x-cloak>
            <livewire:admin.banner-manager />
        </div>

        <div x-show="tab === 'faqs'" x-cloak>
            <livewire:admin.faq-manager />
        </div>

        <div x-show="tab === 'pickup'" x-cloak>
            <livewire:admin.pickup-point-manager />
        </div>

        <div x-show="tab === 'settings'" x-cloak>
            <livewire:admin.site-setting-manager />
        </div>
    </div>
</x-layouts.backoffice>
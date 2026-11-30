<x-layouts.app title="Dashboard — Seduh">
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-seaweed-700">Member Hub</p>
                <h1 class="font-serif text-3xl font-bold text-coffee-950">Welcome back, {{ Auth::user()->name }}</h1>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('catalogue') }}" class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                    Browse Full Catalogue
                </a>
                <a href="{{ route('profile.edit') }}" class="px-5 py-2.5 rounded-xl border border-coffee-300 bg-cream-50 text-coffee-900 text-xs font-bold uppercase tracking-wider hover:bg-cream-200 transition">
                    Account Settings
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-cream-50 border border-coffee-200 rounded-3xl p-6 shadow-sm">
                <span class="inline-block px-3 py-1 rounded-full bg-seaweed-100 text-seaweed-800 text-xs font-bold mb-3">Verification</span>
                <h2 class="font-serif text-2xl font-bold text-coffee-950">Account Active</h2>
                <p class="text-sm text-coffee-600 mt-1">Your email address ({{ Auth::user()->email }}) is verified and ready to order from the Seduh Catalogue.</p>
            </div>

            <div class="bg-cream-50 border border-coffee-200 rounded-3xl p-6 shadow-sm">
                <span class="inline-block px-3 py-1 rounded-full bg-cream-200 text-coffee-800 text-xs font-bold mb-3">Catalogue</span>
                <h2 class="font-serif text-2xl font-bold text-coffee-950">Explore Packs</h2>
                <p class="text-sm text-coffee-600 mt-1">Compare Seduh Sachet Pouches (Rp 27K), Single Cups (Rp 30K), and Campus Bundling.</p>
                <a href="{{ route('catalogue') }}" class="inline-block mt-4 text-xs font-bold uppercase tracking-wider text-seaweed-700 hover:text-coffee-950">
                    Open Catalogue &rarr;
                </a>
            </div>

            <div class="bg-coffee-900 text-cream-50 rounded-3xl p-6 shadow-sm">
                <span class="inline-block px-3 py-1 rounded-full bg-seaweed-600 text-cream-50 text-xs font-bold mb-3">Coming Soon</span>
                <h2 class="font-serif text-2xl font-bold">Campus Pick-Up</h2>
                <p class="text-sm text-cream-200/80 mt-1">Real-time cart checkout, Midtrans QRIS payment, and live BiFest pick-up tracking arrive in the upcoming database &amp; marketplace phase.</p>
            </div>
        </div>
    </div>
</x-layouts.app>

@php
    $isHome = request()->routeIs('home');
    $prefix = $isHome ? '' : route('home');
@endphp

<footer class="bg-coffee-950 text-cream-100 border-t border-coffee-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-10">
            <!-- Brand -->
            <div class="md:col-span-2 space-y-4">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('seduh-assets/seduh-logo.jpg') }}" alt="Seduh" class="h-12 w-12 rounded-full object-cover border border-cream-300/30">
                    <div>
                        <span class="block font-serif text-2xl font-bold tracking-wider text-cream-50">SEDUH</span>
                        <span class="block text-xs uppercase tracking-[0.2em] text-seaweed-200">Easier Way to Drink</span>
                    </div>
                </div>
                <p class="text-sm text-cream-200/80 max-w-md leading-relaxed">
                    Born at BINUS University Venture Creation — handcrafted Indonesian Robusta &amp; creamy milk wrapped inside an edible, zero-waste seaweed sachet that dissolves cleanly in seconds.
                </p>
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-seaweed-800/80 border border-seaweed-600/50 text-xs font-medium text-seaweed-100">
                    <span class="w-2 h-2 rounded-full bg-seaweed-500"></span>
                    100% Plastic-Free Edible Seaweed Sachet
                </div>
            </div>

            <!-- Explore -->
            <div>
                <h4 class="font-serif text-lg font-bold text-cream-50 mb-4">Explore Seduh</h4>
                <ul class="space-y-2.5 text-sm text-cream-200/80">
                    <li><a href="{{ $prefix }}#home" class="hover:text-cream-50 transition">Home</a></li>
                    <li><a href="{{ $prefix }}#about" class="hover:text-cream-50 transition">About Seduh</a></li>
                    <li><a href="{{ $prefix }}#catalogue" class="hover:text-cream-50 transition">Catalogue</a></li>
                    <li><a href="{{ $prefix }}#how-it-works" class="hover:text-cream-50 transition">How It Works</a></li>
                    <li><a href="{{ $prefix }}#shop" class="hover:text-cream-50 transition">Shop</a></li>
                    <li><a href="{{ $prefix }}#reviews" class="hover:text-cream-50 transition">Customers Review</a></li>
                    <li><a href="{{ $prefix }}#contact-faq" class="hover:text-cream-50 transition">Contact Us &amp; FAQ</a></li>
                </ul>
            </div>

            <!-- Campus Booth & Portal -->
            <div>
                <h4 class="font-serif text-lg font-bold text-cream-50 mb-4">Visit &amp; Account</h4>
                <ul class="space-y-2.5 text-sm text-cream-200/80">
                    <li>BINUS University — Kemanggisan, Jakarta</li>
                    <li>BiFest Campus Stand &amp; Pick-Up</li>
                    <li>hello@seduh.id</li>
                    <li class="pt-2">
                        @auth
                            <a href="{{ route('catalogue') }}" class="inline-flex items-center gap-1.5 font-semibold text-seaweed-200 hover:text-cream-50 transition">
                                Open Catalogue &rarr;
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 font-semibold text-seaweed-200 hover:text-cream-50 transition">
                                Sign in to Shop &rarr;
                            </a>
                        @endauth
                    </li>
                </ul>
            </div>
        </div>

        <div class="mt-12 pt-6 border-t border-coffee-800/80 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-cream-300/70">
            <p>&copy; {{ date('Y') }} Seduh Indonesia &mdash; BINUS Venture Creation &amp; Web Programming Project.</p>
            <p>Cream &bull; Espresso &bull; Seaweed Sustainability</p>
        </div>
    </div>
</footer>

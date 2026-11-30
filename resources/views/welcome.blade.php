<x-layouts.app title="Seduh — Dissolvable Seaweed Coffee Milk">
    <!-- SECTION 1: HOME / HERO -->
    <section id="home" class="relative overflow-hidden pt-10 pb-20 lg:pt-16 lg:pb-28">
        <div class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="absolute -top-24 right-0 w-[34rem] h-[34rem] rounded-full bg-seaweed-200/35 blur-3xl"></div>
            <div class="absolute bottom-0 -left-24 w-[28rem] h-[28rem] rounded-full bg-coffee-200/60 blur-3xl"></div>
        </div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                <!-- Hero Headline & Narrative -->
                <div class="lg:col-span-6 space-y-6">
                    <div class="inline-flex items-center gap-2.5 px-4 py-1.5 rounded-full bg-seaweed-100 border border-seaweed-200 text-xs font-bold uppercase tracking-[0.18em] text-seaweed-800">
                        <span class="w-2 h-2 rounded-full bg-seaweed-600 animate-pulse"></span>
                        BINUS Venture Creation &bull; BiFest Startup
                    </div>

                    <h1 class="font-serif text-5xl sm:text-6xl lg:text-7xl font-bold text-coffee-950 leading-[1.02]">
                        Easier Way to Drink <span class="italic text-seaweed-700">Coffee Milk.</span>
                    </h1>

                    <p class="text-base sm:text-lg text-coffee-700 leading-relaxed max-w-xl">
                        Meet <strong class="text-coffee-950">Seduh</strong> &mdash; rich Indonesian Robusta &amp; velvety milk wrapped inside an edible, dissolvable seaweed sachet. Drop in hot water, stir once, and sip with zero plastic wrapper waste.
                    </p>

                    <div class="flex flex-wrap items-center gap-4 pt-2">
                        <a href="#catalogue"
                           class="px-7 py-3.5 rounded-2xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 shadow-lg shadow-seaweed-700/20 transition">
                            Explore Catalogue
                        </a>
                        <a href="#how-it-works"
                           class="px-7 py-3.5 rounded-2xl bg-cream-50 border border-coffee-300 text-coffee-900 text-xs font-bold uppercase tracking-wider hover:bg-cream-200 transition">
                            See How It Works
                        </a>
                    </div>

                    <!-- Quick Key Profiles -->
                    <div class="grid grid-cols-3 gap-4 pt-6 border-t border-coffee-200/80 max-w-lg">
                        <div>
                            <span class="block font-serif text-3xl font-bold text-coffee-950">20s</span>
                            <span class="text-xs text-coffee-600">Clean Dissolve</span>
                        </div>
                        <div>
                            <span class="block font-serif text-3xl font-bold text-seaweed-700">0g</span>
                            <span class="text-xs text-coffee-600">Sachet Plastic</span>
                        </div>
                        <div>
                            <span class="block font-serif text-3xl font-bold text-coffee-950">Rp 27K</span>
                            <span class="text-xs text-coffee-600">20-Bag Pouch</span>
                        </div>
                    </div>
                </div>

                <!-- Hero Imagery Showcase -->
                <div class="lg:col-span-6 relative">
                    <div class="relative max-w-lg mx-auto">
                        <div class="rounded-[2rem] overflow-hidden border-4 border-cream-50 shadow-2xl shadow-coffee-950/15 aspect-[4/5]">
                            <img src="{{ asset('seduh-assets/seduh-cup-skyline.jpg') }}"
                                 alt="Seduh Iced Coffee Milk overlooking skyline"
                                 class="w-full h-full object-cover">
                        </div>

                        <!-- Floating Packaging Card -->
                        <div class="hidden sm:block absolute -bottom-8 -left-10 w-48 rounded-2xl overflow-hidden border-4 border-cream-50 shadow-2xl rotate-[-3deg] bg-coffee-900">
                            <img src="{{ asset('seduh-assets/seduh-pouch.jpg') }}"
                                 alt="Seduh Latte Edible Coffee Bag Packaging"
                                 class="w-full h-56 object-cover">
                        </div>

                        <!-- Floating Edible Badge -->
                        <div class="absolute top-6 -right-3 sm:-right-6 bg-coffee-900 text-cream-50 px-5 py-3.5 rounded-2xl shadow-xl border border-coffee-700">
                            <span class="block text-[10px] font-bold uppercase tracking-[0.2em] text-seaweed-200">Core Innovation</span>
                            <span class="block font-serif text-lg font-bold">Edible Seaweed Bag</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 2: ABOUT SEDUH & BRAND GALLERY (PROFILES & PICS) -->
    <section id="about" class="py-20 bg-cream-50 border-y border-coffee-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-start">
                <!-- Interactive Photo Gallery ("Pics") -->
                <div x-data="{
                        activeIndex: 0,
                        photos: [
                            { src: '{{ asset('seduh-assets/seduh-cup-balcony.jpg') }}', caption: 'Golden-hour iced Seduh Latte crafted for campus study breaks.' },
                            { src: '{{ asset('seduh-assets/seduh-cup-swirl.jpg') }}', caption: 'Rich Robusta caramel notes swirling naturally with creamy milk.' },
                            { src: '{{ asset('seduh-assets/seduh-cup-hand.jpg') }}', caption: 'Grab-and-go convenience crafted for busy young professionals.' },
                            { src: '{{ asset('seduh-assets/seduh-cup-top.jpg') }}', caption: 'Zero residue, creamy foam crown dissolved from our edible sachet.' },
                            { src: '{{ asset('seduh-assets/seduh-trio.jpg') }}', caption: 'Coffee Milk, Botanical Matcha, and Bold Americano inspirations.' }
                        ]
                    }"
                     class="lg:col-span-6 space-y-4">
                    <div class="relative rounded-3xl overflow-hidden border border-coffee-200 shadow-lg aspect-[4/4] bg-cream-200">
                        <template x-for="(photo, idx) in photos" :key="idx">
                            <img x-show="activeIndex === idx"
                                 x-transition.opacity.duration.300ms
                                 :src="photo.src"
                                 :alt="photo.caption"
                                 class="w-full h-full object-cover">
                        </template>
                        <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-coffee-950/90 via-coffee-950/40 to-transparent p-6">
                            <p x-text="photos[activeIndex].caption" class="text-sm font-medium text-cream-50"></p>
                        </div>
                    </div>

                    <!-- Thumbnails -->
                    <div class="grid grid-cols-5 gap-3">
                        <template x-for="(photo, idx) in photos" :key="'thumb-'+idx">
                            <button @click="activeIndex = idx"
                                    type="button"
                                    class="aspect-square rounded-2xl overflow-hidden border-2 transition focus:outline-none"
                                    :class="activeIndex === idx ? 'border-seaweed-600 ring-2 ring-seaweed-600/30 scale-95' : 'border-coffee-200 opacity-75 hover:opacity-100'">
                                <img :src="photo.src" :alt="'Gallery ' + (idx+1)" class="w-full h-full object-cover">
                            </button>
                        </template>
                    </div>
                </div>

                <!-- Company Profile Story & Interactive Impact Counter -->
                <div class="lg:col-span-6 space-y-6">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-[0.2em] text-seaweed-700">About Seduh</span>
                        <h2 class="font-serif text-4xl sm:text-5xl font-bold text-coffee-950 mt-2">
                            Built by Students for Busy Days &amp; Cleaner Mornings.
                        </h2>
                    </div>

                    <div class="space-y-4 text-coffee-700 leading-relaxed">
                        <p>
                            Coffee lovers between lectures, internships, and late-night project sprints usually face two compromises: overpriced café cups or instant coffee wrapped in non-recyclable foil plastic sachets.
                        </p>
                        <p>
                            <strong class="text-coffee-950">Seduh solves both.</strong> Developed at BINUS University, each sachet combines selected <strong class="text-coffee-950">Indonesian Robusta beans</strong> and smooth creamer milk inside an <strong class="text-seaweed-700">edible seaweed film</strong> sourced sustainably. When warm water hits, the pouch itself melts completely into your drink.
                        </p>
                    </div>

                    <!-- Reactive Impact Calculator (Alpine.js) -->
                    <div x-data="{ cupsPerWeek: 5 }"
                         class="rounded-3xl bg-coffee-900 text-cream-50 p-6 sm:p-7 shadow-xl space-y-4">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <span class="text-[11px] font-bold uppercase tracking-[0.2em] text-seaweed-200">Interactive Sustainability</span>
                                <h3 class="font-serif text-2xl font-bold mt-0.5">Your Yearly Plastic Reduction</h3>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-seaweed-600 text-xs font-bold" x-text="cupsPerWeek + ' cups / wk'"></span>
                        </div>

                        <input type="range" min="1" max="21" x-model="cupsPerWeek"
                               class="w-full accent-seaweed-500 cursor-pointer">

                        <div class="grid grid-cols-2 gap-4 pt-2">
                            <div class="rounded-2xl bg-coffee-800/80 p-4 border border-coffee-700">
                                <span class="block font-serif text-3xl font-bold text-seaweed-200" x-text="(cupsPerWeek * 52)"></span>
                                <span class="text-xs text-cream-200/80">Single-use sachets eliminated / year</span>
                            </div>
                            <div class="rounded-2xl bg-coffee-800/80 p-4 border border-coffee-700">
                                <span class="block font-serif text-3xl font-bold text-cream-50" x-text="((cupsPerWeek * 52) * 4.5).toFixed(0) + 'g'"></span>
                                <span class="text-xs text-cream-200/80">Foil-plastic waste avoided annually</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 3: CATALOGUE (LIVEWIRE REACTIVE + AUTH-GATED SHOP/SHOW) -->
    <section id="catalogue" class="py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl mb-10">
                <span class="text-xs font-bold uppercase tracking-[0.2em] text-seaweed-700">Seduh Lineup</span>
                <h2 class="font-serif text-4xl sm:text-5xl font-bold text-coffee-950 mt-2">
                    Explore Our Catalogue
                </h2>
                <p class="text-coffee-600 mt-3 leading-relaxed">
                    Filter through our edible sachet pouches, signature brewed cups, and campus bundling packs. Sign in whenever you're ready to view detailed variants or place an order.
                </p>
            </div>

            <livewire:catalogue-browser :full-mode="false" />
        </div>
    </section>

    <!-- SECTION 4: HOW IT WORKS -->
    <section id="how-it-works" class="py-20 bg-coffee-900 text-cream-50 relative overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8"
             x-data="{ method: 'iced' }">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-12">
                <div class="max-w-xl">
                    <span class="text-xs font-bold uppercase tracking-[0.2em] text-seaweed-200">Zero Machine Needed</span>
                    <h2 class="font-serif text-4xl sm:text-5xl font-bold mt-2">How Seduh Works</h2>
                    <p class="text-cream-200/80 mt-3">Switch between steaming comfort or chilled café-style iced latte in less than 30 seconds.</p>
                </div>

                <!-- Interactive Method Switcher -->
                <div class="inline-flex p-1.5 rounded-2xl bg-coffee-800 border border-coffee-700 self-start">
                    <button @click="method = 'hot'"
                            type="button"
                            class="px-5 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider transition"
                            :class="method === 'hot' ? 'bg-seaweed-600 text-cream-50 shadow' : 'text-cream-200 hover:text-cream-50'">
                        Hot Brew (20s)
                    </button>
                    <button @click="method = 'iced'"
                            type="button"
                            class="px-5 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider transition"
                            :class="method === 'iced' ? 'bg-seaweed-600 text-cream-50 shadow' : 'text-cream-200 hover:text-cream-50'">
                        Iced Latte Style (30s)
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-3 gap-5">
                    <div class="rounded-3xl bg-coffee-800/80 border border-coffee-700 p-6 space-y-3">
                        <span class="inline-flex w-10 h-10 rounded-full bg-seaweed-600 text-cream-50 font-serif text-xl font-bold items-center justify-center">01</span>
                        <h3 class="font-serif text-2xl font-bold">Drop the Pouch</h3>
                        <p class="text-sm text-cream-200/80 leading-relaxed">
                            Place 1 whole Seduh seaweed sachet inside your cup. Nothing to tear, nothing to throw away.
                        </p>
                    </div>

                    <div class="rounded-3xl bg-coffee-800/80 border border-coffee-700 p-6 space-y-3">
                        <span class="inline-flex w-10 h-10 rounded-full bg-seaweed-600 text-cream-50 font-serif text-xl font-bold items-center justify-center">02</span>
                        <h3 class="font-serif text-2xl font-bold" x-text="method === 'hot' ? 'Pour 180ml Hot' : 'Dissolve in 80ml'"></h3>
                        <p class="text-sm text-cream-200/80 leading-relaxed"
                           x-text="method === 'hot'
                                ? 'Pour 180ml hot water (85–90°C). Watch the natural seaweed membrane melt cleanly.'
                                : 'Dissolve in 80ml warm water first for a rich concentrated coffee-milk base.'">
                        </p>
                    </div>

                    <div class="rounded-3xl bg-coffee-800/80 border border-coffee-700 p-6 space-y-3">
                        <span class="inline-flex w-10 h-10 rounded-full bg-seaweed-600 text-cream-50 font-serif text-xl font-bold items-center justify-center">03</span>
                        <h3 class="font-serif text-2xl font-bold" x-text="method === 'hot' ? 'Stir & Sip Warm' : 'Add Ice & Chill'"></h3>
                        <p class="text-sm text-cream-200/80 leading-relaxed"
                           x-text="method === 'hot'
                                ? 'Give a quick 5-second stir and enjoy smooth espresso notes with creamy body.'
                                : 'Top with cold milk or crystal ice cubes for your crisp iced Seduh Latte.'">
                        </p>
                    </div>
                </div>

                <div class="lg:col-span-5">
                    <div class="rounded-3xl overflow-hidden border-2 border-coffee-700 shadow-2xl aspect-[4/3]">
                        <img :src="method === 'hot' ? '{{ asset('seduh-assets/seduh-espresso-art.jpg') }}' : '{{ asset('seduh-assets/seduh-cup-top.jpg') }}'"
                             alt="Seduh brewing preparation"
                             class="w-full h-full object-cover">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 5: SHOP & OFFICIAL MENU -->
    <section id="shop" class="py-20 bg-cream-50 border-b border-coffee-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                <div class="lg:col-span-5">
                    <div class="rounded-3xl overflow-hidden border border-coffee-200 shadow-xl bg-cream-100">
                        <img src="{{ asset('seduh-assets/seduh-menu.jpg') }}"
                             alt="Official Seduh Menu Pricing Board"
                             class="w-full h-auto object-cover">
                    </div>
                </div>

                <div class="lg:col-span-7 space-y-6">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-[0.2em] text-seaweed-700">Shop &amp; Pick-Up</span>
                        <h2 class="font-serif text-4xl sm:text-5xl font-bold text-coffee-950 mt-2">
                            Take Seduh Anywhere &mdash; Campus Booth or Home Stock.
                        </h2>
                        <p class="text-coffee-700 mt-3 leading-relaxed">
                            Grab fresh iced or hot cups directly at our BINUS BiFest stand, or stock up on 20-bag Seduh Sachet pouches for your dorm, office desk, and travel bag.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="rounded-2xl bg-cream-100 border border-coffee-200 p-4">
                            <span class="text-xs font-bold uppercase text-seaweed-700">Take Home</span>
                            <h3 class="font-serif text-2xl font-bold text-coffee-950 mt-1">Seduh Sachet</h3>
                            <p class="font-bold text-coffee-900 mt-1">Rp 27.000</p>
                            <p class="text-xs text-coffee-600 mt-1">20 edible Robusta pouches</p>
                        </div>

                        <div class="rounded-2xl bg-cream-100 border border-coffee-200 p-4">
                            <span class="text-xs font-bold uppercase text-seaweed-700">Fresh Cup</span>
                            <h3 class="font-serif text-2xl font-bold text-coffee-950 mt-1">Seduh Cup</h3>
                            <p class="font-bold text-coffee-900 mt-1">Rp 20.000</p>
                            <p class="text-xs text-coffee-600 mt-1">Single signature latte</p>
                        </div>

                        <div class="rounded-2xl bg-seaweed-600 text-cream-50 p-4 shadow-md">
                            <span class="text-xs font-bold uppercase text-seaweed-100">Best Deal</span>
                            <h3 class="font-serif text-2xl font-bold mt-1">Bundling</h3>
                            <p class="font-bold mt-1">Rp 34.000 / cup</p>
                            <p class="text-xs text-seaweed-100 mt-1">2-cup campus share pack</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-4 pt-2">
                        @auth
                            <a href="{{ route('shop') }}"
                               class="px-7 py-3.5 rounded-2xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 shadow-md transition">
                                Enter Seduh Shop &rarr;
                            </a>
                        @else
                            <a href="{{ route('shop') }}"
                               class="px-7 py-3.5 rounded-2xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 shadow-md transition">
                                Login to Shop Now &rarr;
                            </a>
                            <a href="{{ route('register') }}"
                               class="px-6 py-3.5 rounded-2xl border border-coffee-300 bg-cream-100 text-coffee-900 text-xs font-bold uppercase tracking-wider hover:bg-cream-200 transition">
                                Register Free Account
                            </a>
                        @endauth
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 6: CUSTOMERS REVIEW -->
    <section id="reviews" class="py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-12">
                <div>
                    <span class="text-xs font-bold uppercase tracking-[0.2em] text-seaweed-700">Trusted on Campus</span>
                    <h2 class="font-serif text-4xl sm:text-5xl font-bold text-coffee-950 mt-2">Customers Review</h2>
                </div>
                <div class="inline-flex items-center gap-3 px-4 py-2.5 rounded-2xl bg-cream-50 border border-coffee-200">
                    <span class="font-serif text-3xl font-bold text-seaweed-700">4.9</span>
                    <div class="text-xs text-coffee-700 leading-tight">
                        <strong class="block text-coffee-950">Average Taster Rating</strong>
                        Across 120+ BiFest &amp; campus tasters
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach ([
                    [
                        'quote' => 'I genuinely expected a weird texture from an edible pouch, but it vanished in hot water in seconds. Creamy espresso flavor without opening any plastic!',
                        'author' => 'Raka Mahendra',
                        'role' => 'Computer Science Student, BINUS',
                        'tag' => 'Seduh Latte Pouch',
                    ],
                    [
                        'quote' => 'Between morning classes and lab deadlines, keeping a Seduh pouch inside my tumbler is a lifesaver. Zero drip gear and saves me from daily café delivery fees.',
                        'author' => 'Clarissa Tan',
                        'role' => 'Visual Communication Design',
                        'tag' => 'Seduh Bundling',
                    ],
                    [
                        'quote' => 'Balanced Robusta kick with smooth milk sweetness. Love that an Indonesia university startup turned seaweed innovation into something genuinely tasty.',
                        'author' => 'Dimas Nugroho',
                        'role' => 'Product Analyst & Coffee Enthusiast',
                        'tag' => 'Seduh Signature Cup',
                    ],
                ] as $review)
                    <blockquote class="bg-cream-50 border border-coffee-200 rounded-3xl p-7 shadow-sm flex flex-col justify-between space-y-6">
                        <div class="space-y-4">
                            <div class="flex items-center gap-1 text-seaweed-600 text-sm">
                                &#9733;&#9733;&#9733;&#9733;&#9733;
                            </div>
                            <p class="text-sm text-coffee-800 leading-relaxed">
                                &ldquo;{{ $review['quote'] }}&rdquo;
                            </p>
                        </div>
                        <footer class="pt-4 border-t border-coffee-200/80 flex items-center justify-between gap-2">
                            <div>
                                <div class="font-bold text-sm text-coffee-950">{{ $review['author'] }}</div>
                                <div class="text-xs text-coffee-500">{{ $review['role'] }}</div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-seaweed-100 text-seaweed-800 text-[10px] font-bold">
                                {{ $review['tag'] }}
                            </span>
                        </footer>
                    </blockquote>
                @endforeach
            </div>
        </div>
    </section>

    <!-- SECTION 7: CONTACT US & FAQ -->
    <section id="contact-faq" class="py-20 bg-cream-200/60 border-t border-coffee-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-start">
                <!-- FAQ Accordion -->
                <div class="lg:col-span-6 space-y-4" x-data="{ openFaq: 0 }">
                    <div class="mb-6">
                        <span class="text-xs font-bold uppercase tracking-[0.2em] text-seaweed-700">Frequently Asked Questions</span>
                        <h2 class="font-serif text-4xl font-bold text-coffee-950 mt-2">Curious About Seaweed Sachets?</h2>
                    </div>

                    @foreach ([
                        [
                            'q' => 'Is the edible seaweed coffee bag 100% safe to consume?',
                            'a' => 'Yes! Our pouch is formulated from food-grade seaweed hydrocolloid film — tasteless, odorless, and completely safe to dissolve and drink alongside your coffee milk.',
                        ],
                        [
                            'q' => 'Does it leave a fishy taste or chewy residue?',
                            'a' => 'Not at all. The refined seaweed film is neutral-flavored and dissolves fully in hot water (85–90°C) within ~20 seconds of gentle stirring, leaving zero residue.',
                        ],
                        [
                            'q' => 'Can I prepare Seduh as an iced latte?',
                            'a' => 'Definitely! Dissolve the sachet in 80ml warm/hot water first for 15 seconds, then pour it straight over a glass packed with ice cubes and extra cold milk if preferred.',
                        ],
                        [
                            'q' => 'Why do I need to log in to view details or shop in the Catalogue?',
                            'a' => 'Logging in ensures verified student/customer orders for smooth BINUS campus booth pick-up, QR verification, and personalized order tracking.',
                        ],
                    ] as $idx => $faq)
                        <div class="rounded-2xl bg-cream-50 border border-coffee-200 overflow-hidden">
                            <button @click="openFaq = openFaq === {{ $idx }} ? null : {{ $idx }}"
                                    type="button"
                                    class="w-full px-6 py-4 text-left flex items-center justify-between gap-4 font-bold text-sm text-coffee-950 hover:bg-cream-100/70 transition">
                                <span>{{ $faq['q'] }}</span>
                                <span class="text-seaweed-700 text-lg font-bold shrink-0" x-text="openFaq === {{ $idx }} ? '−' : '+'"></span>
                            </button>
                            <div x-show="openFaq === {{ $idx }}" x-transition x-cloak class="px-6 pb-5 text-sm text-coffee-600 leading-relaxed border-t border-coffee-200/60 pt-3">
                                {{ $faq['a'] }}
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Livewire Contact Us Form -->
                <div class="lg:col-span-6">
                    <livewire:contact-form />
                </div>
            </div>
        </div>
    </section>
</x-layouts.app>

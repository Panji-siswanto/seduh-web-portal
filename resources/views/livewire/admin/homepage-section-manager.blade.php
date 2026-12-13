<div class="space-y-8">
    @if ($statusMessage)
        <div class="rounded-2xl bg-seaweed-100 border border-seaweed-200 px-5 py-3.5 text-sm font-medium text-seaweed-900 flex items-center justify-between gap-4">
            <span>{{ $statusMessage }}</span>
            <button type="button" wire:click="$set('statusMessage', null)" class="text-xs font-bold uppercase tracking-wider text-seaweed-800 hover:underline">Dismiss</button>
        </div>
    @endif

    @if ($translationNotice)
        <div class="rounded-2xl bg-amber-50 border border-amber-200 px-5 py-3.5 text-sm font-medium text-amber-900 flex items-center justify-between gap-4">
            <span>{{ $translationNotice }}</span>
            <button type="button" wire:click="$set('translationNotice', null)" class="text-xs font-bold uppercase tracking-wider text-amber-800 hover:underline">Dismiss</button>
        </div>
    @endif

    <div class="rounded-2xl bg-cream-200/70 border border-coffee-200 px-5 py-3.5 text-xs text-coffee-800">
        <strong>100% Dynamic Company Profile:</strong> Every section on the public homepage (<span class="font-mono">/</span>) reads directly from the database. Sections left empty stay hidden until populated here (or via Banners, Catalogue, Pickup Points, FAQs, and Reviews).
    </div>

    {{-- 0. PROMO STRIP (TEXT-ONLY TOP ANNOUNCEMENT BAR) --}}
    <form wire:submit="savePromoStrip" class="rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 bg-cream-200/70 border-b border-coffee-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-serif text-2xl font-bold text-coffee-950">Promo Strip: Top Announcement Bar</h3>
                <p class="text-xs text-coffee-600">Text-only announcement bar displayed above the homepage hero. No image upload required.</p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button"
                        wire:click="autoFillPromoIndonesian"
                        class="px-3.5 py-1.5 rounded-xl bg-coffee-900 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-coffee-800 transition">
                    Auto-fill ID
                </button>
                <button type="button"
                        wire:click="clearPromoStrip"
                        wire:confirm="Remove the Promo Strip from the homepage?"
                        class="px-3.5 py-1.5 rounded-xl border border-red-200 bg-red-50 text-xs font-bold text-red-700 hover:bg-red-100 transition">
                    Clear Promo
                </button>
            </div>
        </div>

        <div class="p-6 space-y-4">
            <div x-show="($wire.promoTitle || '').trim() !== ''"
                 x-cloak
                 class="rounded-2xl bg-coffee-900 text-cream-50 px-4 py-2.5 flex flex-wrap items-center justify-center gap-2.5 text-xs border border-coffee-800">
                <span class="px-2.5 py-0.5 rounded-full bg-seaweed-600 text-cream-50 font-bold uppercase tracking-wider">Promo</span>
                <span class="font-semibold" x-text="$wire.promoTitle"></span>
                <span class="text-cream-200/80" x-show="($wire.promoSubtitle || '').trim() !== ''" x-text="'— ' + $wire.promoSubtitle"></span>
                <span class="font-bold text-seaweed-200 underline" x-show="($wire.promoLinkUrl || '').trim() !== ''">Explore &rarr;</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Promo Headline *</label>
                    <input type="text" wire:model="promoTitle" placeholder="Campus BiFest Duo Pack - Rp 34.000" class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                    @error('promoTitle') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Link URL (Optional)</label>
                    <input type="text" wire:model="promoLinkUrl" placeholder="/shop" class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                    @error('promoLinkUrl') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Supporting Copy (Optional · EN)</label>
                <input type="text" wire:model="promoSubtitle" placeholder="Pre-order online and skip the queue at our BINUS Anggrek West Lobby booth." class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                @error('promoSubtitle') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 rounded-2xl border border-seaweed-200 bg-seaweed-50/50 p-4">
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-seaweed-800 mb-1">Promo Headline (ID)</label>
                    <input type="text" wire:model="promoTitleId" placeholder="Paket Duo BiFest Kampus - Rp 34.000" class="w-full rounded-xl border-seaweed-200 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-seaweed-800 mb-1">Supporting Copy (ID)</label>
                    <input type="text" wire:model="promoSubtitleId" placeholder="Terjemahan subjudul opsional..." class="w-full rounded-xl border-seaweed-200 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Starts At (Optional)</label>
                    <input type="datetime-local" wire:model="promoStartsAt" class="w-full rounded-xl border-coffee-300 bg-white text-xs text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Ends At (Optional)</label>
                    <input type="datetime-local" wire:model="promoEndsAt" class="w-full rounded-xl border-coffee-300 bg-white text-xs text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                    @error('promoEndsAt') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="pt-3 border-t border-coffee-200 flex flex-wrap items-center justify-between gap-4">
                <label class="inline-flex items-center gap-2 text-sm font-semibold text-coffee-900 cursor-pointer">
                    <input type="checkbox" wire:model="promoActive" class="rounded border-coffee-300 text-seaweed-600 focus:ring-seaweed-500" />
                    <span>Show promo strip on homepage</span>
                </label>

                <button type="submit" class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                    Save Promo Strip
                </button>
            </div>
        </div>
    </form>

    {{-- 1. HERO CONTENT FEEDER --}}
    <form wire:submit="saveHeroSection" class="rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 bg-cream-200/70 border-b border-coffee-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-serif text-2xl font-bold text-coffee-950">Section 1: Hero Details &amp; Metrics</h3>
                <p class="text-xs text-coffee-600">Pairs with your active <span class="font-mono">hero</span> banner from the Banners tab.</p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button"
                        wire:click="autoFillHeroIndonesian"
                        class="px-3.5 py-1.5 rounded-xl bg-coffee-900 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-coffee-800 transition">
                    Auto-fill ID
                </button>
                <button type="button"
                        wire:click="clearHeroSection"
                        wire:confirm="Clear all Hero section settings?"
                        class="px-3.5 py-1.5 rounded-xl border border-red-200 bg-red-50 text-xs font-bold text-red-700 hover:bg-red-100 transition">
                    Clear Section
                </button>
            </div>
        </div>

        <div class="p-6 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Top Eyebrow Badge</label>
                    <input type="text" wire:model="heroBadge" placeholder="BINUS Venture Creation • BiFest Startup" class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                    @error('heroBadge') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Innovation Tag Label</label>
                    <input type="text" wire:model="heroInnovationLabel" placeholder="Core Innovation" class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Innovation Tag Title</label>
                    <input type="text" wire:model="heroInnovationTitle" placeholder="Edible Seaweed Bag" class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 rounded-2xl border border-seaweed-200 bg-seaweed-50/50 p-4">
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-seaweed-800 mb-1">Eyebrow Badge (ID)</label>
                    <input type="text" wire:model="heroBadgeId" placeholder="Indonesian badge..." class="w-full rounded-xl border-seaweed-200 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-seaweed-800 mb-1">Innovation Label (ID)</label>
                    <input type="text" wire:model="heroInnovationLabelId" placeholder="Inovasi Utama" class="w-full rounded-xl border-seaweed-200 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-seaweed-800 mb-1">Innovation Title (ID)</label>
                    <input type="text" wire:model="heroInnovationTitleId" placeholder="Kantung Rumput Laut Edibel" class="w-full rounded-xl border-seaweed-200 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-center">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Secondary Floating Image (Upload)</label>
                    <input type="file" wire:model="heroSecondaryUpload" accept="image/*" class="w-full text-xs text-coffee-700" />
                    @error('heroSecondaryUpload') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    @if ($heroSecondaryImage)
                        <p class="text-[11px] font-mono text-coffee-500 mt-1">Current: {{ $heroSecondaryImage }}</p>
                    @endif
                </div>
                @if ($this->resolveImageUrl($heroSecondaryImage))
                    <div class="flex justify-end">
                        <img src="{{ $this->resolveImageUrl($heroSecondaryImage) }}" alt="Hero secondary preview" class="h-16 w-16 rounded-xl object-cover border border-coffee-200" />
                    </div>
                @endif
            </div>

            <div class="space-y-2 pt-2">
                <div class="flex items-center justify-between">
                    <label class="text-xs font-bold uppercase tracking-wider text-coffee-700">Hero Highlight Metrics</label>
                    <button type="button" wire:click="addHeroMetric" class="text-xs font-bold text-seaweed-700 hover:underline">+ Add Metric</button>
                </div>

                @foreach ($heroMetrics as $idx => $metric)
                    <div wire:key="hero-metric-{{ $idx }}" class="space-y-1.5">
                        <div class="grid grid-cols-12 gap-3 items-center">
                            <input type="text" wire:model="heroMetrics.{{ $idx }}.value" placeholder="20s" class="col-span-4 rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                            <input type="text" wire:model="heroMetrics.{{ $idx }}.label" placeholder="Clean Dissolve (EN)" class="col-span-7 rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                            <button type="button" wire:click="removeHeroMetric({{ $idx }})" class="col-span-1 py-2 rounded-xl border border-red-200 bg-red-50 text-xs font-bold text-red-700 hover:bg-red-100">X</button>
                        </div>
                        <div class="grid grid-cols-12 gap-3 items-center">
                            <input type="text" wire:model="heroMetrics.{{ $idx }}.value_id" placeholder="Nilai (ID, opsional)" class="col-span-4 rounded-xl border-seaweed-200 bg-seaweed-50/40 text-xs text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                            <input type="text" wire:model="heroMetrics.{{ $idx }}.label_id" placeholder="Label Bahasa Indonesia (opsional)" class="col-span-7 rounded-xl border-seaweed-200 bg-seaweed-50/40 text-xs text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                            <div class="col-span-1"></div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="pt-3 border-t border-coffee-200 flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                    Save Hero Settings
                </button>
            </div>
        </div>
    </form>

    {{-- 2. ABOUT SEDUH & BRAND GALLERY FEEDER --}}
    <div class="rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 bg-cream-200/70 border-b border-coffee-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-serif text-2xl font-bold text-coffee-950">Section 2: About Seduh &amp; Brand Gallery</h3>
                <p class="text-xs text-coffee-600">Controls brand story copy, interactive sustainability calculator, and gallery photos.</p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button"
                        wire:click="autoFillAboutIndonesian"
                        class="px-3.5 py-1.5 rounded-xl bg-coffee-900 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-coffee-800 transition">
                    Auto-fill ID
                </button>
                <button type="button"
                        wire:click="clearAboutSection"
                        wire:confirm="Clear the entire About section?"
                        class="px-3.5 py-1.5 rounded-xl border border-red-200 bg-red-50 text-xs font-bold text-red-700 hover:bg-red-100 transition">
                    Clear Section
                </button>
            </div>
        </div>

        <div class="p-6 space-y-6">
            <form wire:submit="saveAboutSection" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Eyebrow</label>
                        <input type="text" wire:model="aboutEyebrow" placeholder="About Seduh" class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Section Heading *</label>
                        <input type="text" wire:model="aboutTitle" placeholder="Built by Students for Busy Days & Cleaner Mornings." class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                        @error('aboutTitle') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Paragraph 1 *</label>
                        <textarea rows="3" wire:model="aboutBody1" class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500"></textarea>
                        @error('aboutBody1') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Paragraph 2</label>
                        <textarea rows="3" wire:model="aboutBody2" class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500"></textarea>
                    </div>
                </div>

                <div class="rounded-2xl border border-seaweed-200 bg-seaweed-50/50 p-4 space-y-3">
                    <p class="text-xs font-bold uppercase tracking-wider text-seaweed-800">Indonesian Translation (About ID)</p>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-coffee-700 mb-1">Eyebrow (ID)</label>
                            <input type="text" wire:model="aboutEyebrowId" placeholder="Tentang Seduh" class="w-full rounded-xl border-seaweed-200 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-[11px] font-bold uppercase text-coffee-700 mb-1">Section Heading (ID)</label>
                            <input type="text" wire:model="aboutTitleId" placeholder="Judul About dalam Bahasa Indonesia..." class="w-full rounded-xl border-seaweed-200 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <textarea rows="2" wire:model="aboutBody1Id" placeholder="Paragraf 1 (ID)..." class="w-full rounded-xl border-seaweed-200 bg-white text-xs text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500"></textarea>
                        <textarea rows="2" wire:model="aboutBody2Id" placeholder="Paragraf 2 (ID)..." class="w-full rounded-xl border-seaweed-200 bg-white text-xs text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500"></textarea>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-6">
                    <label class="inline-flex items-center gap-2 text-sm font-semibold text-coffee-900 cursor-pointer">
                        <input type="checkbox" wire:model="aboutSustainabilityEnabled" class="rounded border-coffee-300 text-seaweed-600 focus:ring-seaweed-500" />
                        <span>Show Sustainability Plastic-Reduction Calculator</span>
                    </label>
                    <div class="flex items-center gap-2">
                        <label class="text-xs font-bold uppercase text-coffee-700">Grams / Sachet</label>
                        <input type="text" wire:model="aboutGramsPerSachet" class="w-24 rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                        Save About Copy
                    </button>
                </div>
            </form>

            <div class="pt-5 border-t border-coffee-200 space-y-4">
                <h4 class="text-xs font-bold uppercase tracking-wider text-coffee-700">Brand Gallery Photos ({{ count($aboutGallery) }})</h4>

                @if (count($aboutGallery) > 0)
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                        @foreach ($aboutGallery as $idx => $photo)
                            <div wire:key="about-photo-{{ $idx }}" class="rounded-2xl bg-white border border-coffee-200 p-3 flex items-center gap-3">
                                @if ($this->resolveImageUrl($photo['path'] ?? null))
                                    <img src="{{ $this->resolveImageUrl($photo['path']) }}" alt="Gallery" class="h-14 w-14 rounded-xl object-cover shrink-0 border border-coffee-200" />
                                @endif
                                <p class="text-xs text-coffee-700 flex-1 line-clamp-2">{{ $photo['caption'] ?? '' }}</p>
                                <button type="button" wire:click="removeGalleryPhoto({{ $idx }})" class="px-2.5 py-1 rounded-lg border border-red-200 bg-red-50 text-xs font-bold text-red-700 hover:bg-red-100">X</button>
                            </div>
                        @endforeach
                    </div>
                @endif

                <form wire:submit="addGalleryPhoto" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end bg-cream-100 rounded-2xl p-4 border border-coffee-200">
                    <div class="md:col-span-4">
                        <label class="block text-[11px] font-bold uppercase text-coffee-600 mb-1">Upload Photo *</label>
                        <input type="file" wire:model="newGalleryUpload" accept="image/*" class="w-full text-xs text-coffee-700" />
                        @error('newGalleryUpload') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-[11px] font-bold uppercase text-coffee-600 mb-1">Caption (EN) *</label>
                        <input type="text" wire:model="newGalleryCaption" placeholder="Caption (EN)..." class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                        @error('newGalleryCaption') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-[11px] font-bold uppercase text-seaweed-700 mb-1">Caption (ID)</label>
                        <input type="text" wire:model="newGalleryCaptionId" placeholder="Keterangan (ID, opsional)..." class="w-full rounded-xl border-seaweed-200 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                    </div>
                    <div class="md:col-span-2">
                        <button type="submit" class="w-full px-4 py-2.5 rounded-xl bg-coffee-900 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-coffee-800 transition">
                            + Add Photo
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- 3. HOW IT WORKS FEEDER --}}
    <form wire:submit="saveHowItWorksSection" class="rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 bg-cream-200/70 border-b border-coffee-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-serif text-2xl font-bold text-coffee-950">Section 4: How It Works (Hot &amp; Iced Steps)</h3>
                <p class="text-xs text-coffee-600">Interactive brewing guide with customizable Hot Brew and Iced Latte steps and photos.</p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button"
                        wire:click="autoFillHowItWorksIndonesian"
                        class="px-3.5 py-1.5 rounded-xl bg-coffee-900 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-coffee-800 transition">
                    Auto-fill ID
                </button>
                <button type="button"
                        wire:click="clearHowItWorksSection"
                        wire:confirm="Clear the entire How It Works section?"
                        class="px-3.5 py-1.5 rounded-xl border border-red-200 bg-red-50 text-xs font-bold text-red-700 hover:bg-red-100 transition">
                    Clear Section
                </button>
            </div>
        </div>

        <div class="p-6 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Eyebrow</label>
                    <input type="text" wire:model="howEyebrow" placeholder="Zero Machine Needed" class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Heading *</label>
                    <input type="text" wire:model="howTitle" placeholder="How Seduh Works" class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                    @error('howTitle') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Subtitle (EN)</label>
                <input type="text" wire:model="howSubtitle" class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
            </div>

            <div class="rounded-2xl border border-seaweed-200 bg-seaweed-50/50 p-4 space-y-3">
                <p class="text-xs font-bold uppercase tracking-wider text-seaweed-800">Indonesian Translation (How It Works ID)</p>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <input type="text" wire:model="howEyebrowId" placeholder="Eyebrow (ID)" class="rounded-xl border-seaweed-200 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                    <input type="text" wire:model="howTitleId" placeholder="Heading (ID)" class="md:col-span-2 rounded-xl border-seaweed-200 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                </div>
                <input type="text" wire:model="howSubtitleId" placeholder="Subtitle (ID)" class="w-full rounded-xl border-seaweed-200 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="rounded-2xl bg-cream-100 border border-coffee-200 p-4 space-y-2">
                    <label class="block text-xs font-bold uppercase text-coffee-700">Hot Brew Photo (Upload)</label>
                    <input type="file" wire:model="howHotUpload" accept="image/*" class="w-full text-xs text-coffee-700" />
                    @if ($howHotImage)
                        <p class="text-[11px] font-mono text-coffee-500">Current: {{ $howHotImage }}</p>
                    @endif
                </div>
                <div class="rounded-2xl bg-cream-100 border border-coffee-200 p-4 space-y-2">
                    <label class="block text-xs font-bold uppercase text-coffee-700">Iced Latte Photo (Upload)</label>
                    <input type="file" wire:model="howIcedUpload" accept="image/*" class="w-full text-xs text-coffee-700" />
                    @if ($howIcedImage)
                        <p class="text-[11px] font-mono text-coffee-500">Current: {{ $howIcedImage }}</p>
                    @endif
                </div>
            </div>

            <div class="space-y-3 pt-2">
                <div class="flex items-center justify-between">
                    <label class="text-xs font-bold uppercase tracking-wider text-coffee-700">Brewing Steps *</label>
                    <button type="button" wire:click="addHowStep" class="text-xs font-bold text-seaweed-700 hover:underline">+ Add Step</button>
                </div>

                @foreach ($howSteps as $idx => $step)
                    <div wire:key="how-step-{{ $idx }}" class="rounded-2xl bg-cream-100 border border-coffee-200 p-4 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold uppercase text-seaweed-700">Step {{ $step['number'] ?? ($idx + 1) }}</span>
                            @if (count($howSteps) > 1)
                                <button type="button" wire:click="removeHowStep({{ $idx }})" class="text-xs font-bold text-red-700 hover:underline">Remove</button>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div class="space-y-2">
                                <input type="text" wire:model="howSteps.{{ $idx }}.title_hot" placeholder="Hot Brew Title (EN)" class="w-full rounded-xl border-coffee-300 bg-white text-xs text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                                <textarea rows="2" wire:model="howSteps.{{ $idx }}.desc_hot" placeholder="Hot Brew Description (EN)" class="w-full rounded-xl border-coffee-300 bg-white text-xs text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500"></textarea>
                                <input type="text" wire:model="howSteps.{{ $idx }}.title_hot_id" placeholder="Hot Brew Title (ID)" class="w-full rounded-xl border-seaweed-200 bg-seaweed-50/40 text-xs text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                                <textarea rows="2" wire:model="howSteps.{{ $idx }}.desc_hot_id" placeholder="Hot Brew Description (ID)" class="w-full rounded-xl border-seaweed-200 bg-seaweed-50/40 text-xs text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500"></textarea>
                            </div>
                            <div class="space-y-2">
                                <input type="text" wire:model="howSteps.{{ $idx }}.title_iced" placeholder="Iced Latte Title (EN)" class="w-full rounded-xl border-coffee-300 bg-white text-xs text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                                <textarea rows="2" wire:model="howSteps.{{ $idx }}.desc_iced" placeholder="Iced Latte Description (EN)" class="w-full rounded-xl border-coffee-300 bg-white text-xs text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500"></textarea>
                                <input type="text" wire:model="howSteps.{{ $idx }}.title_iced_id" placeholder="Iced Latte Title (ID)" class="w-full rounded-xl border-seaweed-200 bg-seaweed-50/40 text-xs text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                                <textarea rows="2" wire:model="howSteps.{{ $idx }}.desc_iced_id" placeholder="Iced Latte Description (ID)" class="w-full rounded-xl border-seaweed-200 bg-seaweed-50/40 text-xs text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500"></textarea>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="pt-3 border-t border-coffee-200 flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                    Save How It Works
                </button>
            </div>
        </div>
    </form>

    {{-- 4. SHOP SECTION INTRO FEEDER --}}
    <form wire:submit="saveShopSection" class="rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 bg-cream-200/70 border-b border-coffee-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-serif text-2xl font-bold text-coffee-950">Section 5: Shop &amp; Official Menu Intro</h3>
                <p class="text-xs text-coffee-600">Featured product cards auto-populate from Catalogue, menu board from the <span class="font-mono">catalogue_top</span> banner, and booths from Pickup Points.</p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button"
                        wire:click="autoFillShopIndonesian"
                        class="px-3.5 py-1.5 rounded-xl bg-coffee-900 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-coffee-800 transition">
                    Auto-fill ID
                </button>
                <button type="button"
                        wire:click="clearShopSection"
                        wire:confirm="Clear Shop section intro copy?"
                        class="px-3.5 py-1.5 rounded-xl border border-red-200 bg-red-50 text-xs font-bold text-red-700 hover:bg-red-100 transition">
                    Clear Shop Copy
                </button>
            </div>
        </div>

        <div class="p-6 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Shop Eyebrow</label>
                    <input type="text" wire:model="shopEyebrow" placeholder="Shop & Pick-Up" class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                    @error('shopEyebrow') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Shop Heading</label>
                    <input type="text" wire:model="shopTitle" placeholder="Take Seduh Anywhere — Campus Booth or Home Stock." class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                    @error('shopTitle') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Shop Subtitle (EN)</label>
                <textarea rows="2" wire:model="shopSubtitle" class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500"></textarea>
                @error('shopSubtitle') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="rounded-2xl border border-seaweed-200 bg-seaweed-50/50 p-4 space-y-3">
                <p class="text-xs font-bold uppercase tracking-wider text-seaweed-800">Indonesian Translation (Shop Intro ID)</p>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <input type="text" wire:model="shopEyebrowId" placeholder="Shop Eyebrow (ID)" class="rounded-xl border-seaweed-200 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                    <input type="text" wire:model="shopTitleId" placeholder="Shop Heading (ID)" class="md:col-span-2 rounded-xl border-seaweed-200 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                </div>
                <textarea rows="2" wire:model="shopSubtitleId" placeholder="Shop Subtitle (ID)" class="w-full rounded-xl border-seaweed-200 bg-white text-xs text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500"></textarea>
            </div>

            <div class="pt-3 border-t border-coffee-200 flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                    Save Shop Intro
                </button>
            </div>
        </div>
    </form>

    {{-- 5. FOOTER & BRAND IDENTITY FEEDER --}}
    <form wire:submit="saveFooterSection" class="rounded-3xl bg-cream-50 border border-coffee-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 bg-cream-200/70 border-b border-coffee-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-serif text-2xl font-bold text-coffee-950">Footer &amp; Brand Identity</h3>
                <p class="text-xs text-coffee-600">Controls global store name, tagline, campus address, contact email, sustainability badge, and footer description.</p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button"
                        wire:click="autoFillFooterIndonesian"
                        class="px-3.5 py-1.5 rounded-xl bg-coffee-900 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-coffee-800 transition">
                    Auto-fill ID
                </button>
                <button type="button"
                        wire:click="clearFooterSection"
                        wire:confirm="Clear Footer & Brand Identity settings?"
                        class="px-3.5 py-1.5 rounded-xl border border-red-200 bg-red-50 text-xs font-bold text-red-700 hover:bg-red-100 transition">
                    Clear Footer Copy
                </button>
            </div>
        </div>

        <div class="p-6 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Store Name</label>
                    <input type="text" wire:model="storeName" placeholder="Seduh" class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                    @error('storeName') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Store Tagline</label>
                    <input type="text" wire:model="storeTagline" placeholder="Dissolvable Seaweed Coffee Milk" class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                    @error('storeTagline') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Contact Email</label>
                    <input type="email" wire:model="storeContactEmail" placeholder="hello@seduh.test" class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                    @error('storeContactEmail') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Footer Campus / Location</label>
                    <input type="text" wire:model="storeLocation" placeholder="BINUS University — Kemanggisan, Jakarta" class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                    @error('storeLocation') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Footer Sustainability Badge</label>
                    <input type="text" wire:model="storeFooterBadge" placeholder="100% Plastic-Free Edible Seaweed Sachet" class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                    @error('storeFooterBadge') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-coffee-700 mb-1">Footer Description (EN)</label>
                <textarea rows="2" wire:model="storeFooterDescription" class="w-full rounded-xl border-coffee-300 bg-white text-sm text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500"></textarea>
                @error('storeFooterDescription') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="rounded-2xl border border-seaweed-200 bg-seaweed-50/50 p-4 space-y-3">
                <p class="text-xs font-bold uppercase tracking-wider text-seaweed-800">Indonesian Translation (Footer &amp; Brand ID)</p>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <input type="text" wire:model="storeTaglineId" placeholder="Store Tagline (ID)" class="rounded-xl border-seaweed-200 bg-white text-xs text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                    <input type="text" wire:model="storeLocationId" placeholder="Campus / Location (ID)" class="rounded-xl border-seaweed-200 bg-white text-xs text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                    <input type="text" wire:model="storeFooterBadgeId" placeholder="Sustainability Badge (ID)" class="rounded-xl border-seaweed-200 bg-white text-xs text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500" />
                </div>
                <textarea rows="2" wire:model="storeFooterDescriptionId" placeholder="Footer Description (ID)" class="w-full rounded-xl border-seaweed-200 bg-white text-xs text-coffee-950 focus:border-seaweed-500 focus:ring-seaweed-500"></textarea>
            </div>

            <div class="pt-3 border-t border-coffee-200 flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-seaweed-600 text-cream-50 text-xs font-bold uppercase tracking-wider hover:bg-seaweed-700 transition">
                    Save Footer &amp; Brand Settings
                </button>
            </div>
        </div>
    </form>
</div>

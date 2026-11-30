<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class CatalogueBrowser extends Component
{
    public bool $fullMode = false;

    public string $activeCategory = 'all';

    public string $search = '';

    public bool $showAuthModal = false;

    public ?array $selectedProduct = null;

    public int $selectedQuantity = 1;

    public string $selectedPrep = 'Iced Latte Style';

    public array $bag = [];

    public function getProductsProperty(): array
    {
        $catalog = [
            [
                'slug' => 'seduh-sachet-20',
                'name' => 'Seduh Latte Pouch',
                'subtitle' => '20 Edible Coffee Bags • Robusta Beans',
                'category' => 'sachet',
                'category_label' => 'Sachet Pouch',
                'price' => 27000,
                'price_display' => 'Rp 27.000',
                'unit' => 'per 20-bag pouch',
                'image' => 'seduh-assets/seduh-pouch.jpg',
                'badge' => 'Best Value',
                'notes' => 'Indonesian Robusta, creamy milk blend, zero-waste edible seaweed pouch.',
                'details' => 'Contains 20 dissolvable coffee milk bags wrapped in a natural seaweed membrane. Simply drop into hot water — dissolves cleanly without leaving residue or plastic sachet trash.',
                'specs' => ['20 Dissolvable Bags', 'Selected Robusta Beans', '100% Edible Seaweed Film', 'Dissolves in ~20 Seconds'],
            ],
            [
                'slug' => 'seduh-signature-cup',
                'name' => 'Seduh Signature Cup',
                'subtitle' => 'Freshly Brewed • Ready-to-Drink',
                'category' => 'ready',
                'category_label' => 'Ready-to-Drink',
                'price' => 20000,
                'price_display' => 'Rp 20.000',
                'unit' => 'per cup',
                'image' => 'seduh-assets/seduh-cup-balcony.jpg',
                'badge' => 'Signature',
                'notes' => 'Silky coffee milk dissolved fresh to order — balanced sweetness and roasted aroma.',
                'details' => 'Our signature café-grade cup prepared fresh from our dissolvable Robusta-milk matrix. Available steaming hot or shaken over crystal ice at BINUS campus booths.',
                'specs' => ['350 ml Signature Cup', 'Hot or Iced Serve', 'Zero Plastic Bag Waste', 'Fresh Campus Pick-Up'],
            ],
            [
                'slug' => 'seduh-duo-bundling',
                'name' => 'Seduh Bundling (Duo Pack)',
                'subtitle' => '2 Signature Cups • Campus Share Deal',
                'category' => 'bundling',
                'category_label' => 'Bundling',
                'price' => 34000,
                'price_display' => 'Rp 34.000',
                'unit' => 'per cup (Rp 40K bundle)',
                'image' => 'seduh-assets/seduh-cup-swirl.jpg',
                'badge' => 'Save Rp 10K',
                'notes' => 'Two freshly brewed Seduh cups made for study sessions and group sprints.',
                'details' => 'Built for BINUS study partners and busy studio sessions. Get two freshly brewed Seduh Latte cups at Rp 25.000 each — crisp crema meets smooth milk.',
                'specs' => ['2 x 350 ml Cups', 'Hot or Iced Mix', 'Campus Pick-Up Priority', 'Rp 10.000 Bundle Savings'],
            ],
            [
                'slug' => 'seduh-trio-flight',
                'name' => 'Seduh Trio Tasting Flight',
                'subtitle' => 'Coffee Milk • Matcha • Chcolate',
                'category' => 'bundling',
                'category_label' => 'Bundling',
                'price' => 55000,
                'price_display' => 'Rp 55.000',
                'unit' => '3-cup flight',
                'image' => 'seduh-assets/seduh-trio.jpg',
                'badge' => 'BiFest Favorite',
                'notes' => 'Explore all three signature moods in one tray — crafted for true flavor explorers.',
                'details' => 'Only one? Perhaps two? Alright, make it three. Enjoy Creamy Milk Coffee, Botanical Green Matcha Latte, and Bold Iced Americano in our signature campus tasting flight.',
                'specs' => ['3 Distinct Profiles', 'Perfect for Group Sharing', 'Edible Pouch Base', 'Limited BiFest Menu'],
            ],
        ];

        return array_values(array_filter($catalog, function (array $item): bool {
            $matchesCategory = $this->activeCategory === 'all' || $item['category'] === $this->activeCategory;
            $matchesSearch = $this->search === ''
                || str_contains(strtolower($item['name'].' '.$item['subtitle'].' '.$item['notes']), strtolower($this->search));

            return $matchesCategory && $matchesSearch;
        }));
    }

    public function setCategory(string $category): void
    {
        $this->activeCategory = $category;
    }

    public function inspectProduct(string $slug): void
    {
        if (! Auth::check()) {
            $this->selectedProduct = null;
            $this->showAuthModal = true;

            return;
        }

        $match = collect($this->products)->firstWhere('slug', $slug);
        if (! $match) {
            return;
        }

        $this->selectedProduct = $match;
        $this->selectedQuantity = 1;
        $this->selectedPrep = $match['category'] === 'sachet' ? '20-Bag Box (Sealed)' : 'Iced Latte Style';
    }

    public function closeModals(): void
    {
        $this->showAuthModal = false;
        $this->selectedProduct = null;
    }

    public function incrementQty(): void
    {
        $this->selectedQuantity = min(20, $this->selectedQuantity + 1);
    }

    public function decrementQty(): void
    {
        $this->selectedQuantity = max(1, $this->selectedQuantity - 1);
    }

    public function addToBag(): void
    {
        if (! Auth::check() || ! $this->selectedProduct) {
            $this->showAuthModal = true;

            return;
        }

        $key = $this->selectedProduct['slug'].'|'.$this->selectedPrep;

        if (isset($this->bag[$key])) {
            $this->bag[$key]['qty'] += $this->selectedQuantity;
        } else {
            $this->bag[$key] = [
                'name' => $this->selectedProduct['name'],
                'prep' => $this->selectedPrep,
                'price' => $this->selectedProduct['price'],
                'qty' => $this->selectedQuantity,
            ];
        }

        $this->selectedProduct = null;
        session()->flash('bag_notice', 'Added to your Seduh order preview! Full online checkout launches after database & Midtrans setup.');
    }

    public function removeFromBag(string $key): void
    {
        unset($this->bag[$key]);
    }

    public function getBagTotalProperty(): int
    {
        return collect($this->bag)->sum(fn ($item) => $item['price'] * $item['qty']);
    }

    public function render()
    {
        return view('livewire.catalogue-browser');
    }
}

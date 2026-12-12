<?php

namespace App\Livewire\Customer;

use App\Models\CartItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\On;
use Livewire\Component;

class CartBadge extends Component
{
    public int $count = 0;

    public bool $isActive = false;

    public function mount(): void
    {
        $this->isActive = request()->routeIs('cart');
        $this->syncCount();
    }

    #[On('cart-updated')]
    public function refreshCount(): void
    {
        $this->syncCount();
        $this->dispatch('cart-count-synced', count: $this->count);
    }

    private function syncCount(): void
    {
        if (! Auth::check() || ! Schema::hasTable('carts') || ! Schema::hasTable('cart_items')) {
            $this->count = 0;

            return;
        }

        $this->count = (int) CartItem::whereHas('cart', fn ($q) => $q->where('user_id', Auth::id()))
            ->sum('quantity');
    }

    public function render()
    {
        return view('livewire.customer.cart-badge');
    }
}
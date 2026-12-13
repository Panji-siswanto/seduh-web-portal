<?php

namespace App\Livewire\Customer;

use App\Enums\OrderStatus;
use App\Models\Cart;
use App\Models\Order;
use App\Services\ExpiredOrderReleaser;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class BagAndOrdersHub extends Component
{
    public string $stage = 'cart';

    /** @var list<string> */
    private const VALID_STAGES = [
        'cart',
        'all',
        'pending_payment',
        'paid',
        'processing',
        'ready_shipped',
        'finished',
        'cancelled',
    ];

    public function mount(string $initialStage = 'cart'): void
    {
        if (trim((string) request()->query('order', '')) !== '' && $initialStage === 'cart') {
            $initialStage = 'all';
        }

        $this->stage = in_array($initialStage, self::VALID_STAGES, true) ? $initialStage : 'cart';
    }

    public function setStage(string $stage): void
    {
        if (! in_array($stage, self::VALID_STAGES, true)) {
            return;
        }

        $this->stage = $stage;
    }

    #[On('cart-updated')]
    #[On('orders-updated')]
    public function refreshCounts(): void
    {
        // Triggers Livewire re-render so live stage pill counters stay synced.
    }

    public function render()
    {
        $userId = Auth::id();

        if ($userId) {
            app(ExpiredOrderReleaser::class)->release((int) $userId);
        }

        $cart = $userId ? Cart::where('user_id', $userId)->with('items')->first() : null;
        $cartUnits = (int) ($cart?->items->sum('quantity') ?? 0);

        $rawCounts = $userId
            ? Order::where('user_id', $userId)
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->map(fn ($count) => (int) $count)
                ->all()
            : [];

        $countFor = fn (OrderStatus $status): int => $rawCounts[$status->value] ?? 0;

        $counts = [
            'cart' => $cartUnits,
            'all' => array_sum($rawCounts),
            'pending_payment' => $countFor(OrderStatus::PendingPayment),
            'paid' => $countFor(OrderStatus::Paid),
            'processing' => $countFor(OrderStatus::Processing),
            'ready_shipped' => $countFor(OrderStatus::ReadyForPickup) + $countFor(OrderStatus::Shipped),
            'finished' => $countFor(OrderStatus::Finished),
            'cancelled' => $countFor(OrderStatus::Cancelled) + $countFor(OrderStatus::Expired),
        ];

        $stages = [
            ['key' => 'cart', 'label' => __('seduh.cart.stage_cart'), 'count' => $counts['cart']],
            ['key' => 'all', 'label' => __('seduh.cart.stage_all'), 'count' => $counts['all']],
            ['key' => 'pending_payment', 'label' => __('seduh.cart.stage_pending_payment'), 'count' => $counts['pending_payment']],
            ['key' => 'paid', 'label' => __('seduh.cart.stage_paid'), 'count' => $counts['paid']],
            ['key' => 'processing', 'label' => __('seduh.cart.stage_preparing'), 'count' => $counts['processing']],
            ['key' => 'ready_shipped', 'label' => __('seduh.cart.stage_ready_shipped'), 'count' => $counts['ready_shipped']],
            ['key' => 'finished', 'label' => __('seduh.cart.stage_finished'), 'count' => $counts['finished']],
            ['key' => 'cancelled', 'label' => __('seduh.cart.stage_cancelled'), 'count' => $counts['cancelled']],
        ];

        return view('livewire.customer.bag-and-orders-hub', [
            'stages' => $stages,
        ]);
    }
}

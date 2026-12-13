<?php

namespace App\Services;

use App\Enums\ContactStatus;
use App\Enums\OrderStatus;
use App\Models\ContactMessage;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Review;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class BackofficeBadgeService
{
    /**
     * Compute permission-scoped unread / ongoing counts for the Back-Office sidebar.
     *
     * @return array{inventory: int, orders: int, shipments: int, inbox: int, reviews: int}
     */
    public function countsFor(?User $user): array
    {
        $counts = [
            'inventory' => 0,
            'orders' => 0,
            'shipments' => 0,
            'inbox' => 0,
            'reviews' => 0,
        ];

        if (! $user) {
            return $counts;
        }

        if ($user->can('manage-inventory') && Schema::hasTable('inventories') && Schema::hasTable('product_variants')) {
            $counts['inventory'] = Inventory::query()
                ->whereHas('productVariant', fn ($q) => $q->independentStock()->where('is_active', true))
                ->whereRaw('(quantity_on_hand - quantity_reserved) <= low_stock_threshold')
                ->count();
        }

        if ($user->can('manage-orders') && Schema::hasTable('orders')) {
            $counts['orders'] = Order::query()
                ->where(function ($query) {
                    $query->whereIn('status', [
                        OrderStatus::Paid,
                        OrderStatus::Processing,
                        OrderStatus::ReadyForPickup,
                        OrderStatus::Shipped,
                    ])->orWhere(function ($pending) {
                        $pending->where('status', OrderStatus::PendingPayment)
                            ->where(function ($expiry) {
                                $expiry->whereNull('expires_at')
                                    ->orWhere('expires_at', '>', now());
                            });
                    });
                })
                ->count();
        }

        if ($user->can('manage-shipments') && Schema::hasTable('shipments') && Schema::hasTable('orders')) {
            $counts['shipments'] = Shipment::query()
                ->whereHas('order', fn ($q) => $q->whereIn('status', [
                    OrderStatus::Paid,
                    OrderStatus::Processing,
                    OrderStatus::Shipped,
                ]))
                ->count();
        }

        if ($user->can('manage-contact-inbox') && Schema::hasTable('contact_messages')) {
            $counts['inbox'] = ContactMessage::query()
                ->where('status', ContactStatus::New)
                ->count();
        }

        if ($user->can('moderate-reviews') && Schema::hasTable('reviews')) {
            $counts['reviews'] = Review::query()
                ->where('is_published', false)
                ->count();
        }

        return $counts;
    }
}

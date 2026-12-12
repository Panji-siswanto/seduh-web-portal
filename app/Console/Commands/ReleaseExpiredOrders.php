<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReleaseExpiredOrders extends Command
{
    protected $signature = 'orders:release-expired';

    protected $description = 'Expire unpaid orders past their 30-minute reservation window and release held stock.';

    public function handle(): int
    {
        $expiredIds = Order::query()
            ->where('status', OrderStatus::PendingPayment)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->pluck('id');

        $releasedCount = 0;

        foreach ($expiredIds as $orderId) {
            DB::transaction(function () use ($orderId, &$releasedCount) {
                $order = Order::with('items.productVariant')
                    ->whereKey($orderId)
                    ->lockForUpdate()
                    ->first();

                if (
                    ! $order
                    || $order->status !== OrderStatus::PendingPayment
                    || ! $order->expires_at
                    || ! $order->expires_at->isPast()
                ) {
                    return;
                }

                foreach ($order->items as $item) {
                    $stockVariantId = $item->productVariant?->effectiveStockVariantId() ?? $item->product_variant_id;
                    $baseQty = $item->quantity * ($item->productVariant?->effectiveMultiplier() ?? 1);

                    $inventory = Inventory::where('product_variant_id', $stockVariantId)
                        ->lockForUpdate()
                        ->first();

                    if ($inventory && $inventory->quantity_reserved > 0) {
                        $inventory->quantity_reserved -= min($inventory->quantity_reserved, $baseQty);
                        $inventory->save();
                    }
                }

                $order->status = OrderStatus::Expired;
                $order->save();

                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'from_status' => OrderStatus::PendingPayment,
                    'to_status' => OrderStatus::Expired,
                    'changed_by' => null,
                    'note' => 'Automatically expired after 30-minute payment hold.',
                ]);

                $releasedCount++;
            });
        }

        $this->info("Released {$releasedCount} expired order(s).");

        return self::SUCCESS;
    }
}

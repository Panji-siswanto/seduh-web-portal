<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use Illuminate\Support\Facades\DB;

class ExpiredOrderReleaser
{
    private const REQUEST_RELEASED_ATTRIBUTE = 'seduh.expired_orders_released';

    public function __construct(
        private readonly OrderStockReconciler $reconciler,
        private readonly MidtransGateway $gateway,
    ) {}

    /**
     * Atomically expire timed-out pending_payment orders and release held stock.
     */
    public function release(?int $userId = null, bool $force = false): int
    {
        $scopeKey = $userId === null ? 'all' : "user:{$userId}";

        if (! $force && app()->bound('request')) {
            /** @var array<string, bool> $done */
            $done = (array) request()->attributes->get(self::REQUEST_RELEASED_ATTRIBUTE, []);

            if (isset($done['all']) || isset($done[$scopeKey])) {
                return 0;
            }

            $done[$scopeKey] = true;
            request()->attributes->set(self::REQUEST_RELEASED_ATTRIBUTE, $done);
        }

        $expiredIds = Order::query()
            ->where('status', OrderStatus::PendingPayment)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->when($userId !== null, fn ($q) => $q->where('user_id', $userId))
            ->pluck('id');

        if ($expiredIds->isEmpty()) {
            return 0;
        }

        $releasedCount = 0;

        foreach ($expiredIds as $orderId) {
            $midtransIdsToCancel = [];

            DB::transaction(function () use ($orderId, &$releasedCount, &$midtransIdsToCancel) {
                $order = Order::with(['items.productVariant', 'payments'])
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

                $this->reconciler->releaseReserved($order);

                foreach ($order->payments as $payment) {
                    if ($payment->transaction_status === PaymentStatus::Pending) {
                        $payment->transaction_status = PaymentStatus::Expire;
                        $payment->save();
                        $midtransIdsToCancel[] = $payment->midtrans_order_id;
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

            foreach ($midtransIdsToCancel as $midtransOrderId) {
                $this->gateway->cancelTransactionSilently($midtransOrderId);
            }
        }

        return $releasedCount;
    }
}

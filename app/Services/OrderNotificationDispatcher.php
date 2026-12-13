<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Throwable;

class OrderNotificationDispatcher
{
    /**
     * Dispatch a customer order notification safely without failing checkout, webhooks, or queue updates if SMTP is unavailable.
     */
    public static function sendSafely(Order $order, Notification $notification): void
    {
        $order->loadMissing(['user', 'items', 'pickupPoint', 'shipment', 'latestPayment']);

        if (! $order->user) {
            return;
        }

        try {
            $order->user->notify($notification);
        } catch (Throwable $e) {
            Log::warning('Order notification delivery failed safely.', [
                'order_number' => $order->order_number,
                'notification' => $notification::class,
                'error' => $e->getMessage(),
            ]);
        }
    }
}

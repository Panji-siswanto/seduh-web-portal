<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderPlacedNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly Order $order) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->order->loadMissing(['items', 'pickupPoint', 'shipment']);

        return (new MailMessage)
            ->subject("Seduh Order {$order->order_number} Placed — Complete Payment")
            ->markdown('mail.orders.placed', [
                'order' => $order,
                'ordersUrl' => route('orders.index', ['order' => $order->order_number]),
                'trackUrl' => route('track.show', ['orderNumber' => $order->order_number]),
            ]);
    }
}

<?php

namespace App\Notifications;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderFulfillmentUpdatedNotification extends Notification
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
        $isPickupReady = $order->status === OrderStatus::ReadyForPickup;

        $subject = $isPickupReady
            ? "Seduh Order {$order->order_number} Is Ready for Pickup"
            : "Seduh Order {$order->order_number} Has Been Shipped";

        return (new MailMessage)
            ->subject($subject)
            ->markdown('mail.orders.fulfillment-updated', [
                'order' => $order,
                'isPickupReady' => $isPickupReady,
                'invoiceUrl' => route('orders.invoice', $order->order_number),
                'trackUrl' => route('track.show', ['orderNumber' => $order->order_number]),
            ]);
    }
}

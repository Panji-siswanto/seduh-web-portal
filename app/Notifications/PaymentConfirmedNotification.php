<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentConfirmedNotification extends Notification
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
        $order = $this->order->loadMissing(['items', 'pickupPoint', 'shipment', 'latestPayment']);

        return (new MailMessage)
            ->subject("Payment Confirmed for Seduh Order {$order->order_number}")
            ->markdown('mail.orders.payment-confirmed', [
                'order' => $order,
                'invoiceUrl' => route('orders.invoice', $order->order_number),
                'trackUrl' => route('track.show', ['orderNumber' => $order->order_number]),
            ]);
    }
}

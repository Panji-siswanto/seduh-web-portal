<x-mail::message>
# Payment Confirmed — {{ $order->order_number }}

Hi {{ $order->user?->name ?? 'there' }},

Great news! We have confirmed your payment of **Rp {{ number_format($order->grand_total, 0, ',', '.') }}** for order **{{ $order->order_number }}**.

**Payment Method:** {{ $order->latestPayment?->paymentTypeLabel() ?? 'Confirmed' }}
**Fulfillment:** {{ $order->fulfillment_method->label() }}
@if ($order->pickupPoint)
**Campus Booth:** {{ $order->pickupPoint->name }}
@if ($order->pickup_scheduled_at)
**Scheduled Pickup:** {{ $order->pickup_scheduled_at->format('d M Y, H:i') }}
@endif
@endif

<x-mail::button :url="$invoiceUrl">
Download Invoice (PDF)
</x-mail::button>

Track live preparation and fulfillment status anytime at [Track Order]({{ $trackUrl }}).

Thanks,<br>
{{ config('app.name', 'Seduh') }}
</x-mail::message>

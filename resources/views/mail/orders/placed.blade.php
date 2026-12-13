<x-mail::message>
# Order Placed — {{ $order->order_number }}

Hi {{ $order->user?->name ?? 'there' }},

Thank you for ordering from **Seduh**. Your stock is reserved for **30 minutes** while awaiting payment confirmation.

**Fulfillment:** {{ $order->fulfillment_method->label() }}
@if ($order->pickupPoint)
**Campus Booth:** {{ $order->pickupPoint->name }}
@if ($order->pickup_scheduled_at)
**Scheduled Pickup:** {{ $order->pickup_scheduled_at->format('d M Y, H:i') }}
@endif
@elseif ($order->shipment)
**Courier:** {{ $order->shipment->courier }} {{ $order->shipment->service ? '('.$order->shipment->service.')' : '' }}
@endif
@if ($order->expires_at)
**Payment Deadline:** {{ $order->expires_at->format('d M Y, H:i') }}
@endif

<x-mail::table>
| Item | Qty | Total |
| :--- | :-: | ---: |
@foreach ($order->items as $item)
| {{ $item->product_name }} ({{ $item->variant_label }}) | {{ $item->quantity }} | Rp {{ number_format($item->line_total, 0, ',', '.') }} |
@endforeach
</x-mail::table>

**Grand Total:** Rp {{ number_format($order->grand_total, 0, ',', '.') }}

<x-mail::button :url="$ordersUrl">
Complete Payment
</x-mail::button>

You can also track live order progress anytime at [Track Order]({{ $trackUrl }}).

Thanks,<br>
{{ config('app.name', 'Seduh') }}
</x-mail::message>

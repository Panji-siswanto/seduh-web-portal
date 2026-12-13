<x-mail::message>
# {{ $isPickupReady ? 'Ready for Pickup' : 'Order Shipped' }} — {{ $order->order_number }}

Hi {{ $order->user?->name ?? 'there' }},

@if ($isPickupReady)
Your Seduh order **{{ $order->order_number }}** is packed and ready for collection!

**Campus Pick-Up Booth:** {{ $order->pickupPoint?->name ?? 'BINUS Anggrek Campus Booth' }}
@if ($order->pickupPoint?->location_detail)
**Location:** {{ $order->pickupPoint->location_detail }}
@endif
@if ($order->pickup_scheduled_at)
**Scheduled Pickup:** {{ $order->pickup_scheduled_at->format('d M Y, H:i') }}
@endif

Please present your **Invoice QR Code** or order number at the booth when collecting your order.
@else
Your Seduh order **{{ $order->order_number }}** has been handed over to the courier and is on its way!

**Courier:** {{ $order->shipment?->courier ?? 'Courier' }} {{ $order->shipment?->service ? '('.$order->shipment->service.')' : '' }}
**Tracking Number (Resi):** {{ $order->shipment?->tracking_number ?: 'Pending update' }}
@endif

<x-mail::button :url="$trackUrl">
Track Order Live
</x-mail::button>

You can download your PDF invoice anytime at [Download Invoice]({{ $invoiceUrl }}).

Thanks,<br>
{{ config('app.name', 'Seduh') }}
</x-mail::message>

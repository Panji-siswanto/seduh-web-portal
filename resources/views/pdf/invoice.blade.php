<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('seduh.invoice.page_title') }} — {{ $order->order_number }}</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 11px;
            line-height: 1.45;
            color: #2D1E17;
            margin: 0;
            padding: 24px;
            background: #FFFFFF;
        }
        .header-box {
            background: #2D1E17;
            color: #FAF6F0;
            padding: 18px 22px;
            border-radius: 10px;
            margin-bottom: 18px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .brand-name {
            font-size: 20px;
            font-weight: bold;
            letter-spacing: 2px;
            margin: 0;
        }
        .brand-sub {
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: #C7D9C0;
            margin: 2px 0 0 0;
        }
        .muted-light {
            font-size: 9px;
            color: #E8DFD5;
            margin: 4px 0 0 0;
        }
        .invoice-title {
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin: 0;
            text-align: right;
        }
        .invoice-code {
            font-size: 12px;
            font-weight: bold;
            color: #C7D9C0;
            margin: 3px 0 0 0;
            text-align: right;
        }
        .status-pill {
            display: inline-block;
            margin-top: 6px;
            padding: 3px 9px;
            border-radius: 999px;
            background: #3A5A40;
            color: #FAF6F0;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .card {
            background: #FAF6F0;
            border: 1px solid #DFD3C3;
            border-radius: 8px;
            padding: 12px 14px;
            vertical-align: top;
        }
        .card-label {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #6B5344;
            margin: 0 0 5px 0;
        }
        .card-title {
            font-size: 12px;
            font-weight: bold;
            color: #2D1E17;
            margin: 0 0 2px 0;
        }
        .card-text {
            font-size: 10px;
            color: #4A372D;
            margin: 2px 0;
        }
        .items-table {
            margin-top: 16px;
            border: 1px solid #DFD3C3;
        }
        .items-table th {
            background: #F0E6D8;
            color: #2D1E17;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            padding: 9px 10px;
            border-bottom: 1px solid #DFD3C3;
            text-align: left;
        }
        .items-table td {
            padding: 9px 10px;
            border-bottom: 1px solid #EFE7DC;
            font-size: 10.5px;
        }
        .text-right {
            text-align: right !important;
        }
        .text-center {
            text-align: center !important;
        }
        .totals-box {
            margin-top: 14px;
        }
        .totals-table td {
            padding: 4px 6px;
            font-size: 10.5px;
        }
        .grand-row td {
            padding-top: 8px;
            border-top: 2px solid #2D1E17;
            font-size: 13px;
            font-weight: bold;
            color: #2D1E17;
        }
        .qr-panel {
            background: #FAF6F0;
            border: 1px solid #3A5A40;
            border-radius: 8px;
            padding: 12px;
            text-align: center;
        }
        .qr-caption {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #3A5A40;
            margin: 0 0 6px 0;
        }
        .qr-payload {
            font-size: 8.5px;
            color: #4A372D;
            margin: 6px 0 0 0;
            word-break: break-all;
        }
        .footer-note {
            margin-top: 22px;
            padding-top: 10px;
            border-top: 1px solid #DFD3C3;
            font-size: 9px;
            color: #6B5344;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header-box">
        <table>
            <tr>
                <td style="width: 60%; vertical-align: middle;">
                    <table>
                        <tr>
                            @if ($logoDataUri)
                                <td style="width: 48px; vertical-align: middle;">
                                    <img src="{{ $logoDataUri }}" alt="Seduh" style="width: 40px; height: 40px; border-radius: 20px; border: 1px solid #FAF6F0;">
                                </td>
                            @endif
                            <td style="vertical-align: middle;">
                                <p class="brand-name">{{ strtoupper($storeName) }}</p>
                                @if ($storeTagline !== '')
                                    <p class="brand-sub">{{ $storeTagline }}</p>
                                @endif
                                <p class="muted-light">{{ $storeLocation }} &middot; {{ $storeEmail }}</p>
                            </td>
                        </tr>
                    </table>
                </td>
                <td style="width: 40%; vertical-align: middle; text-align: right;">
                    <p class="invoice-title">{{ __('seduh.invoice.invoice_heading') }}</p>
                    <p class="invoice-code">{{ $order->order_number }}</p>
                    <div>
                        <span class="status-pill">{{ $order->status->label() }}</span>
                    </div>
                    <p class="muted-light">{{ __('seduh.invoice.issued') }}: {{ ($order->placed_at ?? $order->created_at)?->format('d M Y, H:i') }}</p>
                </td>
            </tr>
        </table>
    </div>

    <table>
        <tr>
            <td class="card" style="width: 48%;">
                <p class="card-label">{{ __('seduh.invoice.billed_to') }}</p>
                <p class="card-title">{{ $order->user?->name ?? 'Seduh Customer' }}</p>
                <p class="card-text">{{ $order->user?->email }}</p>
                @if ($order->latestPayment)
                    <p class="card-text" style="margin-top: 6px;">
                        <strong>{{ __('seduh.invoice.method') }}:</strong> {{ $order->latestPayment->paymentTypeLabel() }}
                        ({{ $order->latestPayment->transaction_status->label() }})
                    </p>
                    <p class="card-text">
                        <strong>{{ __('seduh.invoice.ref') }}:</strong> {{ $order->latestPayment->midtrans_order_id }}
                    </p>
                    @if ($order->latestPayment->paid_at)
                        <p class="card-text">
                            <strong>{{ __('seduh.invoice.paid_at') }}:</strong> {{ $order->latestPayment->paid_at->format('d M Y, H:i') }}
                        </p>
                    @endif
                @else
                    <p class="card-text" style="margin-top: 6px;">
                        <strong>{{ __('seduh.invoice.payment_status') }}:</strong> {{ $order->status->label() }}
                    </p>
                @endif
            </td>
            <td style="width: 4%;"></td>
            <td class="card" style="width: 48%;">
                <p class="card-label">{{ __('seduh.invoice.fulfillment_details') }}</p>
                <p class="card-title">{{ $order->fulfillment_method->label() }}</p>
                @if ($order->pickupPoint)
                    <p class="card-text">{{ $order->pickupPoint->name }}</p>
                    @if ($order->pickupPoint->location_detail)
                        <p class="card-text">{{ $order->pickupPoint->location_detail }}</p>
                    @endif
                    @if ($order->pickup_scheduled_at)
                        <p class="card-text" style="color: #3A5A40; font-weight: bold;">
                            {{ __('seduh.invoice.scheduled_pickup') }}: {{ $order->pickup_scheduled_at->format('d M Y, H:i') }}
                        </p>
                    @endif
                @elseif ($order->shipment)
                    <p class="card-text">{{ $order->shipment->recipient_name }} ({{ $order->shipment->recipient_phone }})</p>
                    <p class="card-text">{{ $order->shipment->full_address }}</p>
                    <p class="card-text">
                        <strong>{{ __('seduh.invoice.courier') }}:</strong> {{ $order->shipment->courier }}
                        {{ $order->shipment->service ? '('.$order->shipment->service.')' : '' }}
                        &middot; <strong>{{ __('seduh.invoice.resi') }}:</strong> {{ $order->shipment->tracking_number ?: __('seduh.orders.pending_dispatch') }}
                    </p>
                @endif
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 48%;">{{ __('seduh.invoice.item_variant') }}</th>
                <th class="text-center" style="width: 12%;">{{ __('seduh.invoice.qty') }}</th>
                <th class="text-right" style="width: 20%;">{{ __('seduh.invoice.unit_price') }}</th>
                <th class="text-right" style="width: 20%;">{{ __('seduh.invoice.line_total') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>
                        <strong>{{ $item->product_name }}</strong><br>
                        <span style="color: #6B5344; font-size: 9.5px;">{{ $item->variant_label }}</span>
                    </td>
                    <td class="text-center">{{ $item->quantity }}</td>
                    <td class="text-right">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                    <td class="text-right"><strong>Rp {{ number_format($item->line_total, 0, ',', '.') }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals-box">
        <tr>
            <td style="width: 38%; vertical-align: top;">
                <div class="qr-panel">
                    <p class="qr-caption">
                        {{ $order->pickupPoint ? __('seduh.invoice.pickup_qr_caption') : __('seduh.invoice.tracking_qr_caption') }}
                    </p>
                    <img src="{{ $qrDataUri }}" alt="Order QR Code" style="width: 115px; height: 115px;">
                    <p class="qr-payload">{{ $qrPayload }}</p>
                </div>
            </td>
            <td style="width: 6%;"></td>
            <td style="width: 56%; vertical-align: top;">
                <table class="totals-table">
                    <tr>
                        <td style="color: #6B5344;">{{ __('seduh.invoice.subtotal') }}</td>
                        <td class="text-right">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @if ($order->discount_total > 0)
                        <tr>
                            <td style="color: #3A5A40;">
                                {{ __('seduh.invoice.promo_voucher') }}
                                @if ($order->orderVouchers->isNotEmpty())
                                    ({{ $order->orderVouchers->pluck('voucher_code')->implode(', ') }})
                                @endif
                            </td>
                            <td class="text-right" style="color: #3A5A40;">-Rp {{ number_format($order->discount_total, 0, ',', '.') }}</td>
                        </tr>
                    @endif
                    @if ($order->shipment)
                        <tr>
                            <td style="color: #6B5344;">{{ __('seduh.invoice.courier_shipping') }}</td>
                            <td class="text-right">Rp {{ number_format($order->shipment->shipping_cost, 0, ',', '.') }}</td>
                        </tr>
                    @endif
                    <tr class="grand-row">
                        <td>{{ __('seduh.invoice.grand_total') }}</td>
                        <td class="text-right">Rp {{ number_format($order->grand_total, 0, ',', '.') }}</td>
                    </tr>
                </table>

                @if ($order->customer_note)
                    <div class="card" style="margin-top: 12px;">
                        <p class="card-label">{{ __('seduh.invoice.customer_note') }}</p>
                        <p class="card-text">{{ $order->customer_note }}</p>
                    </div>
                @endif
            </td>
        </tr>
    </table>

    <div class="footer-note">
        {{ __('seduh.invoice.footer_thanks', ['store' => $storeName]) }}
        {{ $order->pickupPoint ? __('seduh.invoice.footer_pickup') : __('seduh.invoice.footer_delivery', ['url' => url('/track/'.$order->order_number)]) }}
    </div>
</body>
</html>

<?php

namespace App\Services;

use App\Enums\FulfillmentMethod;
use App\Models\Order;
use Illuminate\Support\Facades\Route;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class OrderQrCodeService
{
    /**
     * Build canonical QR code payload string for an order.
     */
    public function payload(Order $order): string
    {
        if ($order->fulfillment_method === FulfillmentMethod::Pickup) {
            return "SEDUH-PICKUP:{$order->order_number}";
        }

        if (Route::has('track.show')) {
            return route('track.show', ['orderNumber' => $order->order_number]);
        }

        return url('/track/'.$order->order_number);
    }

    /**
     * Generate crisp SVG QR markup without requiring Imagick (PHP 8.5 safe).
     */
    public function svg(Order $order, int $size = 140): string
    {
        return $this->svgFromString($this->payload($order), $size);
    }

    /**
     * Generate crisp SVG QR markup from an arbitrary payload string.
     */
    public function svgFromString(string $payload, int $size = 140): string
    {
        // simple-qrcode v4 / bacon-qr-code v2 trigger PHP 8.4+ implicit-nullable deprecations;
        // suppress only E_DEPRECATED/E_USER_DEPRECATED during SVG generation so Laravel doesn't throw.
        $previousHandler = set_error_handler(
            static fn (int $severity): bool => in_array($severity, [E_DEPRECATED, E_USER_DEPRECATED], true)
        );

        try {
            return (string) QrCode::format('svg')
                ->size($size)
                ->margin(1)
                ->errorCorrection('M')
                ->generate($payload);
        } finally {
            if ($previousHandler !== null) {
                set_error_handler($previousHandler);
            } else {
                restore_error_handler();
            }
        }
    }

    /**
     * Return a DomPDF- and browser-safe data URI for the order QR code.
     */
    public function dataUri(Order $order, int $size = 140): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($this->svg($order, $size));
    }

    /**
     * Normalize raw manual input, pickup QR payloads, or public tracking URLs into an order number.
     */
    public function extractOrderNumber(string $rawInput): ?string
    {
        $normalized = strtoupper(trim($rawInput));

        if ($normalized === '') {
            return null;
        }

        if (preg_match('/SDH-[A-Z0-9-]+/', $normalized, $matches)) {
            return $matches[0];
        }

        if (str_starts_with($normalized, 'SEDUH-PICKUP:')) {
            $stripped = trim(substr($normalized, strlen('SEDUH-PICKUP:')));

            return $stripped !== '' ? $stripped : null;
        }

        return $normalized;
    }
}

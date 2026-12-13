<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\SiteSetting;
use App\Services\OrderQrCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;

class InvoiceController extends Controller
{
    public function __invoke(Request $request, Order $order, OrderQrCodeService $qrCodes): Response
    {
        $user = $request->user();

        abort_unless(
            $user !== null && ((int) $order->user_id === (int) $user->id || $user->can('manage-orders')),
            403
        );

        $order->load(['user', 'items', 'pickupPoint', 'shipment', 'orderVouchers', 'latestPayment']);

        $hasSettings = Schema::hasTable('site_settings');
        $storeName = $hasSettings ? (string) SiteSetting::getValue('store.name', 'SEDUH') : 'SEDUH';
        $storeTagline = $hasSettings ? (string) SiteSetting::getLocalizedValue('store.tagline', 'Dissolvable Seaweed Coffee Milk') : 'Dissolvable Seaweed Coffee Milk';
        $storeLocation = $hasSettings ? (string) SiteSetting::getLocalizedValue('store.location', 'BINUS Kampus Anggrek, Jakarta Barat') : 'BINUS Kampus Anggrek, Jakarta Barat';
        $storeEmail = $hasSettings ? (string) SiteSetting::getValue('store.contact_email', 'hello@seduh.test') : 'hello@seduh.test';

        $logoPath = public_path('seduh-assets/seduh-logo.jpg');
        $logoDataUri = is_file($logoPath)
            ? 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents($logoPath))
            : null;

        $qrDataUri = $qrCodes->dataUri($order, 140);
        $qrPayload = $qrCodes->payload($order);

        $pdf = Pdf::loadView('pdf.invoice', [
            'order' => $order,
            'storeName' => $storeName,
            'storeTagline' => $storeTagline,
            'storeLocation' => $storeLocation,
            'storeEmail' => $storeEmail,
            'logoDataUri' => $logoDataUri,
            'qrDataUri' => $qrDataUri,
            'qrPayload' => $qrPayload,
        ])->setPaper('a4', 'portrait');

        $filename = "Seduh-Invoice-{$order->order_number}.pdf";

        return $request->boolean('inline')
            ? $pdf->stream($filename)
            : $pdf->download($filename);
    }
}

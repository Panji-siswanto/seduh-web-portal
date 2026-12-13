<?php

namespace App\Http\Controllers;

use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransWebhookController extends Controller
{
    public function handle(Request $request, MidtransService $midtrans): JsonResponse
    {
        $payload = $request->all();

        $result = $midtrans->handleNotification($payload, requireSignature: true);

        return response()->json([
            'message' => $result['message'],
            'order_status' => $result['order_status'] ?? null,
        ], $result['http_status']);
    }
}

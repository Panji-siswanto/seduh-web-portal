<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\PaymentNotification;
use App\Notifications\PaymentConfirmedNotification;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class MidtransService
{
    public function __construct(
        private readonly MidtransGateway $gateway,
        private readonly OrderStockReconciler $reconciler,
    ) {}

    public function isConfigured(): bool
    {
        return $this->gateway->isConfigured();
    }

    public function canUseDevSimulator(): bool
    {
        return app()->environment('local') && ! (bool) config('midtrans.is_production', false);
    }

    public function snapJsUrl(): string
    {
        return (bool) config('midtrans.is_production', false)
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    /**
     * @return list<string>
     */
    public function enabledPayments(): array
    {
        $configured = config('midtrans.enabled_payments', []);
        $items = is_string($configured) ? explode(',', $configured) : (array) $configured;

        return array_values(array_unique(array_filter(
            array_map(static fn (mixed $item): string => strtolower(trim((string) $item)), $items),
            static fn (string $item): bool => $item !== ''
        )));
    }

    private function resolveSignatureKey(?string $override = null): string
    {
        if ($override !== null) {
            return $override;
        }

        $signatureKey = (string) config('midtrans.signature_secret_key', '');

        return $signatureKey !== ''
            ? $signatureKey
            : (string) config('midtrans.server_key', '');
    }

    public function computeSignature(
        string $midtransOrderId,
        string $statusCode,
        string $grossAmount,
        ?string $serverKey = null,
    ): string {
        $key = $this->resolveSignatureKey($serverKey);

        return hash('sha512', $midtransOrderId.$statusCode.$grossAmount.$key);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function isSignatureValid(array $payload, ?string $serverKey = null): bool
    {
        $key = $this->resolveSignatureKey($serverKey);

        if ($key === '') {
            return false;
        }

        $provided = strtolower((string) ($payload['signature_key'] ?? ''));
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');

        if ($provided === '' || $orderId === '' || $statusCode === '' || $grossAmount === '') {
            return false;
        }

        $expected = $this->computeSignature($orderId, $statusCode, $grossAmount, $key);

        return hash_equals($expected, $provided);
    }

    public function createOrReusePayment(Order $order, bool $forceNewAttempt = false): Payment
    {
        if ($order->status !== OrderStatus::PendingPayment) {
            throw new DomainException('Only orders awaiting payment can start a Midtrans payment.');
        }

        if ($order->isExpired()) {
            throw new DomainException('This order reservation has expired and can no longer be paid.');
        }

        if ($order->grand_total <= 0) {
            throw new DomainException('Order total must be greater than Rp 0 to pay via Midtrans.');
        }

        $order->loadMissing(['user.info', 'items', 'shipment', 'latestPayment']);

        if (! $forceNewAttempt && $order->latestPayment && $order->latestPayment->isUsableSnapToken()) {
            return $order->latestPayment;
        }

        $previousOngoing = ($forceNewAttempt && $order->latestPayment && $order->latestPayment->isOngoing())
            ? $order->latestPayment
            : null;

        $attemptNumber = $order->payments()->count() + 1;
        $midtransOrderId = Str::limit("{$order->order_number}-A{$attemptNumber}", 50, '');

        $remainingMinutes = $order->expires_at
            ? max(1, (int) ceil(now()->diffInSeconds($order->expires_at, false) / 60))
            : 30;

        $params = $this->buildSnapPayload($order, $midtransOrderId, $remainingMinutes);
        $snap = $this->gateway->createSnapTransaction($params);

        if ($snap['token'] === '') {
            throw new RuntimeException('Midtrans did not return a valid Snap token.');
        }

        if ($previousOngoing !== null) {
            $this->gateway->cancelTransactionSilently($previousOngoing->midtrans_order_id);
            $previousOngoing->transaction_status = PaymentStatus::Cancel;
            $previousOngoing->save();
        }

        return Payment::create([
            'order_id' => $order->id,
            'midtrans_order_id' => $midtransOrderId,
            'snap_token' => $snap['token'],
            'snap_redirect_url' => $snap['redirect_url'],
            'gross_amount' => $order->grand_total,
            'transaction_status' => PaymentStatus::Pending,
            'expires_at' => $order->expires_at ?? now()->addMinutes($remainingMinutes),
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{http_status: int, message: string, order_status?: string}
     */
    public function handleNotification(
        array $payload,
        bool $requireSignature = true,
        ?string $overrideServerKey = null,
    ): array {
        $midtransOrderId = trim((string) ($payload['order_id'] ?? ''));
        $statusCode = isset($payload['status_code']) ? (string) $payload['status_code'] : null;
        $rawStatus = strtolower(trim((string) ($payload['transaction_status'] ?? '')));
        $fraudStatus = isset($payload['fraud_status']) && $payload['fraud_status'] !== ''
            ? strtolower(trim((string) $payload['fraud_status']))
            : null;
        $transactionId = isset($payload['transaction_id']) && $payload['transaction_id'] !== ''
            ? trim((string) $payload['transaction_id'])
            : null;
        $paymentType = isset($payload['payment_type']) && $payload['payment_type'] !== ''
            ? strtolower(trim((string) $payload['payment_type']))
            : null;

        $signatureValid = $requireSignature
            ? $this->isSignatureValid($payload, $overrideServerKey)
            : true;

        $existingPayment = $midtransOrderId !== ''
            ? Payment::where('midtrans_order_id', $midtransOrderId)->first()
            : null;

        PaymentNotification::create([
            'payment_id' => $existingPayment?->id,
            'midtrans_order_id' => $midtransOrderId !== '' ? $midtransOrderId : 'UNKNOWN',
            'status_code' => $statusCode,
            'transaction_status' => $rawStatus !== '' ? $rawStatus : null,
            'signature_valid' => $signatureValid,
            'payload' => $payload,
            'received_at' => now(),
        ]);

        if ($requireSignature && ! $signatureValid) {
            return ['http_status' => 403, 'message' => 'Invalid Midtrans signature.'];
        }

        if (! $existingPayment) {
            return ['http_status' => 404, 'message' => 'Payment record not found.'];
        }

        if (isset($payload['gross_amount'])) {
            $reportedAmount = (int) round((float) $payload['gross_amount']);
            if ($reportedAmount !== (int) $existingPayment->gross_amount) {
                return ['http_status' => 422, 'message' => 'Gross amount mismatch.'];
            }
        }

        $paymentStatus = PaymentStatus::tryFrom($rawStatus) ?? PaymentStatus::Pending;

        $resultStatus = null;
        $transitionedOrderId = null;

        DB::transaction(function () use (
            $existingPayment,
            $paymentStatus,
            $fraudStatus,
            $transactionId,
            $paymentType,
            &$resultStatus,
            &$transitionedOrderId
        ) {
            /** @var Payment $payment */
            $payment = Payment::whereKey($existingPayment->id)->lockForUpdate()->firstOrFail();
            /** @var Order $order */
            $order = Order::with(['items.productVariant', 'latestPayment'])
                ->whereKey($payment->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($transactionId !== null && $payment->transaction_id === null) {
                $payment->transaction_id = $transactionId;
            }
            if ($paymentType !== null) {
                $payment->payment_type = $paymentType;
            }
            $payment->transaction_status = $paymentStatus;
            $payment->fraud_status = $fraudStatus;

            if ($paymentStatus->isPaid($fraudStatus) && $payment->paid_at === null) {
                $payment->paid_at = now();
            }

            $payment->save();

            $isLatestAttempt = $order->latestPayment === null || $order->latestPayment->id === $payment->id;

            if ($paymentStatus->isPaid($fraudStatus)) {
                if ($order->status === OrderStatus::PendingPayment) {
                    $this->reconciler->commitReservedToSold(
                        $order,
                        null,
                        "Midtrans {$payment->paymentTypeLabel()} ({$payment->midtrans_order_id})"
                    );

                    $order->status = OrderStatus::Paid;
                    $order->save();
                    $transitionedOrderId = $order->id;

                    OrderStatusHistory::create([
                        'order_id' => $order->id,
                        'from_status' => OrderStatus::PendingPayment,
                        'to_status' => OrderStatus::Paid,
                        'changed_by' => null,
                        'note' => "Payment confirmed via Midtrans ({$payment->paymentTypeLabel()} · {$payment->midtrans_order_id}).",
                    ]);
                } elseif (in_array($order->status, [OrderStatus::Expired, OrderStatus::Cancelled], true)) {
                    OrderStatusHistory::create([
                        'order_id' => $order->id,
                        'from_status' => $order->status,
                        'to_status' => $order->status,
                        'changed_by' => null,
                        'note' => "Late Midtrans settlement received ({$payment->midtrans_order_id}) after order was {$order->status->label()} — manual staff review required.",
                    ]);
                }
            } elseif ($paymentStatus === PaymentStatus::Expire && $isLatestAttempt && $order->status === OrderStatus::PendingPayment) {
                $this->reconciler->releaseReserved($order);

                $order->status = OrderStatus::Expired;
                $order->save();

                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'from_status' => OrderStatus::PendingPayment,
                    'to_status' => OrderStatus::Expired,
                    'changed_by' => null,
                    'note' => "Midtrans payment expired ({$payment->midtrans_order_id}) and reserved stock was released.",
                ]);
            }

            $resultStatus = $order->status->value;
        });

        if ($transitionedOrderId !== null) {
            $paidOrder = Order::find($transitionedOrderId);
            if ($paidOrder) {
                OrderNotificationDispatcher::sendSafely($paidOrder, new PaymentConfirmedNotification($paidOrder));
            }
        }

        return [
            'http_status' => 200,
            'message' => 'Notification processed.',
            'order_status' => $resultStatus ?? OrderStatus::PendingPayment->value,
        ];
    }

    /**
     * Poll Midtrans Status API server-to-server (useful on localhost without ngrok or manual verification).
     *
     * @return array{http_status: int, message: string, order_status?: string}
     */
    public function syncLatestPaymentStatus(Order $order): array
    {
        $payment = $order->latestPayment()->first();

        if (! $payment) {
            throw new DomainException('No Midtrans payment attempt exists for this order yet.');
        }

        $statusPayload = $this->gateway->getTransactionStatus($payment->midtrans_order_id);

        return $this->handleNotification($statusPayload, requireSignature: false);
    }

    /**
     * Local-only sandbox simulator that runs a real SHA-512-signed payload through the webhook pipeline.
     * Strictly disabled outside local environment or when MIDTRANS_IS_PRODUCTION=true.
     *
     * @return array{http_status: int, message: string, order_status?: string}
     */
    public function simulateLocalWebhook(
        Order $order,
        string $outcome = 'settlement',
        string $paymentType = 'qris',
    ): array {
        if (! $this->canUseDevSimulator()) {
            throw new RuntimeException('Sandbox payment simulator is only available in local non-production environments.');
        }

        if ($order->status !== OrderStatus::PendingPayment) {
            throw new DomainException('Only pending-payment orders can be simulated.');
        }

        $payment = $order->latestPayment()->first();

        if (! $payment) {
            $attemptNumber = $order->payments()->count() + 1;
            $payment = Payment::create([
                'order_id' => $order->id,
                'midtrans_order_id' => Str::limit("{$order->order_number}-A{$attemptNumber}", 50, ''),
                'snap_token' => 'local-sim-token-'.Str::lower(Str::random(16)),
                'snap_redirect_url' => null,
                'gross_amount' => $order->grand_total,
                'transaction_status' => PaymentStatus::Pending,
                'expires_at' => $order->expires_at ?? now()->addMinutes(30),
            ]);
        }

        $effectiveKey = $this->resolveSignatureKey() ?: 'local-dev-sandbox-server-key';
        $statusCode = $outcome === 'settlement' ? '200' : '202';
        $grossAmount = number_format((float) $payment->gross_amount, 2, '.', '');

        $payload = [
            'transaction_time' => now()->format('Y-m-d H:i:s'),
            'transaction_status' => $outcome,
            'transaction_id' => 'sim-'.Str::uuid()->toString(),
            'status_message' => 'Simulated local Midtrans sandbox notification',
            'status_code' => $statusCode,
            'payment_type' => $paymentType,
            'order_id' => $payment->midtrans_order_id,
            'gross_amount' => $grossAmount,
            'fraud_status' => 'accept',
            'currency' => 'IDR',
            'signature_key' => $this->computeSignature(
                $payment->midtrans_order_id,
                $statusCode,
                $grossAmount,
                $effectiveKey
            ),
        ];

        return $this->handleNotification($payload, requireSignature: true, overrideServerKey: $effectiveKey);
    }

    /**
     * @return array<string, mixed>
     */
    public function buildSnapPayload(Order $order, string $midtransOrderId, int $remainingMinutes): array
    {
        $itemDetails = [];
        $runningSum = 0;

        foreach ($order->items as $item) {
            $unitPrice = (int) $item->unit_price;
            $qty = (int) $item->quantity;
            $runningSum += $unitPrice * $qty;

            $itemDetails[] = [
                'id' => Str::limit((string) $item->sku, 50, ''),
                'price' => $unitPrice,
                'quantity' => $qty,
                'name' => Str::limit("{$item->product_name} ({$item->variant_label})", 50, ''),
            ];
        }

        if ($order->discount_total > 0) {
            $discount = (int) $order->discount_total;
            $runningSum -= $discount;

            $itemDetails[] = [
                'id' => 'VOUCHER-DISCOUNT',
                'price' => -$discount,
                'quantity' => 1,
                'name' => 'Promo Voucher Discount',
            ];
        }

        if ($order->shipment && $order->shipment->shipping_cost > 0) {
            $shipping = (int) $order->shipment->shipping_cost;
            $runningSum += $shipping;

            $itemDetails[] = [
                'id' => 'SHIPPING-FEE',
                'price' => $shipping,
                'quantity' => 1,
                'name' => Str::limit("Shipping ({$order->shipment->courier})", 50, ''),
            ];
        }

        $payload = [
            'transaction_details' => [
                'order_id' => $midtransOrderId,
                'gross_amount' => (int) $order->grand_total,
            ],
            'customer_details' => [
                'first_name' => Str::limit((string) ($order->user?->name ?? 'Seduh Customer'), 50, ''),
                'email' => (string) ($order->user?->email ?? ''),
                'phone' => (string) ($order->shipment?->recipient_phone ?? $order->user?->contactPhone() ?? ''),
            ],
            'expiry' => [
                'start_time' => now()->format('Y-m-d H:i:s O'),
                'unit' => 'minutes',
                'duration' => max(1, $remainingMinutes),
            ],
            'callbacks' => [
                'finish' => route('orders.index', ['order' => $order->order_number]),
            ],
        ];

        // Midtrans rejects Snap requests if sum(item_details) != gross_amount.
        if ($runningSum === (int) $order->grand_total && count($itemDetails) > 0) {
            $payload['item_details'] = $itemDetails;
        }

        $enabledPayments = $this->enabledPayments();
        if ($enabledPayments !== []) {
            $payload['enabled_payments'] = $enabledPayments;
        }

        return $payload;
    }
}

<?php

namespace App\Services;

use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;
use RuntimeException;
use Throwable;

class MidtransGateway
{
    public function isConfigured(): bool
    {
        return filled(config('midtrans.server_key'))
            && filled(config('midtrans.client_key'));
    }

    public function configure(): void
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Midtrans credentials are not configured. Set MIDTRANS_SERVER_KEY and MIDTRANS_CLIENT_KEY in .env.');
        }

        Config::$serverKey = (string) config('midtrans.server_key');
        Config::$clientKey = (string) config('midtrans.client_key');
        Config::$isProduction = (bool) config('midtrans.is_production', false);
        Config::$isSanitized = (bool) config('midtrans.is_sanitized', true);
        Config::$is3ds = (bool) config('midtrans.is_3ds', true);
        Config::$curlOptions = [];
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{token: string, redirect_url: string|null}
     */
    public function createSnapTransaction(array $params): array
    {
        $this->configure();

        $response = Snap::createTransaction($params);

        return [
            'token' => (string) ($response->token ?? ''),
            'redirect_url' => isset($response->redirect_url) ? (string) $response->redirect_url : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getTransactionStatus(string $midtransOrderId): array
    {
        $this->configure();

        $response = Transaction::status($midtransOrderId);

        return json_decode(json_encode($response, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    }

    public function cancelTransactionSilently(string $midtransOrderId): void
    {
        if (! $this->isConfigured()) {
            return;
        }

        try {
            $this->configure();
            Transaction::cancel($midtransOrderId);
        } catch (Throwable) {
            // Best-effort cancellation (transaction may not yet exist on Midtrans or already expired).
        }
    }
}

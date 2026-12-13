<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BrevoMailTransportTest extends TestCase
{
    public function test_brevo_transport_sends_https_api_v3_payload_with_sender_and_recipients(): void
    {
        Http::fake([
            'https://api.brevo.com/v3/smtp/email' => Http::response(['messageId' => '<test-123@brevo.com>'], 201),
        ]);

        config([
            'services.brevo.key' => 'xkeysib-test-secret',
            'mail.from.address' => 'siswantopanji06@gmail.com',
            'mail.from.name' => 'Seduh',
        ]);
        Mail::purge('brevo');

        Mail::mailer('brevo')->raw('Verify your Seduh account.', function ($message): void {
            $message->to('muh.p4nj1@gmail.com', 'Panji Customer')
                ->subject('Verify Email Address');
        });

        Http::assertSent(function (Request $request): bool {
            $data = $request->data();

            return $request->url() === 'https://api.brevo.com/v3/smtp/email'
                && $request->hasHeader('api-key', 'xkeysib-test-secret')
                && ($data['sender']['email'] ?? null) === 'siswantopanji06@gmail.com'
                && ($data['sender']['name'] ?? null) === 'Seduh'
                && ($data['to'][0]['email'] ?? null) === 'muh.p4nj1@gmail.com'
                && ($data['to'][0]['name'] ?? null) === 'Panji Customer'
                && ($data['subject'] ?? null) === 'Verify Email Address'
                && ($data['textContent'] ?? null) === 'Verify your Seduh account.';
        });
    }

    public function test_brevo_failover_falls_back_to_log_without_crashing_on_api_error_or_missing_key(): void
    {
        Http::fake([
            'https://api.brevo.com/v3/smtp/email' => Http::response(['message' => 'Unauthorized'], 401),
        ]);

        // Case 1: Empty API key triggers failover cleanly
        config([
            'services.brevo.key' => '',
            'mail.from.address' => 'siswantopanji06@gmail.com',
            'mail.from.name' => 'Seduh',
        ]);
        Mail::purge('brevo');
        Mail::purge('brevo_failover');

        Mail::mailer('brevo_failover')->raw('Fallback missing key body', function ($message): void {
            $message->to('customer@example.com')->subject('Fallback Test 1');
        });

        Http::assertNothingSent();

        // Case 2: Brevo HTTP 401 triggers failover cleanly without throwing
        config(['services.brevo.key' => 'xkeysib-invalid-key']);
        Mail::purge('brevo');
        Mail::purge('brevo_failover');

        Mail::mailer('brevo_failover')->raw('Fallback HTTP error body', function ($message): void {
            $message->to('customer@example.com')->subject('Fallback Test 2');
        });

        Http::assertSentCount(1);
    }
}

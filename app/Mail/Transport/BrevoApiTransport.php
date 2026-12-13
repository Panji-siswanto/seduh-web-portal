<?php

namespace App\Mail\Transport;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

class BrevoApiTransport extends AbstractTransport
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $endpoint = 'https://api.brevo.com/v3/smtp/email',
        private readonly int $timeout = 15,
    ) {
        parent::__construct();
    }

    /**
     * Send an email via Brevo's HTTPS transactional email API (port 443).
     *
     * @throws TransportException
     */
    protected function doSend(SentMessage $message): void
    {
        if (trim($this->apiKey) === '') {
            throw new TransportException('Brevo API key is not configured.');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $fromAddresses = $email->getFrom();
        $senderAddress = $fromAddresses[0] ?? new Address(
            (string) config('mail.from.address', 'hello@example.com'),
            (string) config('mail.from.name', config('app.name', 'Seduh'))
        );

        $payload = [
            'sender' => $this->formatAddress($senderAddress),
            'to' => array_map($this->formatAddress(...), $email->getTo()),
            'subject' => (string) ($email->getSubject() ?? ''),
        ];

        if ($cc = $email->getCc()) {
            $payload['cc'] = array_map($this->formatAddress(...), $cc);
        }

        if ($bcc = $email->getBcc()) {
            $payload['bcc'] = array_map($this->formatAddress(...), $bcc);
        }

        if ($replyTo = $email->getReplyTo()) {
            $payload['replyTo'] = $this->formatAddress($replyTo[0]);
        }

        $htmlBody = $email->getHtmlBody();
        $textBody = $email->getTextBody();

        if (is_string($htmlBody) && $htmlBody !== '') {
            $payload['htmlContent'] = $htmlBody;
        }

        if (is_string($textBody) && $textBody !== '') {
            $payload['textContent'] = $textBody;
        }

        if (! isset($payload['htmlContent']) && ! isset($payload['textContent'])) {
            $payload['textContent'] = ' ';
        }

        $attachments = $email->getAttachments();
        if ($attachments !== []) {
            $payload['attachment'] = array_map(fn ($attachment): array => [
                'name' => $attachment->getFilename() ?: 'attachment.bin',
                'content' => base64_encode($attachment->getBody()),
            ], $attachments);
        }

        try {
            $response = Http::timeout($this->timeout)
                ->acceptJson()
                ->withHeaders([
                    'api-key' => $this->apiKey,
                ])
                ->post($this->endpoint, $payload);
        } catch (ConnectionException $exception) {
            Log::warning('Brevo API connection failed; falling back if configured.', [
                'error' => $exception->getMessage(),
            ]);

            throw new TransportException('Brevo API connection failed: '.$exception->getMessage(), 0, $exception);
        }

        if ($response->failed()) {
            Log::warning('Brevo API rejected email request; falling back if configured.', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new TransportException(sprintf(
                'Brevo API returned HTTP %d: %s',
                $response->status(),
                $response->body()
            ));
        }
    }

    /**
     * Format a Symfony MIME address for Brevo v3 JSON payloads.
     *
     * @return array{email: string, name?: string}
     */
    private function formatAddress(Address $address): array
    {
        $formatted = ['email' => $address->getAddress()];
        $name = trim($address->getName());

        if ($name !== '') {
            $formatted['name'] = $name;
        }

        return $formatted;
    }

    public function __toString(): string
    {
        return 'brevo';
    }
}

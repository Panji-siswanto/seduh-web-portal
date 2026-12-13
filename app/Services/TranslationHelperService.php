<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TranslationHelperService
{
    /**
     * Translate English text to Indonesian for Admin edit-time pre-fill only.
     * Returns empty string for blank input, or null when offline / provider fails.
     */
    public function translateToIndonesian(string $text): ?string
    {
        $clean = trim($text);
        if ($clean === '') {
            return '';
        }

        $provider = strtolower(trim((string) config('translation.provider', 'mymemory')));
        $timeout = max(2, (int) config('translation.timeout', 8));

        try {
            return match ($provider) {
                'libretranslate' => $this->viaLibreTranslate($clean, $timeout),
                'deepl' => $this->viaDeepL($clean, $timeout),
                default => $this->viaMyMemory($clean, $timeout),
            };
        } catch (\Throwable $e) {
            Log::warning('TranslationHelperService request failed', [
                'provider' => $provider,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Translate a map of ['field_key' => 'English source text'] into Indonesian.
     *
     * @param  array<string, string|null>  $fields
     * @return array{translated: array<string, string>, filled: int, failed: int}
     */
    public function translateFields(array $fields): array
    {
        $translated = [];
        $filled = 0;
        $failed = 0;

        foreach ($fields as $key => $source) {
            $clean = trim((string) $source);
            if ($clean === '') {
                continue;
            }

            $result = $this->translateToIndonesian($clean);

            if ($result !== null && trim($result) !== '') {
                $translated[$key] = $result;
                $filled++;
            } else {
                $failed++;
            }
        }

        return [
            'translated' => $translated,
            'filled' => $filled,
            'failed' => $failed,
        ];
    }

    private function viaMyMemory(string $text, int $timeout): ?string
    {
        $endpoint = (string) config('translation.mymemory.endpoint', 'https://api.mymemory.translated.net/get');
        $email = trim((string) config('translation.mymemory.email', ''));

        $query = [
            'q' => $text,
            'langpair' => 'en|id',
        ];
        if ($email !== '') {
            $query['de'] = $email;
        }

        $response = Http::timeout($timeout)->acceptJson()->get($endpoint, $query);
        if (! $response->successful()) {
            return null;
        }

        $status = (int) $response->json('responseStatus', 0);
        if ($status !== 0 && $status !== 200) {
            return null;
        }

        $translated = $response->json('responseData.translatedText');
        if (! is_string($translated) || trim($translated) === '') {
            return null;
        }

        return trim(html_entity_decode($translated, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private function viaLibreTranslate(string $text, int $timeout): ?string
    {
        $endpoint = (string) config('translation.libretranslate.endpoint', 'https://libretranslate.com/translate');
        $apiKey = trim((string) config('translation.libretranslate.api_key', ''));

        $payload = [
            'q' => $text,
            'source' => 'en',
            'target' => 'id',
            'format' => 'text',
        ];
        if ($apiKey !== '') {
            $payload['api_key'] = $apiKey;
        }

        $response = Http::timeout($timeout)->acceptJson()->post($endpoint, $payload);
        if (! $response->successful()) {
            return null;
        }

        $translated = $response->json('translatedText');

        return is_string($translated) && trim($translated) !== '' ? trim($translated) : null;
    }

    private function viaDeepL(string $text, int $timeout): ?string
    {
        $endpoint = (string) config('translation.deepl.endpoint', 'https://api-free.deepl.com/v2/translate');
        $apiKey = trim((string) config('translation.deepl.api_key', ''));

        if ($apiKey === '') {
            return null;
        }

        $response = Http::timeout($timeout)
            ->withHeaders(['Authorization' => 'DeepL-Auth-Key '.$apiKey])
            ->asForm()
            ->post($endpoint, [
                'text' => $text,
                'source_lang' => 'EN',
                'target_lang' => 'ID',
            ]);

        if (! $response->successful()) {
            return null;
        }

        $translated = $response->json('translations.0.text');

        return is_string($translated) && trim($translated) !== '' ? trim($translated) : null;
    }
}

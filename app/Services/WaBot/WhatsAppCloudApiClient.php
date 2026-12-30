<?php

namespace App\Services\WaBot;

use App\Models\WaBotConfig;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppCloudApiClient
{
    /**
     * Verifikasi X-Hub-Signature-256 dari Meta WhatsApp Cloud API.
     */
    public function verifySignature(string $rawBody, ?string $signatureHeader, ?string $appSecret): bool
    {
        $secret = trim((string) $appSecret);
        if ($secret === '') {
            return true;
        }

        $header = trim((string) $signatureHeader);
        if ($header === '' || !str_starts_with($header, 'sha256=')) {
            return false;
        }

        $expected = 'sha256=' . hash_hmac('sha256', $rawBody, $secret);
        return hash_equals($expected, $header);
    }

    /**
     * Kirim pesan balasan (teks biasa, reply buttons, atau interactive list) via Meta Graph API.
     *
     * @param  array<int, array{id: string, title: string}>  $buttons
     * @param  array<int, array{title: string, rows: array<int, array{id: string, title: string, description?: string}>}>  $listSections
     * @return array{sent: bool, simulated: bool, http_status: int, wa_message_id: ?string, error: ?string}
     */
    public function sendReply(
        WaBotConfig $config,
        string $toPhone,
        string $text,
        array $buttons = [],
        array $listSections = [],
        ?string $listButtonLabel = null
    ): array {
        $to = PhoneNormalizer::normalize($toPhone);
        $phoneId = trim((string) $config->phone_number_id);
        $token = trim((string) $config->access_token);

        if ($config->mode === 'simulator' || $phoneId === '' || $token === '' || $to === '') {
            return [
                'sent' => false,
                'simulated' => true,
                'http_status' => 200,
                'wa_message_id' => 'sim-' . uniqid('', true),
                'error' => null,
            ];
        }

        $payload = $this->buildPayload($to, $text, $buttons, $listSections, $listButtonLabel);
        $version = trim((string) config('wabot.graph_api_version', 'v21.0'));
        $baseUrl = rtrim((string) config('wabot.graph_api_base', 'https://graph.facebook.com'), '/');
        $endpoint = "{$baseUrl}/{$version}/{$phoneId}/messages";

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout(12)
                ->post($endpoint, $payload);

            $waId = $response->json('messages.0.id');

            return [
                'sent' => $response->successful(),
                'simulated' => false,
                'http_status' => $response->status(),
                'wa_message_id' => is_string($waId) ? $waId : null,
                'error' => $response->successful() ? null : $response->body(),
            ];
        } catch (\Throwable $e) {
            Log::warning('WA Cloud API sendReply failed: ' . $e->getMessage());

            return [
                'sent' => false,
                'simulated' => false,
                'http_status' => 500,
                'wa_message_id' => null,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * @param  array<int, array{id: string, title: string}>  $buttons
     * @param  array<int, array{title: string, rows: array<int, array{id: string, title: string, description?: string}>}>  $listSections
     * @return array<string, mixed>
     */
    public function buildPayload(
        string $to,
        string $text,
        array $buttons = [],
        array $listSections = [],
        ?string $listButtonLabel = null
    ): array {
        if (!empty($listSections)) {
            $sections = [];
            foreach (array_slice($listSections, 0, 10) as $sec) {
                $rows = [];
                foreach (array_slice($sec['rows'] ?? [], 0, 10) as $row) {
                    $entry = [
                        'id' => substr((string) $row['id'], 0, 200),
                        'title' => substr((string) $row['title'], 0, 24),
                    ];
                    if (!empty($row['description'])) {
                        $entry['description'] = substr((string) $row['description'], 0, 72);
                    }
                    $rows[] = $entry;
                }
                if (!empty($rows)) {
                    $sections[] = [
                        'title' => substr((string) ($sec['title'] ?? 'Daftar Pilihan'), 0, 24),
                        'rows' => $rows,
                    ];
                }
            }

            if (!empty($sections)) {
                return [
                    'messaging_product' => 'whatsapp',
                    'recipient_type' => 'individual',
                    'to' => $to,
                    'type' => 'interactive',
                    'interactive' => [
                        'type' => 'list',
                        'body' => ['text' => substr($text, 0, 1024)],
                        'action' => [
                            'button' => substr($listButtonLabel ?: 'Pilih Menu', 0, 20),
                            'sections' => $sections,
                        ],
                    ],
                ];
            }
        }

        if (!empty($buttons)) {
            $btnItems = [];
            foreach (array_slice($buttons, 0, 3) as $btn) {
                $btnItems[] = [
                    'type' => 'reply',
                    'reply' => [
                        'id' => substr((string) $btn['id'], 0, 256),
                        'title' => substr((string) $btn['title'], 0, 20),
                    ],
                ];
            }

            return [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
                'to' => $to,
                'type' => 'interactive',
                'interactive' => [
                    'type' => 'button',
                    'body' => ['text' => substr($text, 0, 1024)],
                    'action' => ['buttons' => $btnItems],
                ],
            ];
        }

        return [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'text',
            'text' => [
                'preview_url' => false,
                'body' => substr($text, 0, 4096),
            ],
        ];
    }
}

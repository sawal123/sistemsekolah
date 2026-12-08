<?php

namespace App\Services\Notifications;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsAppService
{
    public function __construct(
        private readonly NotificationConfig $config
    ) {}

    /**
     * Normalisasi nomor telepon Indonesia ke format 628xxx.
     */
    public function normalizePhone(?string $raw): ?string
    {
        if (! $raw) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $raw);
        if (! $digits || strlen($digits) < 9) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    /**
     * Kirim pesan WhatsApp melalui driver aktif (log, fonnte, atau wablas).
     *
     * @return array{ok: bool, provider: string, response: string}
     */
    public function send(string $targetPhone, string $message): array
    {
        $settings = $this->config->all();
        $driver = strtolower($settings['notif_wa_driver'] ?: 'log');
        $phone = $this->normalizePhone($targetPhone);

        if (! $phone) {
            return [
                'ok' => false,
                'provider' => $driver,
                'response' => 'Nomor WhatsApp tujuan tidak valid.',
            ];
        }

        if ($driver === 'log') {
            Log::info('[WhatsApp:Log] Pesan notifikasi disimulasikan terkirim.', [
                'target' => $phone,
                'message' => $message,
            ]);

            return [
                'ok' => true,
                'provider' => 'log',
                'response' => json_encode(['simulated' => true, 'target' => $phone]),
            ];
        }

        $token = trim($settings['notif_wa_api_token'] ?? '');
        if ($token === '') {
            return [
                'ok' => false,
                'provider' => $driver,
                'response' => 'API Token WhatsApp belum dikonfigurasi.',
            ];
        }

        try {
            return match ($driver) {
                'fonnte' => $this->sendViaFonnte($phone, $message, $token, $settings['notif_wa_endpoint']),
                'wablas' => $this->sendViaWablas($phone, $message, $token, $settings['notif_wa_endpoint']),
                default => [
                    'ok' => false,
                    'provider' => $driver,
                    'response' => "Driver WhatsApp '{$driver}' tidak didukung.",
                ],
            };
        } catch (Throwable $e) {
            Log::warning('[WhatsApp] Gagal mengirim pesan.', [
                'driver' => $driver,
                'target' => $phone,
                'error' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'provider' => $driver,
                'response' => $e->getMessage(),
            ];
        }
    }

    private function sendViaFonnte(string $phone, string $message, string $token, ?string $customEndpoint): array
    {
        $endpoint = trim((string) $customEndpoint) !== ''
            ? trim((string) $customEndpoint)
            : 'https://api.fonnte.com/send';

        $response = Http::withHeaders([
            'Authorization' => $token,
        ])->timeout(12)->asForm()->post($endpoint, [
            'target' => $phone,
            'message' => $message,
            'countryCode' => '62',
        ]);

        $body = $response->json();
        $ok = $response->successful() && (bool) ($body['status'] ?? true);

        return [
            'ok' => $ok,
            'provider' => 'fonnte',
            'response' => mb_substr($response->body(), 0, 1000),
        ];
    }

    private function sendViaWablas(string $phone, string $message, string $token, ?string $customEndpoint): array
    {
        $endpoint = trim((string) $customEndpoint) !== ''
            ? trim((string) $customEndpoint)
            : 'https://solo.wablas.com/api/send-message';

        $response = Http::withHeaders([
            'Authorization' => $token,
        ])->timeout(12)->post($endpoint, [
            'phone' => $phone,
            'message' => $message,
        ]);

        $body = $response->json();
        $ok = $response->successful() && (bool) ($body['status'] ?? true);

        return [
            'ok' => $ok,
            'provider' => 'wablas',
            'response' => mb_substr($response->body(), 0, 1000),
        ];
    }
}

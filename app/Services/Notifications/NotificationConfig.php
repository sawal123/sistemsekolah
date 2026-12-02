<?php

namespace App\Services\Notifications;

use App\Models\NotificationLog;
use App\Models\Setting;
use Illuminate\Support\Facades\Schema;

class NotificationConfig
{
    public const KEYS = [
        'notif_wa_enabled',
        'notif_wa_driver',
        'notif_wa_api_token',
        'notif_wa_endpoint',
        'notif_wa_sender',
        'notif_email_enabled',
        'notif_event_payment_approved',
        'notif_event_payment_rejected',
        'notif_event_payment_cash',
        'notif_event_invoice_reminder',
        'notif_event_ppdb_accepted',
    ];

    /**
     * Ambil semua konfigurasi notifikasi dengan nilai default aman.
     */
    public function all(): array
    {
        $stored = [];
        if (Schema::hasTable('settings')) {
            $stored = Setting::whereIn('key', self::KEYS)->pluck('value', 'key')->all();
        }

        return [
            'notif_wa_enabled' => ($stored['notif_wa_enabled'] ?? '1') === '1',
            'notif_wa_driver' => (string) ($stored['notif_wa_driver'] ?? env('WA_DRIVER', 'log')),
            'notif_wa_api_token' => (string) ($stored['notif_wa_api_token'] ?? env('WA_API_TOKEN', '')),
            'notif_wa_endpoint' => (string) ($stored['notif_wa_endpoint'] ?? env('WA_ENDPOINT', '')),
            'notif_wa_sender' => (string) ($stored['notif_wa_sender'] ?? env('WA_SENDER', '')),
            'notif_email_enabled' => ($stored['notif_email_enabled'] ?? '1') === '1',
            'notif_event_payment_approved' => ($stored['notif_event_payment_approved'] ?? '1') === '1',
            'notif_event_payment_rejected' => ($stored['notif_event_payment_rejected'] ?? '1') === '1',
            'notif_event_payment_cash' => ($stored['notif_event_payment_cash'] ?? '1') === '1',
            'notif_event_invoice_reminder' => ($stored['notif_event_invoice_reminder'] ?? '1') === '1',
            'notif_event_ppdb_accepted' => ($stored['notif_event_ppdb_accepted'] ?? '1') === '1',
        ];
    }

    public function save(array $values): void
    {
        foreach ($values as $key => $value) {
            if (! in_array($key, self::KEYS, true)) {
                continue;
            }

            $storedValue = is_bool($value) ? ($value ? '1' : '0') : (string) ($value ?? '');

            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $storedValue]
            );
        }
    }

    public function isEventEnabled(string $event): bool
    {
        if ($event === NotificationLog::EVENT_TEST) {
            return true;
        }

        $config = $this->all();

        return match ($event) {
            NotificationLog::EVENT_PAYMENT_APPROVED => $config['notif_event_payment_approved'],
            NotificationLog::EVENT_PAYMENT_REJECTED => $config['notif_event_payment_rejected'],
            NotificationLog::EVENT_PAYMENT_CASH => $config['notif_event_payment_cash'],
            NotificationLog::EVENT_INVOICE_REMINDER => $config['notif_event_invoice_reminder'],
            NotificationLog::EVENT_PPDB_ACCEPTED => $config['notif_event_ppdb_accepted'],
            default => false,
        };
    }

    public function isWhatsAppEnabled(): bool
    {
        return $this->all()['notif_wa_enabled'];
    }

    public function isEmailEnabled(): bool
    {
        return $this->all()['notif_email_enabled'];
    }

    public function whatsAppDriver(): string
    {
        return $this->all()['notif_wa_driver'] ?: 'log';
    }
}

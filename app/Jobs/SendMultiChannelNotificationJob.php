<?php

namespace App\Jobs;

use App\Mail\SchoolNotificationMail;
use App\Models\NotificationLog;
use App\Services\Notifications\WhatsAppService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendMultiChannelNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [30, 120];

    public function __construct(
        public int $notificationLogId,
        public string $schoolName = 'Sistem Informasi Sekolah',
        public ?string $actionLabel = null,
        public ?string $actionUrl = null,
    ) {}

    public function handle(WhatsAppService $whatsApp): void
    {
        $log = NotificationLog::find($this->notificationLogId);
        if (! $log || $log->status === NotificationLog::STATUS_SENT) {
            return;
        }

        if ($log->channel === NotificationLog::CHANNEL_WHATSAPP) {
            $result = $whatsApp->send($log->recipient_target, $log->message);

            $log->update([
                'provider' => $result['provider'],
                'status' => $result['ok'] ? NotificationLog::STATUS_SENT : NotificationLog::STATUS_FAILED,
                'response_payload' => $result['response'],
                'sent_at' => $result['ok'] ? now() : null,
            ]);

            return;
        }

        if ($log->channel === NotificationLog::CHANNEL_EMAIL) {
            try {
                Mail::to($log->recipient_target)->send(new SchoolNotificationMail(
                    mailSubject: $log->subject ?: 'Notifikasi Sekolah',
                    recipientName: $log->recipient_name ?: 'Wali Murid / Siswa',
                    bodyText: $log->message,
                    schoolName: $this->schoolName,
                    actionLabel: $this->actionLabel,
                    actionUrl: $this->actionUrl,
                ));

                $log->update([
                    'provider' => (string) config('mail.default', 'smtp'),
                    'status' => NotificationLog::STATUS_SENT,
                    'response_payload' => json_encode(['mailer' => config('mail.default')]),
                    'sent_at' => now(),
                ]);
            } catch (Throwable $e) {
                Log::warning('[EmailNotification] Gagal mengirim email.', [
                    'log_id' => $log->id,
                    'target' => $log->recipient_target,
                    'error' => $e->getMessage(),
                ]);

                $log->update([
                    'provider' => (string) config('mail.default', 'smtp'),
                    'status' => NotificationLog::STATUS_FAILED,
                    'response_payload' => mb_substr($e->getMessage(), 0, 1000),
                ]);
            }
        }
    }
}

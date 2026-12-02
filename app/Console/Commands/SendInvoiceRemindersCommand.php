<?php

namespace App\Console\Commands;

use App\Models\NotificationLog;
use App\Models\Tagihan;
use App\Services\Notifications\MultiChannelNotificationService;
use Illuminate\Console\Command;

class SendInvoiceRemindersCommand extends Command
{
    protected $signature = 'notifications:send-invoice-reminders {--days=3 : Kirim pengingat untuk tagihan jatuh tempo dalam N hari ke depan}';

    protected $description = 'Kirim notifikasi pengingat otomatis untuk tagihan SPP yang mendekati atau melewati jatuh tempo.';

    public function handle(MultiChannelNotificationService $notifier): int
    {
        $days = max(0, (int) $this->option('days'));
        $cutoff = today()->addDays($days);

        $tagihans = Tagihan::with(['siswa.user', 'siswa.unit'])
            ->withSum('pembayarans', 'nominal')
            ->whereIn('status', ['Belum Lunas', 'Sebagian'])
            ->whereDate('jatuh_tempo', '<=', $cutoff)
            ->get();

        $sentCount = 0;

        foreach ($tagihans as $tagihan) {
            if ($tagihan->sisa_tagihan <= 0) {
                continue;
            }

            // Cegah spam: lewati jika tagihan ini sudah diingatkan dalam 7 hari terakhir
            $recentlyReminded = NotificationLog::where('event', NotificationLog::EVENT_INVOICE_REMINDER)
                ->where('related_type', Tagihan::class)
                ->where('related_id', $tagihan->id)
                ->where('created_at', '>=', now()->subDays(7))
                ->exists();

            if ($recentlyReminded) {
                continue;
            }

            $notifier->notifyInvoiceReminder($tagihan);
            $sentCount++;
        }

        $this->info("Pengingat tagihan dijadwalkan untuk {$sentCount} tagihan.");

        return self::SUCCESS;
    }
}

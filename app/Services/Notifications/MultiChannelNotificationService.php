<?php

namespace App\Services\Notifications;

use App\Jobs\SendMultiChannelNotificationJob;
use App\Models\NotificationLog;
use App\Models\PaymentSubmission;
use App\Models\PendaftaranMuridBaru;
use App\Models\Siswa;
use App\Models\Tagihan;

class MultiChannelNotificationService
{
    public function __construct(
        private readonly NotificationConfig $config,
        private readonly WhatsAppService $whatsApp,
    ) {}

    /**
     * Kasus A: Pengajuan pembayaran transfer siswa disetujui kasir.
     */
    public function notifyPaymentApproved(PaymentSubmission $submission): void
    {
        if (! $this->config->isEventEnabled(NotificationLog::EVENT_PAYMENT_APPROVED)) {
            return;
        }

        $submission->loadMissing(['siswa.user', 'siswa.unit', 'tagihan']);
        $siswa = $submission->siswa;
        if (! $siswa) {
            return;
        }

        $schoolName = $siswa->unit?->nama ?? config('app.name', 'Sistem Informasi Sekolah');
        $studentName = $siswa->user?->name ?? 'Siswa';
        $nominalFmt = 'Rp ' . number_format((float) $submission->nominal, 0, ',', '.');
        $tagihanDesc = $submission->tagihan?->jenis_biaya ?? 'SPP';
        $statusTagihan = $submission->tagihan?->status ?? 'Diproses';

        $subject = "Pembayaran Disetujui — {$studentName} ({$schoolName})";
        $message = "Pembayaran Anda telah diverifikasi dan disetujui oleh bagian keuangan {$schoolName}.\n\n"
            . "Nama Siswa: {$studentName}\n"
            . "Tagihan: {$tagihanDesc}\n"
            . "Nominal Disetujui: {$nominalFmt}\n"
            . "Metode: {$submission->metode}\n"
            . "Status Tagihan: {$statusTagihan}\n\n"
            . "Terima kasih atas pembayarannya. Kuitansi dan riwayat transaksi dapat dilihat di Portal Siswa.";

        $this->dispatchForSiswa(
            siswa: $siswa,
            event: NotificationLog::EVENT_PAYMENT_APPROVED,
            subject: $subject,
            message: $message,
            related: $submission,
            actionLabel: 'Lihat Riwayat di Portal Siswa',
            actionUrl: route('siswa.payments'),
        );
    }

    /**
     * Kasus B: Pengajuan bukti bayar siswa ditolak kasir.
     */
    public function notifyPaymentRejected(PaymentSubmission $submission): void
    {
        if (! $this->config->isEventEnabled(NotificationLog::EVENT_PAYMENT_REJECTED)) {
            return;
        }

        $submission->loadMissing(['siswa.user', 'siswa.unit', 'tagihan']);
        $siswa = $submission->siswa;
        if (! $siswa) {
            return;
        }

        $schoolName = $siswa->unit?->nama ?? config('app.name', 'Sistem Informasi Sekolah');
        $studentName = $siswa->user?->name ?? 'Siswa';
        $nominalFmt = 'Rp ' . number_format((float) $submission->nominal, 0, ',', '.');
        $alasan = $submission->catatan_admin ?: 'Bukti transfer tidak sesuai atau tidak terbaca.';

        $subject = "Pengajuan Pembayaran Ditolak — {$studentName} ({$schoolName})";
        $message = "Mohon maaf, bukti pembayaran yang diajukan untuk {$studentName} belum dapat disetujui.\n\n"
            . "Nominal Diajukan: {$nominalFmt}\n"
            . "Alasan Penolakan: {$alasan}\n\n"
            . "Silakan unggah ulang bukti transfer yang valid melalui Portal Siswa atau hubungi Tata Usaha {$schoolName}.";

        $this->dispatchForSiswa(
            siswa: $siswa,
            event: NotificationLog::EVENT_PAYMENT_REJECTED,
            subject: $subject,
            message: $message,
            related: $submission,
            actionLabel: 'Unggah Ulang Bukti Bayar',
            actionUrl: route('siswa.payments'),
        );
    }

    /**
     * Pembayaran tunai langsung di loket kasir.
     */
    public function notifyCashPaymentSuccess(Siswa $siswa, array $pembayaranIds, float $totalNominal): void
    {
        if (! $this->config->isEventEnabled(NotificationLog::EVENT_PAYMENT_CASH) || empty($pembayaranIds)) {
            return;
        }

        $siswa->loadMissing(['user', 'unit']);
        $schoolName = $siswa->unit?->nama ?? config('app.name', 'Sistem Informasi Sekolah');
        $studentName = $siswa->user?->name ?? 'Siswa';
        $nominalFmt = 'Rp ' . number_format($totalNominal, 0, ',', '.');
        $jumlahItem = count($pembayaranIds);

        $subject = "Kuitansi Pembayaran Tunai — {$studentName} ({$schoolName})";
        $message = "Pembayaran tunai telah berhasil dicatat di loket keuangan {$schoolName}.\n\n"
            . "Nama Siswa: {$studentName}\n"
            . "Jumlah Tagihan Dibayar: {$jumlahItem} item\n"
            . "Total Pembayaran: {$nominalFmt}\n"
            . "Tanggal: " . now()->format('d/m/Y H:i') . "\n\n"
            . "Terima kasih. Detail riwayat pembayaran tersedia di Portal Siswa.";

        $this->dispatchForSiswa(
            siswa: $siswa,
            event: NotificationLog::EVENT_PAYMENT_CASH,
            subject: $subject,
            message: $message,
            related: $siswa,
            actionLabel: 'Buka Portal Pembayaran',
            actionUrl: route('siswa.payments'),
        );
    }

    /**
     * Kasus C: Pengingat tagihan SPP jatuh tempo / belum lunas.
     */
    public function notifyInvoiceReminder(Tagihan $tagihan): void
    {
        if (! $this->config->isEventEnabled(NotificationLog::EVENT_INVOICE_REMINDER)) {
            return;
        }

        $tagihan->loadMissing(['siswa.user', 'siswa.unit']);
        $siswa = $tagihan->siswa;
        if (! $siswa) {
            return;
        }

        $schoolName = $siswa->unit?->nama ?? config('app.name', 'Sistem Informasi Sekolah');
        $studentName = $siswa->user?->name ?? 'Siswa';
        $sisaFmt = 'Rp ' . number_format((float) $tagihan->sisa_tagihan, 0, ',', '.');
        $jatuhTempo = $tagihan->jatuh_tempo ? $tagihan->jatuh_tempo->format('d/m/Y') : '-';

        $subject = "Pengingat Tagihan {$tagihan->jenis_biaya} — {$studentName}";
        $message = "Pengingat pembayaran tagihan sekolah dari {$schoolName}.\n\n"
            . "Nama Siswa: {$studentName}\n"
            . "Jenis Tagihan: {$tagihan->jenis_biaya}\n"
            . "Sisa Tagihan: {$sisaFmt}\n"
            . "Jatuh Tempo: {$jatuhTempo}\n\n"
            . "Pembayaran dapat dilakukan melalui loket sekolah atau unggah bukti transfer di Portal Siswa.";

        $this->dispatchForSiswa(
            siswa: $siswa,
            event: NotificationLog::EVENT_INVOICE_REMINDER,
            subject: $subject,
            message: $message,
            related: $tagihan,
            actionLabel: 'Bayar / Unggah Bukti',
            actionUrl: route('siswa.payments'),
        );
    }

    /**
     * Kasus D: Kelulusan PPDB siswa baru.
     */
    public function notifyPpdbAccepted(PendaftaranMuridBaru $pendaftar): void
    {
        if (! $this->config->isEventEnabled(NotificationLog::EVENT_PPDB_ACCEPTED)) {
            return;
        }

        $pendaftar->loadMissing(['unit', 'gelombang']);
        $schoolName = $pendaftar->unit?->nama ?? config('app.name', 'Sistem Informasi Sekolah');
        $gelombang = $pendaftar->gelombang?->nama_gelombang ?? 'PPDB';

        $subject = "Selamat! Anda Diterima di {$schoolName}";
        $message = "Selamat! Pendaftaran calon peserta didik baru atas nama {$pendaftar->nama_lengkap} dinyatakan DITERIMA di {$schoolName} ({$gelombang}).\n\n"
            . "Silakan segera melakukan proses daftar ulang dengan membawa berkas asli ke panitia PPDB {$schoolName}.\n\n"
            . "Informasi lebih lanjut dapat dilihat pada halaman PPDB sekolah.";

        $phone = $pendaftar->no_telp_ortu ?: $pendaftar->no_hp;
        $email = $pendaftar->email;

        $this->dispatchToTargets(
            unitId: $pendaftar->unit_id,
            event: NotificationLog::EVENT_PPDB_ACCEPTED,
            recipientName: $pendaftar->nama_lengkap,
            phone: $phone,
            email: $email,
            subject: $subject,
            message: $message,
            schoolName: $schoolName,
            relatedType: $pendaftar::class,
            relatedId: $pendaftar->id,
            actionLabel: 'Informasi PPDB Sekolah',
            actionUrl: route('landing.ppdb'),
        );
    }

    /**
     * Kirim pesan uji coba secara sinkron untuk verifikasi koneksi gateway dari panel Admin.
     */
    public function sendTestNotification(string $channel, string $target, ?string $recipientName = null, ?int $unitId = null): NotificationLog
    {
        $schoolName = config('app.name', 'Sistem Informasi Sekolah');
        $cleanTarget = $channel === NotificationLog::CHANNEL_WHATSAPP
            ? ($this->whatsApp->normalizePhone($target) ?? $target)
            : trim($target);

        $log = NotificationLog::create([
            'unit_id' => $unitId,
            'event' => NotificationLog::EVENT_TEST,
            'channel' => $channel,
            'provider' => $channel === NotificationLog::CHANNEL_WHATSAPP
                ? $this->config->whatsAppDriver()
                : (string) config('mail.default', 'smtp'),
            'recipient_name' => $recipientName ?: 'Admin Uji Coba',
            'recipient_target' => $cleanTarget,
            'subject' => $channel === NotificationLog::CHANNEL_EMAIL
                ? "Uji Coba Notifikasi — {$schoolName}"
                : null,
            'message' => "Ini adalah pesan uji coba dari Gateway Notifikasi {$schoolName} pada " . now()->format('d/m/Y H:i:s') . '. Jika Anda menerima pesan ini, konfigurasi gateway telah berfungsi dengan baik.',
            'status' => NotificationLog::STATUS_QUEUED,
        ]);

        SendMultiChannelNotificationJob::dispatchSync($log->id, $schoolName);

        return $log->fresh();
    }

    private function dispatchForSiswa(
        Siswa $siswa,
        string $event,
        string $subject,
        string $message,
        object $related,
        ?string $actionLabel = null,
        ?string $actionUrl = null,
    ): void {
        $siswa->loadMissing(['user', 'unit']);
        $schoolName = $siswa->unit?->nama ?? config('app.name', 'Sistem Informasi Sekolah');

        $this->dispatchToTargets(
            unitId: $siswa->unit_id,
            event: $event,
            recipientName: $siswa->user?->name ?? 'Siswa',
            phone: $siswa->no_telp_ortu,
            email: $siswa->user?->email,
            subject: $subject,
            message: $message,
            schoolName: $schoolName,
            relatedType: $related::class,
            relatedId: $related->id ?? null,
            actionLabel: $actionLabel,
            actionUrl: $actionUrl,
        );
    }

    private function dispatchToTargets(
        ?int $unitId,
        string $event,
        string $recipientName,
        ?string $phone,
        ?string $email,
        string $subject,
        string $message,
        string $schoolName,
        ?string $relatedType = null,
        ?int $relatedId = null,
        ?string $actionLabel = null,
        ?string $actionUrl = null,
    ): void {
        if ($this->config->isWhatsAppEnabled()) {
            $normalizedPhone = $this->whatsApp->normalizePhone($phone);
            if ($normalizedPhone) {
                $waLog = NotificationLog::create([
                    'unit_id' => $unitId,
                    'event' => $event,
                    'channel' => NotificationLog::CHANNEL_WHATSAPP,
                    'provider' => $this->config->whatsAppDriver(),
                    'recipient_name' => $recipientName,
                    'recipient_target' => $normalizedPhone,
                    'subject' => null,
                    'message' => $message,
                    'status' => NotificationLog::STATUS_QUEUED,
                    'related_type' => $relatedType,
                    'related_id' => $relatedId,
                ]);

                SendMultiChannelNotificationJob::dispatch($waLog->id, $schoolName, $actionLabel, $actionUrl);
            }
        }

        if ($this->config->isEmailEnabled() && $email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $emailLog = NotificationLog::create([
                'unit_id' => $unitId,
                'event' => $event,
                'channel' => NotificationLog::CHANNEL_EMAIL,
                'provider' => (string) config('mail.default', 'smtp'),
                'recipient_name' => $recipientName,
                'recipient_target' => trim($email),
                'subject' => $subject,
                'message' => $message,
                'status' => NotificationLog::STATUS_QUEUED,
                'related_type' => $relatedType,
                'related_id' => $relatedId,
            ]);

            SendMultiChannelNotificationJob::dispatch($emailLog->id, $schoolName, $actionLabel, $actionUrl);
        }
    }
}

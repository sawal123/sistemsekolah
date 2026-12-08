<?php

namespace Tests\Feature;

use App\Livewire\Admin\Notifications\NotificationGatewayIndex;
use App\Mail\SchoolNotificationMail;
use App\Models\NotificationLog;
use App\Models\PaymentSubmission;
use App\Models\PendaftaranMuridBaru;
use App\Models\Siswa;
use App\Models\Tagihan;
use App\Models\Unit;
use App\Models\User;
use App\Services\Notifications\MultiChannelNotificationService;
use App\Services\Notifications\NotificationConfig;
use App\Services\Notifications\WhatsAppService;
use App\Services\PaymentSubmissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class NotificationIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function role(string $name): Role
    {
        return Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    private function createStudentWithContacts(): array
    {
        $unit = Unit::firstOrCreate(
            ['kode' => 'SMA'],
            ['nama' => 'SMA Nusantara', 'urutan' => 1, 'tingkat_awal' => 10, 'tingkat_akhir' => 12, 'is_active' => true]
        );

        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi.ortu@example.com',
            'is_active' => true,
            'unit_id' => $unit->id,
        ]);
        $user->assignRole($this->role('siswa'));

        $siswa = Siswa::create([
            'user_id' => $user->id,
            'unit_id' => $unit->id,
            'nisn' => '0098765432',
            'nis' => '2026001',
            'jenjang' => 'SMA',
            'no_telp_ortu' => '0812-3456-7890',
            'status' => 'Aktif',
        ]);

        return [$user, $siswa, $unit];
    }

    public function test_whatsapp_service_normalizes_phone_and_sends_via_fonnte_mock(): void
    {
        app(NotificationConfig::class)->save([
            'notif_wa_enabled' => true,
            'notif_wa_driver' => 'fonnte',
            'notif_wa_api_token' => 'secret-fonnte-token',
        ]);

        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => true, 'detail' => 'success'], 200),
        ]);

        $result = app(WhatsAppService::class)->send('0812-3456-7890', 'Halo uji coba Fonnte');

        $this->assertTrue($result['ok']);
        $this->assertSame('fonnte', $result['provider']);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.fonnte.com/send'
                && $request->header('Authorization')[0] === 'secret-fonnte-token'
                && $request['target'] === '6281234567890'
                && $request['message'] === 'Halo uji coba Fonnte';
        });
    }

    public function test_whatsapp_service_sends_via_wablas_mock(): void
    {
        app(NotificationConfig::class)->save([
            'notif_wa_enabled' => true,
            'notif_wa_driver' => 'wablas',
            'notif_wa_api_token' => 'secret-wablas-token',
            'notif_wa_endpoint' => 'https://kudus.wablas.com/api/send-message',
        ]);

        Http::fake([
            'https://kudus.wablas.com/api/send-message' => Http::response(['status' => true], 200),
        ]);

        $result = app(WhatsAppService::class)->send('+62 813 9988 7766', 'Halo uji coba Wablas');

        $this->assertTrue($result['ok']);
        $this->assertSame('wablas', $result['provider']);

        Http::assertSent(fn ($req) => $req->url() === 'https://kudus.wablas.com/api/send-message'
            && $req['phone'] === '6281399887766');
    }

    public function test_payment_approval_and_rejection_dispatch_whatsapp_and_email_notifications(): void
    {
        Mail::fake();

        [$studentUser, $siswa] = $this->createStudentWithContacts();
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole($this->role('super_admin'));

        $tagihan = Tagihan::create([
            'siswa_id' => $siswa->id,
            'jenis_biaya' => 'SPP Juli 2026',
            'tahun' => 2026,
            'bulan' => 7,
            'nominal' => 350000,
            'jatuh_tempo' => today()->addDays(5),
            'status' => 'Belum Lunas',
        ]);

        $submissionApprove = PaymentSubmission::create([
            'tagihan_id' => $tagihan->id,
            'siswa_id' => $siswa->id,
            'submitted_by' => $studentUser->id,
            'nominal' => 150000,
            'tanggal_transfer' => today(),
            'metode' => 'Transfer Bank',
            'bukti_path' => 'student-payment-proofs/bukti1.jpg',
            'status' => PaymentSubmission::PENDING,
        ]);

        app(PaymentSubmissionService::class)->approve($submissionApprove->id, $admin);

        $this->assertDatabaseHas('notification_logs', [
            'event' => NotificationLog::EVENT_PAYMENT_APPROVED,
            'channel' => NotificationLog::CHANNEL_WHATSAPP,
            'recipient_target' => '6281234567890',
            'status' => NotificationLog::STATUS_SENT,
        ]);

        $this->assertDatabaseHas('notification_logs', [
            'event' => NotificationLog::EVENT_PAYMENT_APPROVED,
            'channel' => NotificationLog::CHANNEL_EMAIL,
            'recipient_target' => 'budi.ortu@example.com',
            'status' => NotificationLog::STATUS_SENT,
        ]);

        Mail::assertSent(SchoolNotificationMail::class, fn ($mail) => $mail->hasTo('budi.ortu@example.com'));

        // Uji penolakan
        $submissionReject = PaymentSubmission::create([
            'tagihan_id' => $tagihan->id,
            'siswa_id' => $siswa->id,
            'submitted_by' => $studentUser->id,
            'nominal' => 200000,
            'tanggal_transfer' => today(),
            'metode' => 'QRIS',
            'bukti_path' => 'student-payment-proofs/bukti2.jpg',
            'status' => PaymentSubmission::PENDING,
        ]);

        app(PaymentSubmissionService::class)->reject($submissionReject->id, $admin, 'Foto struk buram.');

        $rejectLog = NotificationLog::where('event', NotificationLog::EVENT_PAYMENT_REJECTED)
            ->where('channel', NotificationLog::CHANNEL_WHATSAPP)
            ->first();

        $this->assertNotNull($rejectLog);
        $this->assertStringContainsString('Foto struk buram.', $rejectLog->message);
    }

    public function test_ppdb_acceptance_dispatches_notifications(): void
    {
        Mail::fake();

        $unit = Unit::firstOrCreate(
            ['kode' => 'SMP'],
            ['nama' => 'SMP Nusantara', 'urutan' => 2, 'tingkat_awal' => 7, 'tingkat_akhir' => 9, 'is_active' => true]
        );

        $pendaftar = PendaftaranMuridBaru::create([
            'unit_id' => $unit->id,
            'nama_lengkap' => 'Siti Aminah',
            'no_hp' => '085700112233',
            'no_telp_ortu' => '081122334455',
            'email' => 'siti.ppdb@example.com',
            'status' => 'Diterima',
        ]);

        app(MultiChannelNotificationService::class)->notifyPpdbAccepted($pendaftar);

        $this->assertDatabaseHas('notification_logs', [
            'event' => NotificationLog::EVENT_PPDB_ACCEPTED,
            'channel' => NotificationLog::CHANNEL_WHATSAPP,
            'recipient_target' => '6281122334455',
            'status' => NotificationLog::STATUS_SENT,
        ]);

        $this->assertDatabaseHas('notification_logs', [
            'event' => NotificationLog::EVENT_PPDB_ACCEPTED,
            'channel' => NotificationLog::CHANNEL_EMAIL,
            'recipient_target' => 'siti.ppdb@example.com',
            'status' => NotificationLog::STATUS_SENT,
        ]);
    }

    public function test_invoice_reminder_command_sends_once_and_prevents_duplicates(): void
    {
        Mail::fake();

        [, $siswa] = $this->createStudentWithContacts();

        Tagihan::create([
            'siswa_id' => $siswa->id,
            'jenis_biaya' => 'SPP Agustus 2026',
            'tahun' => 2026,
            'bulan' => 8,
            'nominal' => 300000,
            'jatuh_tempo' => today()->addDays(2),
            'status' => 'Belum Lunas',
        ]);

        // Jalankan pertama kali -> harus mengirim WA + Email (2 log)
        $this->artisan('notifications:send-invoice-reminders', ['--days' => 3])
            ->assertExitCode(0);

        $this->assertSame(2, NotificationLog::where('event', NotificationLog::EVENT_INVOICE_REMINDER)->count());

        // Jalankan kedua kali -> tidak boleh duplikat dalam 7 hari
        $this->artisan('notifications:send-invoice-reminders', ['--days' => 3])
            ->assertExitCode(0);

        $this->assertSame(2, NotificationLog::where('event', NotificationLog::EVENT_INVOICE_REMINDER)->count());
    }

    public function test_admin_can_configure_gateway_and_send_test_notification(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole($this->role('super_admin'));

        $this->actingAs($admin)->get(route('admin.notifications.index'))->assertOk();

        Livewire::actingAs($admin)
            ->test(NotificationGatewayIndex::class)
            ->set('notif_wa_enabled', true)
            ->set('notif_wa_driver', 'log')
            ->set('notif_event_ppdb_accepted', false)
            ->call('saveSettings')
            ->assertHasNoErrors();

        $this->assertFalse(app(NotificationConfig::class)->isEventEnabled(NotificationLog::EVENT_PPDB_ACCEPTED));

        Livewire::actingAs($admin)
            ->test(NotificationGatewayIndex::class)
            ->set('testChannel', 'whatsapp')
            ->set('testTarget', '081299887766')
            ->call('sendTest')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('notification_logs', [
            'event' => NotificationLog::EVENT_TEST,
            'channel' => NotificationLog::CHANNEL_WHATSAPP,
            'recipient_target' => '6281299887766',
            'status' => NotificationLog::STATUS_SENT,
        ]);
    }
}

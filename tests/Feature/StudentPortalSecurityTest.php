<?php

namespace Tests\Feature;

use App\Livewire\Student\StudentPaymentIndex;
use App\Models\Kelas;
use App\Models\PaymentSubmission;
use App\Models\Rapor;
use App\Models\Siswa;
use App\Models\Tagihan;
use App\Models\TahunAjaran;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StudentPortalSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function role(string $name): Role
    {
        return Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    private function createStudent(string $jenjang = 'SMA'): array
    {
        $unit = Unit::firstOrCreate(
            ['kode' => $jenjang],
            ['nama' => 'Sekolah ' . $jenjang, 'urutan' => 1, 'tingkat_awal' => 10, 'tingkat_akhir' => 12, 'is_active' => true]
        );

        $user = User::factory()->create(['is_active' => true, 'unit_id' => $unit->id]);
        $user->assignRole($this->role('siswa'));

        $siswa = Siswa::create([
            'user_id' => $user->id,
            'unit_id' => $unit->id,
            'nisn' => 'NISN' . str_pad((string) $user->id, 6, '0', STR_PAD_LEFT),
            'nis' => 'NIS' . str_pad((string) $user->id, 6, '0', STR_PAD_LEFT),
            'jenjang' => $jenjang,
            'status' => 'Aktif',
        ]);

        return [$user, $siswa, $unit];
    }

    public function test_student_can_download_locked_rapor_but_forbidden_when_unlocked(): void
    {
        [$studentUser, $siswa, $unit] = $this->createStudent();
        $ta = TahunAjaran::create([
            'tahun' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);
        $kelas = Kelas::create([
            'unit_id' => $unit->id,
            'nama_kelas' => 'X-1',
            'tingkat' => 10,
            'jenjang' => 'SMA',
        ]);

        // 1. Rapor berstatus UNLOCKED
        $unlockedRapor = Rapor::create([
            'siswa_id' => $siswa->id,
            'tahun_ajaran_id' => $ta->id,
            'kelas_id' => $kelas->id,
            'is_locked' => false,
        ]);

        $response = $this->actingAs($studentUser)->get(route('siswa.e-rapor.unduh', ['ta' => $ta->id]));
        $response->assertStatus(403);

        // 2. Kunci Rapor (LOCKED)
        $unlockedRapor->update(['is_locked' => true]);

        $responseLocked = $this->actingAs($studentUser)->get(route('siswa.e-rapor.unduh', ['ta' => $ta->id]));
        $responseLocked->assertOk();
        $responseLocked->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_student_cannot_download_other_student_rapor(): void
    {
        [$studentUser1, $siswa1, $unit] = $this->createStudent();
        [$studentUser2, $siswa2] = $this->createStudent();

        $ta = TahunAjaran::create([
            'tahun' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);
        $kelas = Kelas::create([
            'unit_id' => $unit->id,
            'nama_kelas' => 'X-A',
            'tingkat' => 10,
            'jenjang' => 'SMA',
        ]);

        Rapor::create([
            'siswa_id' => $siswa1->id,
            'tahun_ajaran_id' => $ta->id,
            'kelas_id' => $kelas->id,
            'is_locked' => true,
        ]);

        // Siswa 2 tidak boleh mengakses cetak untuk siswa 1
        $response = $this->actingAs($studentUser2)->get(route('admin.kbm.e-rapor.cetak', [
            'siswa_id' => $siswa1->id,
            'ta' => $ta->id,
        ]));

        $response->assertStatus(403);
    }

    public function test_payment_proof_upload_rate_limiter_blocks_abuse(): void
    {
        Storage::fake('local');
        [$studentUser, $siswa] = $this->createStudent();

        $tagihan = Tagihan::create([
            'siswa_id' => $siswa->id,
            'jenis_biaya' => 'SPP',
            'tahun' => 2026,
            'bulan' => 7,
            'nominal' => 300000,
            'jatuh_tempo' => today()->addDays(7),
            'status' => 'Belum Lunas',
        ]);

        $throttleKey = 'student-payment-upload:' . $studentUser->id;
        RateLimiter::clear($throttleKey);

        // Simulasikan 5x hit pada rate limiter
        for ($i = 0; $i < 5; $i++) {
            RateLimiter::hit($throttleKey, 900);
        }

        // Livewire submit ke-6 harus gagal karena rate limited
        Livewire::actingAs($studentUser)
            ->test(StudentPaymentIndex::class)
            ->set('tagihanId', $tagihan->id)
            ->set('nominal', 300000)
            ->set('tanggalTransfer', today()->toDateString())
            ->set('metode', 'Transfer Bank')
            ->set('bukti', UploadedFile::fake()->create('struk.jpg', 200, 'image/jpeg'))
            ->call('submit')
            ->assertHasErrors(['bukti']);

        $this->assertDatabaseCount('payment_submissions', 0);
    }

    public function test_payment_proof_rejects_suspicious_double_extensions(): void
    {
        Storage::fake('local');
        [$studentUser, $siswa] = $this->createStudent();

        $tagihan = Tagihan::create([
            'siswa_id' => $siswa->id,
            'jenis_biaya' => 'SPP',
            'tahun' => 2026,
            'bulan' => 8,
            'nominal' => 300000,
            'jatuh_tempo' => today()->addDays(7),
            'status' => 'Belum Lunas',
        ]);

        $throttleKey = 'student-payment-upload:' . $studentUser->id;
        RateLimiter::clear($throttleKey);

        Livewire::actingAs($studentUser)
            ->test(StudentPaymentIndex::class)
            ->set('tagihanId', $tagihan->id)
            ->set('nominal', 300000)
            ->set('tanggalTransfer', today()->toDateString())
            ->set('metode', 'Transfer Bank')
            ->set('bukti', UploadedFile::fake()->create('malicious.php.jpg', 100, 'image/jpeg'))
            ->call('submit')
            ->assertHasErrors(['bukti']);

        $this->assertDatabaseCount('payment_submissions', 0);
    }
}

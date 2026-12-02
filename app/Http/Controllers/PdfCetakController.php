<?php

namespace App\Http\Controllers;

use App\Models\Rapor;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class PdfCetakController extends Controller
{
    public function cetak(Request $request, $siswa_id)
    {
        $taId = $request->query('ta');
        if (! $taId) {
            abort(404, 'Tahun Ajaran tidak spesifik.');
        }

        $siswa = Siswa::with(['user', 'kelas.wali_kelas.user', 'unit'])->findOrFail($siswa_id);
        $rapor = Rapor::where('siswa_id', $siswa_id)
            ->where('tahun_ajaran_id', $taId)
            ->with('kelas.wali_kelas.user')
            ->first();

        $user = auth()->user();
        if ($user && ! $user->can('downloadRapor', [$siswa, $rapor])) {
            abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk mengunduh e-Rapor ini.');
        }

        return $this->generateRaporPdf($siswa, (int) $taId, $rapor);
    }

    public function cetakSiswa(Request $request)
    {
        $user = auth()->user();
        $siswa = $user?->siswa;
        if (! $siswa) {
            abort(403, 'Akun ini tidak terhubung dengan profil siswa.');
        }

        $taId = $request->query('ta') ?: TahunAjaran::where('is_active', true)->value('id');
        if (! $taId) {
            abort(404, 'Tahun Ajaran tidak ditemukan.');
        }

        $siswa->loadMissing(['user', 'kelas.wali_kelas.user', 'unit']);
        $rapor = Rapor::where('siswa_id', $siswa->id)
            ->where('tahun_ajaran_id', $taId)
            ->with('kelas.wali_kelas.user')
            ->first();

        if (! $user->can('downloadRapor', [$siswa, $rapor])) {
            abort(403, 'e-Rapor belum dapat diunduh karena masih dalam proses rekapitulasi/belum dikunci oleh sekolah.');
        }

        return $this->generateRaporPdf($siswa, (int) $taId, $rapor);
    }

    private function generateRaporPdf(Siswa $siswa, int $taId, ?Rapor $rapor)
    {
        $ta = TahunAjaran::findOrFail($taId);

        $rombelRapor = $siswa->rombelPadaTahunAjaran($taId);
        $kelasRapor = $rapor?->kelas ?? $rombelRapor?->kelas ?? $siswa->kelas;
        if ($kelasRapor) {
            $kelasRapor->loadMissing('wali_kelas.user');
            if ($rombelRapor?->waliKelas) {
                $rombelRapor->waliKelas->loadMissing('user');
                $kelasRapor->setRelation('wali_kelas', $rombelRapor->waliKelas);
            }
            $siswa->setRelation('kelas', $kelasRapor);
        }

        // Load Nilai dari Siswa
        $nilais = $siswa->nilais()->with('mapel')->where('tahun_ajaran_id', $taId)->get();
        $siswa->setRelation('nilais', $nilais);
        if ($rapor) {
            $rapor->setRelation('siswa', $siswa);
        }

        // QR Code Generator (Base64 agar bisa dirender oleh DomPDF)
        $urlValidasi = url('/rapor/validasi/' . ($rapor ? $rapor->id : 'preview'));
        if (class_exists(QrCode::class)) {
            $qrCodeBase64 = base64_encode(QrCode::format('svg')->size(100)->generate($urlValidasi));
        } else {
            $qrCodeBase64 = base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100"><rect width="100" height="100" fill="#f8fafc" stroke="#cbd5e1" stroke-width="2"/><text x="50" y="52" font-family="sans-serif" font-size="9" text-anchor="middle" font-weight="bold" fill="#64748b">E-RAPOR VALID</text><text x="50" y="65" font-family="sans-serif" font-size="7" text-anchor="middle" fill="#94a3b8">KEMDIKBUD</text></svg>');
        }

        // Peringkat Kolektif
        $peringkat = '-';
        if ($rapor && $rapor->rata_rata_nilai > 0) {
            $semuaRapor = Rapor::where('kelas_id', $rapor->kelas_id)
                ->where('tahun_ajaran_id', $taId)
                ->with(['siswa.nilais' => fn ($query) => $query->where('tahun_ajaran_id', $taId)->with('mapel')])
                ->get();

            $rankings = [];
            foreach ($semuaRapor as $rp) {
                $rankings[$rp->siswa_id] = $rp->rata_rata_nilai;
            }
            arsort($rankings);
            $r = 1;
            foreach ($rankings as $sId => $avg) {
                if ($sId == $siswa->id) {
                    $peringkat = $r;
                    break;
                }
                $r++;
            }
        }

        // Tembak Data ke View PDF Baru
        $unit = $siswa->unit;
        $pdf = Pdf::loadView('rapor-pdf', compact(
            'siswa', 'ta', 'rapor', 'nilais', 'qrCodeBase64', 'peringkat', 'unit'
        ))->setPaper('A4', 'portrait');

        $tahunAman = str_replace(['/', '\\'], '-', $ta->tahun);
        $fileName = 'Rapor_' . str_replace(' ', '_', $siswa->user->name) . '_' . $tahunAman . '.pdf';

        return $pdf->stream($fileName);
    }
    public function cetakTemplateAbsen($kelasId, $bulan, $tahun)
    {
        $user = auth()->user();
        if ($user && $user->hasRole('guru') && ! $user->isAnyAdmin()) {
            $tahunAjaranId = TahunAjaran::forDate(\Carbon\Carbon::createFromDate($tahun, $bulan, 1))?->id;
            $isWali = false;
            if ($user->guru) {
                $isWali = \App\Models\Rombel::where('wali_kelas_id', $user->guru->id)
                    ->where('kelas_id', $kelasId)
                    ->when($tahunAjaranId, fn ($query) => $query->where('tahun_ajaran_id', $tahunAjaranId))
                    ->exists();
            }
            if (! $isWali) {
                abort(403, 'Akses ditolak: Anda hanya dapat mengunduh format absensi untuk kelas perwalian Anda.');
            }
        }

        $kelas = \App\Models\Kelas::with(['wali_kelas.user', 'unit'])->findOrFail($kelasId);
        \App\Support\UnitContext::authorizeUnit($user, $kelas->unit_id);
        $tahunAjaranId = TahunAjaran::forDate(\Carbon\Carbon::createFromDate($tahun, $bulan, 1))?->id;
        $rombel = \App\Models\Rombel::with('waliKelas.user')
            ->where('kelas_id', $kelasId)
            ->when($tahunAjaranId, fn ($query) => $query->where('tahun_ajaran_id', $tahunAjaranId))
            ->first();
        if ($rombel?->waliKelas) {
            $kelas->setRelation('wali_kelas', $rombel->waliKelas);
        }
        $siswas = \App\Models\Siswa::with('user')
            ->inKelasPadaTahunAjaran($kelasId, $tahunAjaranId)
            ->get()
            ->sortBy('user.name')
            ->values();

        $kalender = [];
        $daysInMonth = \Carbon\Carbon::createFromDate($tahun, $bulan, 1)->daysInMonth;
        $liburMap = \App\Models\KalenderAkademik::getMapHariLiburBulan($tahun, $bulan);
        
        for ($i = 1; $i <= $daysInMonth; $i++) {
            $dateObj = \Carbon\Carbon::createFromDate($tahun, $bulan, $i);
            $dateStr = $dateObj->format('Y-m-d');
            $kalender[$i] = [
                'tanggal' => $dateStr,
                'is_libur' => isset($liburMap[$dateStr]),
                'is_minggu' => $dateObj->isSunday(),
            ];
        }

        // Nama Bulan Bahasa Indonesia
        $namaBulanList = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $namaBulan = $namaBulanList[(int)$bulan] ?? 'Bulan';

        $pdf = Pdf::loadView('template-absen-pdf', compact(
            'kelas', 'siswas', 'kalender', 'namaBulan', 'tahun', 'daysInMonth', 'bulan'
        ))->setPaper('legal', 'landscape');

        $fileName = 'Template_Absen_' . str_replace(' ', '_', $kelas->nama_kelas) . '_' . $namaBulan . '_' . $tahun . '.pdf';
        
        return $pdf->stream($fileName);
    }
}

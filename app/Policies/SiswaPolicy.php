<?php

namespace App\Policies;

use App\Models\Rapor;
use App\Models\Rombel;
use App\Models\Siswa;
use App\Models\User;
use App\Support\UnitContext;

class SiswaPolicy
{
    /**
     * Siswa atau staf dapat melihat data profil/detail siswa.
     */
    public function view(User $user, Siswa $siswa): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->isUnitAdmin()) {
            return UnitContext::canAccessUnit($user, $siswa->unit_id);
        }

        if ($user->hasRole('guru')) {
            if (! UnitContext::canAccessUnit($user, $siswa->unit_id)) {
                return false;
            }

            return true;
        }

        return (int) $user->siswa?->id === (int) $siswa->id;
    }

    /**
     * Otorisasi melihat rekap akademik, jadwal, dan nilai siswa.
     */
    public function viewAcademic(User $user, Siswa $siswa): bool
    {
        return $this->view($user, $siswa);
    }

    /**
     * Otorisasi melihat histori dan daftar tagihan pembayaran siswa.
     */
    public function viewPayment(User $user, Siswa $siswa): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->isUnitAdmin()) {
            return UnitContext::canAccessUnit($user, $siswa->unit_id);
        }

        return (int) $user->siswa?->id === (int) $siswa->id;
    }

    /**
     * Otorisasi mengunduh berkas e-Rapor resmi PDF.
     * Siswa HANYA boleh mengunduh jika rapor berstatus is_locked = true.
     */
    public function downloadRapor(User $user, Siswa $siswa, ?Rapor $rapor = null): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->isUnitAdmin()) {
            return UnitContext::canAccessUnit($user, $siswa->unit_id);
        }

        if ($user->hasRole('guru') && $user->guru) {
            if (! UnitContext::canAccessUnit($user, $siswa->unit_id)) {
                return false;
            }

            if (! $rapor) {
                return true;
            }

            return Rombel::where('wali_kelas_id', $user->guru->id)
                ->where('tahun_ajaran_id', $rapor->tahun_ajaran_id)
                ->whereHas('anggotaRombels', fn ($q) => $q->where('siswa_id', $siswa->id))
                ->exists();
        }

        // Akses Siswa: Wajib akun siswa yang bersangkutan DAN rapor sudah berstatus locked
        if ((int) $user->siswa?->id === (int) $siswa->id) {
            if ($rapor === null) {
                return true;
            }

            return (bool) $rapor->is_locked;
        }

        return false;
    }

    /**
     * Otorisasi mengunggah bukti pembayaran untuk tagihan siswa.
     */
    public function uploadPaymentProof(User $user, Siswa $siswa): bool
    {
        return (int) $user->siswa?->id === (int) $siswa->id;
    }
}

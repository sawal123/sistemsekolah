<?php

namespace App\Policies;

use App\Models\PaymentSubmission;
use App\Models\User;
use App\Support\UnitContext;

class PaymentSubmissionPolicy
{
    /**
     * Otorisasi melihat berkas bukti transfer atau detail submission.
     */
    public function view(User $user, PaymentSubmission $submission): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->isUnitAdmin()) {
            return UnitContext::canAccessUnit($user, $submission->siswa?->unit_id);
        }

        return (int) $submission->submitted_by === (int) $user->id
            || (int) $user->siswa?->id === (int) $submission->siswa_id;
    }

    /**
     * Otorisasi membatalkan pengajuan (hanya pemilik dan jika masih pending).
     */
    public function cancel(User $user, PaymentSubmission $submission): bool
    {
        if ($submission->status !== PaymentSubmission::PENDING) {
            return false;
        }

        return (int) $submission->submitted_by === (int) $user->id
            || (int) $user->siswa?->id === (int) $submission->siswa_id;
    }

    /**
     * Otorisasi menyetujui atau menolak (hanya admin dengan otorisasi unit).
     */
    public function review(User $user, PaymentSubmission $submission): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->isUnitAdmin()) {
            return UnitContext::canAccessUnit($user, $submission->siswa?->unit_id);
        }

        return false;
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\PaymentSubmission;
use Illuminate\Support\Facades\Storage;

class PaymentSubmissionProofController extends Controller
{
    public function show(PaymentSubmission $submission)
    {
        $this->authorize('view', $submission);

        abort_unless(Storage::disk('local')->exists($submission->bukti_path), 404);

        return Storage::disk('local')->response($submission->bukti_path, basename($submission->bukti_path), [
            'Content-Disposition' => 'inline; filename="bukti-pembayaran"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

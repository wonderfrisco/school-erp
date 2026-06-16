<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Transcript;
use Illuminate\Support\Facades\Storage;

class PublicDocumentController extends Controller
{
    /**
     * Serve a transcript PDF publicly via its unique token.
     * No authentication required — the UUID token is the credential.
     */
    public function transcript(string $token)
    {
        $transcript = Transcript::where('unique_token', $token)->first();

        abort_if(!$transcript,              404, 'Transcript not found.');
        abort_if($transcript->trashed(),    410, 'This transcript has been revoked.');
        abort_if(!$transcript->file_path || !Storage::exists($transcript->file_path),
                                            404, 'Transcript PDF not yet generated.');

        $filename = $transcript->student?->index_number
            ? "{$transcript->student->index_number}_transcript.pdf"
            : "transcript.pdf";

        return response(Storage::get($transcript->file_path), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
            'Cache-Control'       => 'public, max-age=3600',
        ]);
    }

    /**
     * Serve a certificate PDF publicly via its unique token.
     */
    public function certificate(string $token)
    {
        $certificate = Certificate::where('unique_token', $token)->first();

        abort_if(!$certificate,             404, 'Certificate not found.');
        abort_if($certificate->trashed(),   410, 'This certificate has been revoked.');
        abort_if(!$certificate->file_path || !Storage::exists($certificate->file_path),
                                            404, 'Certificate PDF not yet generated.');

        $filename = $certificate->student?->index_number
            ? "{$certificate->student->index_number}_certificate.pdf"
            : "certificate.pdf";

        return response(Storage::get($certificate->file_path), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
            'Cache-Control'       => 'public, max-age=3600',
        ]);
    }
}

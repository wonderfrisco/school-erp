<?php
namespace App\Services;

use App\Models\Letter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class LetterPdfService
{
    /**
     * Generate an outbound reply PDF for the given letter.
     * Stores in private disk, updates letter.reply_pdf_path, returns the path.
     */
    public function generate(Letter $letter): string
    {
        $school = $letter->school;

        $pdf = Pdf::loadView('admin.letters.reply-pdf', compact('letter', 'school'))
                  ->setPaper('A4', 'portrait');

        // Render HTML → PDF so the canvas is available
        $pdf->render();

        $this->addWatermark($pdf->getDomPDF(), $school);

        $path = "letters/{$letter->school_id}/{$letter->id}/reply-{$letter->reference_number}.pdf";

        Storage::disk('private')->put($path, $pdf->output());

        $letter->update(['reply_pdf_path' => $path]);

        return $path;
    }

    private function addWatermark(\Dompdf\Dompdf $dompdf, \App\Models\School $school): void
    {
        if (!$school->logo_path || !file_exists($school->logo_path)) {
            return;
        }

        $canvas = $dompdf->getCanvas();
        $w      = $canvas->get_width();
        $h      = $canvas->get_height();

        $imgW = 280;
        $imgH = 280;
        $imgX = ($w - $imgW) / 2;
        $imgY = ($h - $imgH) / 2;

        $canvas->set_opacity(0.07, 'Normal');
        $canvas->image($school->logo_path, $imgX, $imgY, $imgW, $imgH);
        $canvas->set_opacity(1.0, 'Normal');
    }

    public function getTemporaryUrl(Letter $letter): ?string
    {
        if (!$letter->reply_pdf_path) return null;
        $ttl = config('filesystems.signed_url_ttl', 30);
        return \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'admin.letters.reply-pdf.download',
            now()->addMinutes($ttl),
            ['letter' => $letter->id]
        );
    }
}

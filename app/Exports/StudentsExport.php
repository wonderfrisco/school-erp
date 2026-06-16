<?php
namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StudentsExport implements FromCollection, WithHeadings, WithTitle, WithStyles, WithColumnWidths, WithCustomStartCell, WithEvents
{
    public function __construct(
        private Collection $students,
        private string $mode = 'slim',
        private string $schoolName = ''
    ) {}

    // Start collection + headings from row 3 (row 1 = school name, row 2 = blank gap)
    public function startCell(): string { return 'A3'; }

    public function collection(): Collection
    {
        return $this->mode === 'full' ? $this->fullRows() : $this->slimRows();
    }

    public function headings(): array
    {
        return $this->mode === 'full' ? $this->fullHeadings() : $this->slimHeadings();
    }

    // ── Slim ──────────────────────────────────────────────────────────────
    private function slimHeadings(): array
    {
        return ['S/N', 'Index Number', 'Name', 'Gender', 'Programme', 'Status', 'Basic School', 'Aggregate', 'Raw Score', 'Parent Contact'];
    }

    private function slimRows(): Collection
    {
        return $this->students->values()->map(fn($s, $i) => [
            $i + 1,
            $s->index_number,
            $s->full_name,
            ucfirst($s->gender),
            $s->program?->name ?? '',
            ucwords(str_replace('_', ' ', $s->admission_status ?? '')),
            $s->basic_school ?? '',
            $s->aggregate ?? '',
            $s->raw_score ?? '',
            optional($s->guardians->first())->phone_number ?? $s->contact ?? '',
        ]);
    }

    // ── Full (all admitted) ───────────────────────────────────────────────
    private function fullHeadings(): array
    {
        return [
            'S/N', 'Index Number', 'Full Name', 'Gender', 'Programme', 'Class', 'House',
            'Day/Boarding', 'Date of Birth', 'Place of Birth', 'Hometown', 'Nationality',
            'Religion', 'Contact', 'Email', 'Aggregate', 'Raw Score', 'Basic School',
            'P1 Name', 'P1 Relationship', 'P1 Phone', 'P1 Email', 'P1 Occupation', 'P1 Hometown',
            'P2 Name', 'P2 Relationship', 'P2 Phone', 'P2 Email', 'P2 Occupation', 'P2 Hometown',
        ];
    }

    private function fullRows(): Collection
    {
        return $this->students->values()->map(function ($s, $i) {
            $p1 = $s->guardians->where('priority', 'primary')->first() ?? $s->guardians->get(0);
            $p2 = $s->guardians->where('priority', 'secondary')->first() ?? $s->guardians->get(1);

            return [
                $i + 1,
                $s->index_number,
                $s->full_name,
                ucfirst($s->gender),
                $s->program?->name ?? '',
                $s->class?->name ?? '',
                $s->house?->name ?? '',
                ucfirst($s->status ?? ''),
                $s->date_of_birth?->format('d/m/Y') ?? '',
                $s->place_of_birth ?? '',
                $s->hometown ?? '',
                $s->nationality ?? '',
                $s->religion ?? '',
                $s->contact ?? '',
                $s->email ?? '',
                $s->aggregate ?? '',
                $s->raw_score ?? '',
                $s->basic_school ?? '',
                $p1?->name ?? '',
                $p1?->relationship ?? '',
                $p1?->phone_number ?? '',
                $p1?->email ?? '',
                $p1?->occupation ?? '',
                $p1?->hometown ?? '',
                $p2?->name ?? '',
                $p2?->relationship ?? '',
                $p2?->phone_number ?? '',
                $p2?->email ?? '',
                $p2?->occupation ?? '',
                $p2?->hometown ?? '',
            ];
        });
    }

    // ── AfterSheet: write school name at A1, merge across all columns ─────
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet   = $event->sheet->getDelegate();
                $lastCol = $this->mode === 'full' ? 'AD' : 'J';

                $sheet->setCellValue('A1', $this->schoolName);
                $sheet->mergeCells("A1:{$lastCol}1");
                $sheet->getStyle('A1')->applyFromArray([
                    'font'      => ['bold' => true, 'size' => 14],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                    ],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(24);

                // Style the heading row (row 2 — Maatwebsite writes headings one row above startCell)
                $sheet->getStyle("A2:{$lastCol}2")->applyFromArray([
                    'font'      => ['bold' => true, 'size' => 10],
                    'fill'      => ['fillType' => 'solid', 'startColor' => ['rgb' => 'F3F4F6']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
            },
        ];
    }

    public function title(): string
    {
        return $this->mode === 'full' ? 'Admitted Students' : 'Students';
    }

    public function styles(Worksheet $sheet): array
    {
        return [];
    }

    public function columnWidths(): array
    {
        if ($this->mode === 'slim') {
            return ['A'=>6,'B'=>16,'C'=>28,'D'=>10,'E'=>20,'F'=>20,'G'=>28,'H'=>12,'I'=>12,'J'=>18];
        }

        return [
            'A'=>6,  'B'=>16, 'C'=>28, 'D'=>10, 'E'=>20,
            'F'=>16, 'G'=>16, 'H'=>14, 'I'=>14, 'J'=>18,
            'K'=>18, 'L'=>14, 'M'=>14, 'N'=>16, 'O'=>24,
            'P'=>12, 'Q'=>12, 'R'=>28,
            'S'=>24, 'T'=>16, 'U'=>16, 'V'=>24, 'W'=>18, 'X'=>18,
            'Y'=>24, 'Z'=>16,'AA'=>16,'AB'=>24,'AC'=>18,'AD'=>18,
        ];
    }
}

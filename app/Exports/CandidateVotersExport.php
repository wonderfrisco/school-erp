<?php

namespace App\Exports;

use App\Models\VoteCandidate;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CandidateVotersExport implements FromArray, WithEvents, WithTitle
{
    // Sheet layout matches ProtocolImportTemplate:
    //   Row 1 — School name banner (amber)
    //   Row 2 — Subtitle strip
    //   Row 3 — Spacer
    //   Row 4 — Column headers (dark row)
    //   Row 5+ — Voter data rows

    private const DATA_START = 5;
    private const COLS       = ['A','B','C','D','E'];
    private const LAST_COL   = 'E';

    // Emerald palette (matches election theme)
    private const COLOR_BANNER_BG  = '059669';
    private const COLOR_STRIP_BG   = 'D1FAE5';
    private const COLOR_STRIP_TEXT = '065F46';
    private const COLOR_HEADER_BG  = '1F2937';
    private const COLOR_BORDER     = '10B981';
    private const COLOR_ROW_ALT    = 'F0FDF4';
    private const COLOR_MUTED      = '9CA3AF';

    private const COLUMNS = [
        ['label' => 'S/N',          'width' => 6],
        ['label' => 'Full Name',    'width' => 34],
        ['label' => 'Index Number', 'width' => 22],
        ['label' => 'Class',        'width' => 20],
        ['label' => 'Voted At',     'width' => 22],
    ];

    public function __construct(private readonly VoteCandidate $candidate) {}

    public function array(): array { return []; }

    public function title(): string { return 'Voters'; }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $rows  = $this->fetchRows();
                $this->buildHeader($sheet);
                $this->buildDataRows($sheet, $rows);
            },
        ];
    }

    private function fetchRows(): array
    {
        return DB::table('vote_results')
            ->where('vote_candidate_id', $this->candidate->id)
            ->join('users', 'vote_results.voter_id', '=', 'users.id')
            ->leftJoin('students', 'users.id', '=', 'students.user_id')
            ->leftJoin('classes', 'students.class_id', '=', 'classes.id')
            ->select('users.name', 'students.index_number', 'classes.name as class_name', 'vote_results.voted_at')
            ->orderBy('classes.name')
            ->orderBy('users.name')
            ->get()
            ->all();
    }

    private function buildHeader(Worksheet $sheet): void
    {
        $sheet->setShowGridlines(false);
        $lastCol  = self::LAST_COL;
        $position = $this->candidate->position;
        $vote     = $position?->vote;

        // Row 1 — school name banner
        $school = current_school();
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', strtoupper($school?->name ?? 'SCHOOL NAME'));
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => 'solid', 'startColor' => ['rgb' => self::COLOR_BANNER_BG]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER,
                            'vertical'   => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(34);

        // Row 2 — subtitle
        $sheet->mergeCells("A2:{$lastCol}2");
        $subtitle = 'Voter List — ' . ($this->candidate->student?->full_name ?? 'Candidate')
                  . '     |     ' . ($position?->name ?? '')
                  . ($vote ? '     |     ' . $vote->name : '');
        $sheet->setCellValue('A2', $subtitle);
        $sheet->getStyle('A2')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 10, 'color' => ['rgb' => self::COLOR_STRIP_TEXT]],
            'fill'      => ['fillType' => 'solid', 'startColor' => ['rgb' => self::COLOR_STRIP_BG]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER,
                            'vertical'   => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(22);

        // Row 3 — spacer
        $sheet->getRowDimension(3)->setRowHeight(8);

        // Row 4 — column headers
        foreach (self::COLUMNS as $i => $col) {
            $sheet->setCellValue(self::COLS[$i] . '4', $col['label']);
        }
        $sheet->getStyle("A4:{$lastCol}4")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 9, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => 'solid', 'startColor' => ['rgb' => self::COLOR_HEADER_BG]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER,
                            'vertical'   => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(22);

        // Freeze header row
        $sheet->freezePane('B' . self::DATA_START);

        // Column widths
        foreach (self::COLUMNS as $i => $col) {
            $sheet->getColumnDimension(self::COLS[$i])->setWidth($col['width']);
        }
    }

    private function buildDataRows(Worksheet $sheet, array $rows): void
    {
        $lastRow = self::DATA_START + count($rows) - 1;
        $lastCol = self::LAST_COL;

        foreach ($rows as $i => $row) {
            $r = self::DATA_START + $i;

            // S/N
            $sheet->setCellValue("A{$r}", $i + 1);
            $sheet->getStyle("A{$r}")->applyFromArray([
                'font'      => ['color' => ['rgb' => self::COLOR_MUTED], 'size' => 9],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);

            $sheet->setCellValue("B{$r}", $row->name);
            $sheet->setCellValue("C{$r}", $row->index_number ?? '');
            $sheet->setCellValue("D{$r}", $row->class_name ?? '');
            $sheet->setCellValue("E{$r}", $row->voted_at
                ? \Carbon\Carbon::parse($row->voted_at)->format('d M Y H:i')
                : '');

            // Muted index number
            $sheet->getStyle("C{$r}")->getFont()->setColor(new Color(self::COLOR_MUTED));

            // Center S/N and Voted At
            $sheet->getStyle("A{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            // Alternate row tint
            if ($i % 2 === 1) {
                $sheet->getStyle("A{$r}:{$lastCol}{$r}")->applyFromArray([
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => self::COLOR_ROW_ALT]],
                ]);
            }

            $sheet->getRowDimension($r)->setRowHeight(18);
        }

        if (count($rows) === 0) {
            return;
        }

        // Bordered block
        $sheet->getStyle("A4:{$lastCol}{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['rgb' => 'E5E7EB'],
                ],
                'outline' => [
                    'borderStyle' => Border::BORDER_MEDIUM,
                    'color'       => ['rgb' => self::COLOR_BORDER],
                ],
            ],
        ]);
    }
}

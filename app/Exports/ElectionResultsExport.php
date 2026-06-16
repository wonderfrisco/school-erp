<?php
namespace App\Exports;

use App\Models\Vote;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;

class ElectionResultsExport implements FromArray, WithEvents, WithTitle
{
    // Sheet layout matches ProtocolImportTemplate / CandidateVotersExport:
    //   Row 1  — School name banner
    //   Row 2  — Subtitle strip (election name, status, generated date)
    //   Row 3  — Spacer
    //   Row 4  — Column headers (dark row)
    //   Row 5+ — Results, grouped per position with a section header row

    private const DATA_START = 5;
    private const COLS       = ['A', 'B', 'C', 'D', 'E', 'F'];
    private const LAST_COL   = 'F';

    // Emerald palette (matches election theme / CandidateVotersExport)
    private const COLOR_BANNER_BG  = '059669';
    private const COLOR_STRIP_BG   = 'D1FAE5';
    private const COLOR_STRIP_TEXT = '065F46';
    private const COLOR_HEADER_BG  = '1F2937';
    private const COLOR_BORDER     = '10B981';
    private const COLOR_ROW_ALT    = 'F0FDF4';
    private const COLOR_MUTED      = '9CA3AF';
    private const COLOR_SECTION_BG = '1E3A5F';
    private const COLOR_WINNER_BG  = 'FEF3C7';
    private const COLOR_WINNER_TXT = '92400E';

    private const COLUMNS = [
        ['label' => 'S/N',          'width' => 6],
        ['label' => 'Candidate',    'width' => 32],
        ['label' => 'Index Number', 'width' => 22],
        ['label' => 'Votes',        'width' => 10],
        ['label' => 'Percentage',   'width' => 14],
        ['label' => 'Result',       'width' => 18],
    ];

    private array $positions;
    private string $electionName;
    private string $statusLabel;

    public function __construct(private readonly Vote $vote)
    {
        $this->electionName = $vote->name;
        $this->statusLabel  = $vote->statusLabel();

        $this->positions = $vote->positions()
            ->with(['candidates' => fn($q) => $q->withCount('results')->with('student')])
            ->get()
            ->all();
    }

    public function array(): array { return []; }

    public function title(): string { return 'Election Results'; }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $this->buildHeader($sheet);
                $this->buildBody($sheet);
            },
        ];
    }

    // ── Rows 1–4: banner + subtitle + headers ─────────────────────────────

    private function buildHeader(Worksheet $sheet): void
    {
        $sheet->setShowGridlines(false);
        $lastCol = self::LAST_COL;
        $school  = current_school();

        // Row 1 — school name banner
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', strtoupper($school?->name ?? 'SCHOOL NAME'));
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => 'solid', 'startColor' => ['rgb' => self::COLOR_BANNER_BG]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER,
                            'vertical'   => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(34);

        // Row 2 — subtitle strip
        $sheet->mergeCells("A2:{$lastCol}2");
        $subtitle = 'Election Results — ' . $this->electionName
                  . '     |     Status: ' . $this->statusLabel
                  . '     |     Generated: ' . now()->format('d M Y H:i');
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

    // ── Rows 5+: results grouped per position ─────────────────────────────

    private function buildBody(Worksheet $sheet): void
    {
        $lastCol = self::LAST_COL;
        $r       = self::DATA_START;

        foreach ($this->positions as $position) {
            $sorted   = $position->candidates->sortByDesc('results_count')->values();
            $posTotal = $sorted->sum('results_count');

            // Section header row — position name, declaration status, total votes
            $declStatus = $position->declared_at
                ? 'Declared ' . $position->declared_at->format('d M Y H:i')
                : 'Pending Declaration';

            $sheet->mergeCells("A{$r}:{$lastCol}{$r}");
            $sheet->setCellValue("A{$r}", strtoupper($position->name) . '   —   ' . $declStatus . '   —   ' . $posTotal . ' votes cast');
            $sheet->getStyle("A{$r}")->applyFromArray([
                'font'      => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
                'fill'      => ['fillType' => 'solid', 'startColor' => ['rgb' => self::COLOR_SECTION_BG]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT,
                                'vertical'   => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getRowDimension($r)->setRowHeight(20);
            $r++;

            if ($sorted->isEmpty()) {
                $sheet->mergeCells("A{$r}:{$lastCol}{$r}");
                $sheet->setCellValue("A{$r}", 'No candidates.');
                $sheet->getStyle("A{$r}")->applyFromArray([
                    'font'      => ['italic' => true, 'size' => 9, 'color' => ['rgb' => self::COLOR_MUTED]],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
                ]);
                $sheet->getRowDimension($r)->setRowHeight(18);
                $r++;
                continue;
            }

            foreach ($sorted as $rank => $candidate) {
                $pct   = $posTotal > 0 ? round(($candidate->results_count / $posTotal) * 100, 1) : 0;
                $isWin = $position->declared_at && $position->winner_candidate_id === $candidate->id;
                $result = $isWin
                    ? 'Winner'
                    : match($rank) { 0 => '1st Runner-Up', 1 => '2nd Runner-Up', 2 => '3rd Runner-Up', default => '' };

                $sheet->setCellValue("A{$r}", $rank + 1);
                $sheet->setCellValue("B{$r}", $candidate->student?->full_name ?? 'Unknown');
                $sheet->setCellValue("C{$r}", $candidate->student?->index_number ?? '');
                $sheet->setCellValue("D{$r}", $candidate->results_count);
                $sheet->setCellValue("E{$r}", $pct . '%');
                $sheet->setCellValue("F{$r}", $result);

                $sheet->getStyle("A{$r}")->getFont()->setColor(new Color(self::COLOR_MUTED));
                $sheet->getStyle("C{$r}")->getFont()->setColor(new Color(self::COLOR_MUTED));

                foreach (['A', 'D', 'E', 'F'] as $col) {
                    $sheet->getStyle("{$col}{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                if ($isWin) {
                    $sheet->getStyle("A{$r}:{$lastCol}{$r}")->applyFromArray([
                        'font' => ['bold' => true, 'color' => ['rgb' => self::COLOR_WINNER_TXT]],
                        'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => self::COLOR_WINNER_BG]],
                    ]);
                } elseif ($rank % 2 === 1) {
                    $sheet->getStyle("A{$r}:{$lastCol}{$r}")->applyFromArray([
                        'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => self::COLOR_ROW_ALT]],
                    ]);
                }

                $sheet->getRowDimension($r)->setRowHeight(18);
                $r++;
            }
        }

        $lastRow = $r - 1;
        if ($lastRow < self::DATA_START) {
            return;
        }

        // Bordered block: header + all body rows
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

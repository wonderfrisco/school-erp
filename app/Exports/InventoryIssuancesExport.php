<?php
namespace App\Exports;

use App\Exports\Concerns\UsesThemeColors;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InventoryIssuancesExport
{
    use UsesThemeColors;

    private const COLS     = ['A','B','C','D','E','F','G','H','I'];
    private const LAST_COL = 'I';
    private const DATA_ROW = 5;

    public function __construct(
        private Collection $rows,
        private ?object    $school,
        private string     $currency,
    ) {}

    public function download(): StreamedResponse
    {
        $theme  = $this->themeColors();
        $banner = $theme['banner'];
        $light  = $theme['light'];
        $dark   = $theme['dark'];

        $ss  = new Spreadsheet();
        $ws  = $ss->getActiveSheet();
        $ws->setTitle('Issuances');

        // ── Col widths ──────────────────────────────────────────────
        foreach (['A'=>24,'B'=>26,'C'=>14,'D'=>10,'E'=>12,'F'=>18,'G'=>14,'H'=>20,'I'=>16] as $col=>$w) {
            $ws->getColumnDimension($col)->setWidth($w);
        }

        // ── Row 1 banner ────────────────────────────────────────────
        $ws->mergeCells('A1:' . self::LAST_COL . '1');
        $ws->setCellValue('A1', ($this->school?->name ?? 'School') . ' — Inventory Issuances Log');
        $ws->getRowDimension(1)->setRowHeight(28);
        $ws->getStyle('A1')->applyFromArray([
            'font' => ['bold'=>true,'color'=>['rgb'=>'FFFFFF'],'size'=>13],
            'fill' => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>$banner]],
            'alignment' => ['horizontal'=>Alignment::HORIZONTAL_CENTER,'vertical'=>Alignment::VERTICAL_CENTER],
        ]);

        // ── Row 2 subtitle ──────────────────────────────────────────
        $ws->mergeCells('A2:' . self::LAST_COL . '2');
        $ws->setCellValue('A2', 'Exported ' . now()->format('d/m/Y H:i'));
        $ws->getRowDimension(2)->setRowHeight(18);
        $ws->getStyle('A2')->applyFromArray([
            'font' => ['italic'=>true,'color'=>['rgb'=>'FFFFFF'],'size'=>9],
            'fill' => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>$dark]],
            'alignment' => ['horizontal'=>Alignment::HORIZONTAL_CENTER,'vertical'=>Alignment::VERTICAL_CENTER],
        ]);

        // ── Row 3 spacer ────────────────────────────────────────────
        $ws->getRowDimension(3)->setRowHeight(6);

        // ── Row 4 header ────────────────────────────────────────────
        $headers = ['Item','Recipient','Type','Qty Issued','Status','Date','Batch','Issued By','Est. Value (' . $this->currency . ')'];
        foreach (self::COLS as $i => $col) {
            $ws->setCellValue($col . '4', $headers[$i]);
        }
        $ws->getRowDimension(4)->setRowHeight(20);
        $ws->getStyle('A4:' . self::LAST_COL . '4')->applyFromArray([
            'font' => ['bold'=>true,'color'=>['rgb'=>'FFFFFF'],'size'=>10],
            'fill' => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>'1F2937']],
            'alignment' => ['horizontal'=>Alignment::HORIZONTAL_CENTER,'vertical'=>Alignment::VERTICAL_CENTER],
        ]);

        // ── Data rows ───────────────────────────────────────────────
        $statusColors = ['approved'=>'059669','pending'=>'D97706','rejected'=>'DC2626'];
        foreach ($this->rows as $i => $iss) {
            $row = self::DATA_ROW + $i;
            $ws->fromArray([
                $iss->item?->name ?? '—',
                $iss->recipient_name,
                ucfirst($iss->recipient_type),
                $iss->quantity_issued,
                ucfirst($iss->status),
                $iss->issued_date?->format('d/m/Y') ?? '—',
                $iss->batch?->batch_number ?? ($iss->status === 'pending' ? 'Pending' : '—'),
                $iss->issuedBy?->name ?? '—',
                $iss->estimated_value ? number_format((float) $iss->estimated_value, 2) : '—',
            ], null, 'A' . $row);

            $fill = $i % 2 === 0 ? 'FFFFFF' : $light;
            $ws->getStyle("A{$row}:" . self::LAST_COL . $row)->applyFromArray([
                'fill' => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>$fill]],
                'font' => ['size'=>9],
                'alignment' => ['vertical'=>Alignment::VERTICAL_CENTER],
            ]);
            $statusRgb = $statusColors[$iss->status] ?? '6B7280';
            $ws->getStyle("E{$row}")->getFont()->getColor()->setRGB($statusRgb);
            $ws->getStyle("E{$row}")->getFont()->setBold(true);
            $ws->getRowDimension($row)->setRowHeight(16);
        }

        // ── Borders ─────────────────────────────────────────────────
        $lastRow = self::DATA_ROW + $this->rows->count() - 1;
        if ($this->rows->count() > 0) {
            $ws->getStyle("A4:" . self::LAST_COL . $lastRow)->applyFromArray([
                'borders' => ['allBorders'=>['borderStyle'=>Border::BORDER_THIN,'color'=>['rgb'=>'E5E7EB']]],
            ]);
        }

        // ── Freeze + auto-filter ─────────────────────────────────────
        $ws->freezePane('A5');
        $ws->setAutoFilter('A4:' . self::LAST_COL . '4');

        $writer = new Xlsx($ss);
        return response()->streamDownload(function() use ($writer) { $writer->save('php://output'); }, 'issuances.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}

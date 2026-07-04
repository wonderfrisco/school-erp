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

class InventoryExpiryExport
{
    use UsesThemeColors;

    private const COLS     = ['A','B','C','D','E','F','G'];
    private const LAST_COL = 'G';
    private const DATA_ROW = 5;

    private const STATUS_COLORS = [
        'expired'  => 'DC2626',
        'critical' => 'DC2626',
        'warning'  => 'D97706',
        'ok'       => '059669',
    ];

    public function __construct(
        private Collection $batches,
        private ?object    $school,
        private string     $currency,
    ) {}

    public function download(): StreamedResponse
    {
        $theme  = $this->themeColors();

        $ss = new Spreadsheet();
        $ws = $ss->getActiveSheet()->setTitle('Expiry Report');

        foreach (['A'=>26,'B'=>18,'C'=>16,'D'=>14,'E'=>14,'F'=>16,'G'=>14] as $col => $w) {
            $ws->getColumnDimension($col)->setWidth($w);
        }

        // Row 1 banner
        $ws->mergeCells('A1:G1');
        $ws->setCellValue('A1', ($this->school?->name ?? 'School') . ' — Inventory Expiry Report');
        $ws->getRowDimension(1)->setRowHeight(28);
        $ws->getStyle('A1')->applyFromArray([
            'font'      => ['bold'=>true,'color'=>['rgb'=>'FFFFFF'],'size'=>13],
            'fill'      => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>$theme['banner']]],
            'alignment' => ['horizontal'=>Alignment::HORIZONTAL_CENTER,'vertical'=>Alignment::VERTICAL_CENTER],
        ]);

        // Row 2 subtitle
        $ws->mergeCells('A2:G2');
        $ws->setCellValue('A2', 'Generated ' . now()->format('d/m/Y H:i') . '  ·  ' . $this->batches->count() . ' batch(es)');
        $ws->getRowDimension(2)->setRowHeight(18);
        $ws->getStyle('A2')->applyFromArray([
            'font'      => ['italic'=>true,'color'=>['rgb'=>'FFFFFF'],'size'=>9],
            'fill'      => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>$theme['dark']]],
            'alignment' => ['horizontal'=>Alignment::HORIZONTAL_CENTER,'vertical'=>Alignment::VERTICAL_CENTER],
        ]);

        $ws->getRowDimension(3)->setRowHeight(6);

        // Row 4 headers
        foreach (self::COLS as $i => $col) {
            $ws->setCellValue($col . '4', ['Item','Category','Batch No.','Qty Remaining','Expiry Date','Days Left','Status'][$i]);
        }
        $ws->getRowDimension(4)->setRowHeight(20);
        $ws->getStyle('A4:G4')->applyFromArray([
            'font'      => ['bold'=>true,'color'=>['rgb'=>'FFFFFF'],'size'=>10],
            'fill'      => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>'1F2937']],
            'alignment' => ['horizontal'=>Alignment::HORIZONTAL_CENTER,'vertical'=>Alignment::VERTICAL_CENTER],
        ]);

        foreach ($this->batches as $i => $b) {
            $row = self::DATA_ROW + $i;
            $ws->fromArray([
                $b->item?->name ?? '—',
                $b->item?->category?->name ?? '—',
                $b->batch_number,
                $b->quantity_remaining,
                $b->expiry_date?->format('d/m/Y') ?? '—',
                $b->days_left <= 0 ? 'Expired ' . abs($b->days_left) . 'd ago' : $b->days_left . 'd left',
                ucfirst($b->status),
            ], null, 'A' . $row);

            $fill = $i % 2 === 0 ? 'FFFFFF' : $theme['light'];
            $ws->getStyle("A{$row}:G{$row}")->applyFromArray([
                'fill'      => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>$fill]],
                'font'      => ['size'=>9],
                'alignment' => ['vertical'=>Alignment::VERTICAL_CENTER],
            ]);
            $rgb = self::STATUS_COLORS[$b->status] ?? '6B7280';
            $ws->getStyle("G{$row}")->getFont()->setBold(true)->getColor()->setRGB($rgb);
            $ws->getStyle("F{$row}")->getFont()->getColor()->setRGB($rgb);
            $ws->getRowDimension($row)->setRowHeight(16);
        }

        $lastRow = self::DATA_ROW + $this->batches->count() - 1;
        if ($this->batches->count() > 0) {
            $ws->getStyle("A4:G{$lastRow}")->applyFromArray([
                'borders' => ['allBorders'=>['borderStyle'=>Border::BORDER_THIN,'color'=>['rgb'=>'E5E7EB']]],
            ]);
        }

        $ws->freezePane('A5');
        $ws->setAutoFilter('A4:G4');

        $writer = new Xlsx($ss);
        return response()->streamDownload(
            fn() => $writer->save('php://output'),
            'expiry-report-' . now()->format('Y-m-d') . '.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }
}

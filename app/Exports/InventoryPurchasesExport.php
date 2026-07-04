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

class InventoryPurchasesExport
{
    use UsesThemeColors;

    private const COLS     = ['A','B','C','D','E','F','G','H','I'];
    private const LAST_COL = 'I';
    private const DATA_ROW = 5;

    public function __construct(
        private Collection $batches,
        private ?object    $school,
        private string     $currency,
    ) {}

    public function download(): StreamedResponse
    {
        $theme = $this->themeColors();

        $ss = new Spreadsheet();
        $ws = $ss->getActiveSheet()->setTitle('Purchases');

        foreach (['A'=>14,'B'=>26,'C'=>18,'D'=>20,'E'=>20,'F'=>12,'G'=>12,'H'=>14,'I'=>16] as $c => $w) {
            $ws->getColumnDimension($c)->setWidth($w);
        }

        $ws->mergeCells('A1:I1');
        $ws->setCellValue('A1', ($this->school?->name ?? 'School') . ' — Inventory Purchases');
        $ws->getRowDimension(1)->setRowHeight(28);
        $ws->getStyle('A1')->applyFromArray([
            'font'      => ['bold'=>true,'color'=>['rgb'=>'FFFFFF'],'size'=>13],
            'fill'      => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>$theme['banner']]],
            'alignment' => ['horizontal'=>Alignment::HORIZONTAL_CENTER,'vertical'=>Alignment::VERTICAL_CENTER],
        ]);

        $ws->mergeCells('A2:I2');
        $total = $this->batches->sum('total_cost');
        $ws->setCellValue('A2', 'Exported ' . now()->format('d/m/Y H:i') . '  ·  ' . $this->batches->count() . ' batch(es)  ·  Total: ' . $this->currency . ' ' . number_format($total, 2));
        $ws->getRowDimension(2)->setRowHeight(18);
        $ws->getStyle('A2')->applyFromArray([
            'font'      => ['italic'=>true,'color'=>['rgb'=>'FFFFFF'],'size'=>9],
            'fill'      => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>$theme['dark']]],
            'alignment' => ['horizontal'=>Alignment::HORIZONTAL_CENTER,'vertical'=>Alignment::VERTICAL_CENTER],
        ]);

        $ws->getRowDimension(3)->setRowHeight(6);

        $headers = ['Date','Item','Category','Batch No.','Vendor / Supplier','Qty Received','Qty Left','Unit Cost (' . $this->currency . ')','Total Cost (' . $this->currency . ')'];
        foreach (self::COLS as $i => $col) {
            $ws->setCellValue($col . '4', $headers[$i]);
        }
        $ws->getRowDimension(4)->setRowHeight(20);
        $ws->getStyle('A4:I4')->applyFromArray([
            'font'      => ['bold'=>true,'color'=>['rgb'=>'FFFFFF'],'size'=>10],
            'fill'      => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>'1F2937']],
            'alignment' => ['horizontal'=>Alignment::HORIZONTAL_CENTER,'vertical'=>Alignment::VERTICAL_CENTER],
        ]);

        foreach ($this->batches as $i => $b) {
            $row = self::DATA_ROW + $i;
            $ws->fromArray([
                $b->received_date?->format('d/m/Y') ?? '—',
                $b->item?->name ?? '—',
                $b->item?->category?->name ?? '—',
                $b->batch_number,
                $b->vendor?->name ?? $b->supplier_name ?? '—',
                $b->quantity_received,
                $b->quantity_remaining,
                number_format((float)$b->unit_cost, 2),
                number_format((float)$b->total_cost, 2),
            ], null, 'A' . $row);

            $fill = $i % 2 === 0 ? 'FFFFFF' : $theme['light'];
            $ws->getStyle("A{$row}:I{$row}")->applyFromArray([
                'fill'      => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>$fill]],
                'font'      => ['size'=>9],
                'alignment' => ['vertical'=>Alignment::VERTICAL_CENTER],
            ]);
            if ((float)$b->total_cost === 0.0) {
                $ws->getStyle("I{$row}")->getFont()->getColor()->setRGB('DC2626');
            }
            $ws->getRowDimension($row)->setRowHeight(16);
        }

        // TOTAL row
        $totalRow = self::DATA_ROW + $this->batches->count();
        $ws->setCellValue("A{$totalRow}", 'TOTAL');
        $ws->setCellValue("F{$totalRow}", $this->batches->sum('quantity_received'));
        $ws->setCellValue("I{$totalRow}", number_format($total, 2));
        $ws->getStyle("A{$totalRow}:I{$totalRow}")->applyFromArray([
            'font' => ['bold'=>true,'size'=>10,'color'=>['rgb'=>'FFFFFF']],
            'fill' => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>'1F2937']],
            'alignment' => ['vertical'=>Alignment::VERTICAL_CENTER],
        ]);
        $ws->getRowDimension($totalRow)->setRowHeight(20);

        $lastRow = $totalRow;
        if ($this->batches->count() > 0) {
            $ws->getStyle("A4:I{$lastRow}")->applyFromArray([
                'borders' => ['allBorders'=>['borderStyle'=>Border::BORDER_THIN,'color'=>['rgb'=>'E5E7EB']]],
            ]);
        }

        $ws->freezePane('A5');
        $ws->setAutoFilter('A4:I4');

        $writer = new Xlsx($ss);
        return response()->streamDownload(
            fn() => $writer->save('php://output'),
            'purchases-' . now()->format('Y-m-d') . '.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }
}

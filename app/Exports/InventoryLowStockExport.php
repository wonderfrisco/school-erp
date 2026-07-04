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

class InventoryLowStockExport
{
    use UsesThemeColors;

    private const COLS     = ['A','B','C','D','E','F','G','H'];
    private const LAST_COL = 'H';
    private const DATA_ROW = 5;

    public function __construct(
        private Collection $items,
        private ?object    $school,
        private string     $currency,
    ) {}

    public function download(): StreamedResponse
    {
        $theme  = $this->themeColors();
        $banner = $theme['banner'];
        $light  = $theme['light'];
        $dark   = $theme['dark'];

        $ss = new Spreadsheet();
        $ws = $ss->getActiveSheet()->setTitle('Low Stock Report');

        foreach (['A'=>26,'B'=>18,'C'=>14,'D'=>12,'E'=>12,'F'=>14,'G'=>16,'H'=>22] as $col => $w) {
            $ws->getColumnDimension($col)->setWidth($w);
        }

        // Row 1 banner
        $ws->mergeCells('A1:H1');
        $ws->setCellValue('A1', ($this->school?->name ?? 'School') . ' — Low Stock Report');
        $ws->getRowDimension(1)->setRowHeight(28);
        $ws->getStyle('A1')->applyFromArray([
            'font'      => ['bold'=>true,'color'=>['rgb'=>'FFFFFF'],'size'=>13],
            'fill'      => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>$banner]],
            'alignment' => ['horizontal'=>Alignment::HORIZONTAL_CENTER,'vertical'=>Alignment::VERTICAL_CENTER],
        ]);

        // Row 2 subtitle
        $ws->mergeCells('A2:H2');
        $ws->setCellValue('A2', 'Generated ' . now()->format('d/m/Y H:i') . '  ·  ' . $this->items->count() . ' item(s) below reorder level');
        $ws->getRowDimension(2)->setRowHeight(18);
        $ws->getStyle('A2')->applyFromArray([
            'font'      => ['italic'=>true,'color'=>['rgb'=>'FFFFFF'],'size'=>9],
            'fill'      => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>$dark]],
            'alignment' => ['horizontal'=>Alignment::HORIZONTAL_CENTER,'vertical'=>Alignment::VERTICAL_CENTER],
        ]);

        $ws->getRowDimension(3)->setRowHeight(6);

        // Row 4 headers
        $headers = ['Item','Category','Unit','In Stock','Reorder At','Shortage','Days Left','Reorder Pending?'];
        foreach (self::COLS as $i => $col) {
            $ws->setCellValue($col . '4', $headers[$i]);
        }
        $ws->getRowDimension(4)->setRowHeight(20);
        $ws->getStyle('A4:H4')->applyFromArray([
            'font'      => ['bold'=>true,'color'=>['rgb'=>'FFFFFF'],'size'=>10],
            'fill'      => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>'1F2937']],
            'alignment' => ['horizontal'=>Alignment::HORIZONTAL_CENTER,'vertical'=>Alignment::VERTICAL_CENTER],
        ]);

        // Data
        $urgencyColors = ['critical'=>'DC2626','out'=>'DC2626','urgent'=>'D97706','low'=>'059669'];
        foreach ($this->items as $i => $item) {
            $row  = self::DATA_ROW + $i;
            $shortage = max(0, $item->reorder_level - $item->stock_remaining);
            $ws->fromArray([
                $item->name,
                $item->category?->name ?? '—',
                $item->unit_of_measurement,
                $item->stock_remaining,
                $item->reorder_level,
                $shortage,
                $item->days_out ?? ($item->daily_rate > 0 ? 'Out of stock' : 'N/A'),
                $item->pending_reorder_qty ? 'Yes (' . $item->pending_reorder_qty . ' requested)' : 'No',
            ], null, 'A' . $row);

            $fill = $i % 2 === 0 ? 'FFFFFF' : $light;
            $ws->getStyle("A{$row}:H{$row}")->applyFromArray([
                'fill'      => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>$fill]],
                'font'      => ['size'=>9],
                'alignment' => ['vertical'=>Alignment::VERTICAL_CENTER],
            ]);
            $ws->getStyle("A{$row}")->getFont()->setBold(true)->getColor()->setRGB($urgencyColors[$item->urgency] ?? '6B7280');
            $ws->getStyle("D{$row}")->getFont()->setBold(true)->getColor()->setRGB($item->stock_remaining <= 0 ? 'DC2626' : 'D97706');
            $ws->getStyle("F{$row}")->getFont()->setItalic(true)->getColor()->setRGB('D97706');
            $ws->getRowDimension($row)->setRowHeight(16);
        }

        $lastRow = self::DATA_ROW + $this->items->count() - 1;
        if ($this->items->count() > 0) {
            $ws->getStyle("A4:H{$lastRow}")->applyFromArray([
                'borders' => ['allBorders'=>['borderStyle'=>Border::BORDER_THIN,'color'=>['rgb'=>'E5E7EB']]],
            ]);
        }

        $ws->freezePane('A5');
        $ws->setAutoFilter('A4:H4');

        $writer = new Xlsx($ss);
        return response()->streamDownload(
            fn() => $writer->save('php://output'),
            'low-stock-' . now()->format('Y-m-d') . '.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }
}

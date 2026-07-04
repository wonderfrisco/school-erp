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

class InventoryBudgetExport
{
    use UsesThemeColors;

    private const COLS     = ['A','B','C','D','E','F','G'];
    private const LAST_COL = 'G';
    private const DATA_ROW = 5;

    public function __construct(
        private Collection $budgets,
        private ?object    $school,
        private string     $currency,
    ) {}

    public function download(): StreamedResponse
    {
        $theme = $this->themeColors();

        $ss = new Spreadsheet();
        $ws = $ss->getActiveSheet()->setTitle('Budget');

        foreach (['A'=>22,'B'=>14,'C'=>14,'D'=>14,'E'=>12,'F'=>12,'G'=>28] as $c => $w) {
            $ws->getColumnDimension($c)->setWidth($w);
        }

        $ws->mergeCells('A1:G1');
        $ws->setCellValue('A1', ($this->school?->name ?? 'School') . ' — Inventory Budget Report');
        $ws->getRowDimension(1)->setRowHeight(28);
        $ws->getStyle('A1')->applyFromArray([
            'font'      => ['bold'=>true,'color'=>['rgb'=>'FFFFFF'],'size'=>13],
            'fill'      => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>$theme['banner']]],
            'alignment' => ['horizontal'=>Alignment::HORIZONTAL_CENTER,'vertical'=>Alignment::VERTICAL_CENTER],
        ]);

        $ws->mergeCells('A2:G2');
        $ws->setCellValue('A2', 'Exported ' . now()->format('d/m/Y H:i') . '  ·  ' . $this->budgets->count() . ' allocation(s)');
        $ws->getRowDimension(2)->setRowHeight(18);
        $ws->getStyle('A2')->applyFromArray([
            'font'      => ['italic'=>true,'color'=>['rgb'=>'FFFFFF'],'size'=>9],
            'fill'      => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>$theme['dark']]],
            'alignment' => ['horizontal'=>Alignment::HORIZONTAL_CENTER,'vertical'=>Alignment::VERTICAL_CENTER],
        ]);

        $ws->getRowDimension(3)->setRowHeight(6);

        $headers = ['Year / Label','Period Start','Period End','Allocated (' . $this->currency . ')','Spent (' . $this->currency . ')','Remaining (' . $this->currency . ')','Notes'];
        foreach (self::COLS as $i => $col) { $ws->setCellValue($col . '4', $headers[$i]); }
        $ws->getRowDimension(4)->setRowHeight(20);
        $ws->getStyle('A4:G4')->applyFromArray([
            'font'      => ['bold'=>true,'color'=>['rgb'=>'FFFFFF'],'size'=>10],
            'fill'      => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>'1F2937']],
            'alignment' => ['horizontal'=>Alignment::HORIZONTAL_CENTER,'vertical'=>Alignment::VERTICAL_CENTER],
        ]);

        foreach ($this->budgets as $i => $b) {
            $row = self::DATA_ROW + $i;
            $pct = (float)$b->allocated_amount > 0 ? min(100, round((float)$b->_spent / (float)$b->allocated_amount * 100)) : 0;
            $ws->fromArray([
                $b->academicYear?->name ?? 'General',
                $b->_start?->format('d/m/Y') ?? '—',
                $b->_end?->format('d/m/Y') ?? '—',
                number_format((float) $b->allocated_amount, 2),
                number_format((float) $b->_spent, 2),
                number_format((float) $b->_remaining, 2),
                $b->notes ?? '',
            ], null, 'A' . $row);

            $fill = $i % 2 === 0 ? 'FFFFFF' : $theme['light'];
            $ws->getStyle("A{$row}:G{$row}")->applyFromArray([
                'fill'      => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>$fill]],
                'font'      => ['size'=>9],
                'alignment' => ['vertical'=>Alignment::VERTICAL_CENTER],
            ]);
            if ($pct >= 100) { $ws->getStyle("E{$row}")->getFont()->getBold(); $ws->getStyle("E{$row}")->getFont()->getColor()->setRGB('DC2626'); }
            $ws->getStyle("F{$row}")->getFont()->getColor()->setRGB('059669');
            $ws->getRowDimension($row)->setRowHeight(16);
        }

        // Totals row
        $totalRow = self::DATA_ROW + $this->budgets->count();
        $ws->fromArray(['TOTAL','','',
            number_format($this->budgets->sum('allocated_amount'), 2),
            number_format($this->budgets->sum('_spent'), 2),
            number_format(max(0, $this->budgets->sum('allocated_amount') - $this->budgets->sum('_spent')), 2),
            ''], null, "A{$totalRow}");
        $ws->getStyle("A{$totalRow}:G{$totalRow}")->applyFromArray([
            'font' => ['bold'=>true,'color'=>['rgb'=>'FFFFFF'],'size'=>10],
            'fill' => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>'1F2937']],
            'alignment' => ['vertical'=>Alignment::VERTICAL_CENTER],
        ]);
        $ws->getRowDimension($totalRow)->setRowHeight(20);

        $lastRow = $totalRow;
        if ($this->budgets->count() > 0) {
            $ws->getStyle("A4:G{$lastRow}")->applyFromArray([
                'borders' => ['allBorders'=>['borderStyle'=>Border::BORDER_THIN,'color'=>['rgb'=>'E5E7EB']]],
            ]);
        }

        $ws->freezePane('A5');
        $writer = new Xlsx($ss);
        return response()->streamDownload(
            fn() => $writer->save('php://output'),
            'inventory-budget-' . now()->format('Y-m-d') . '.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }
}

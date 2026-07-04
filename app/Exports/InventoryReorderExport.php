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

class InventoryReorderExport
{
    use UsesThemeColors;

    private const COLS     = ['A','B','C','D','E','F','G','H'];
    private const LAST_COL = 'H';
    private const DATA_ROW = 5;

    private const STATUS_COLORS = [
        'pending'  => 'D97706',
        'approved' => '2563EB',
        'received' => '059669',
        'rejected' => 'DC2626',
    ];

    public function __construct(
        private Collection $rows,
        private ?object    $school,
    ) {}

    public function download(): StreamedResponse
    {
        $theme = $this->themeColors();

        $ss = new Spreadsheet();
        $ws = $ss->getActiveSheet()->setTitle('Reorder Requests');

        foreach (['A'=>22,'B'=>14,'C'=>20,'D'=>18,'E'=>14,'F'=>16,'G'=>20,'H'=>28] as $c => $w) {
            $ws->getColumnDimension($c)->setWidth($w);
        }

        $ws->mergeCells('A1:H1');
        $ws->setCellValue('A1', ($this->school?->name ?? 'School') . ' — Inventory Reorder Requests');
        $ws->getRowDimension(1)->setRowHeight(28);
        $ws->getStyle('A1')->applyFromArray([
            'font'      => ['bold'=>true,'color'=>['rgb'=>'FFFFFF'],'size'=>13],
            'fill'      => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>$theme['banner']]],
            'alignment' => ['horizontal'=>Alignment::HORIZONTAL_CENTER,'vertical'=>Alignment::VERTICAL_CENTER],
        ]);

        $ws->mergeCells('A2:H2');
        $ws->setCellValue('A2', 'Exported ' . now()->format('d/m/Y H:i') . '  ·  ' . $this->rows->count() . ' request(s)');
        $ws->getRowDimension(2)->setRowHeight(18);
        $ws->getStyle('A2')->applyFromArray([
            'font'      => ['italic'=>true,'color'=>['rgb'=>'FFFFFF'],'size'=>9],
            'fill'      => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>$theme['dark']]],
            'alignment' => ['horizontal'=>Alignment::HORIZONTAL_CENTER,'vertical'=>Alignment::VERTICAL_CENTER],
        ]);

        $ws->getRowDimension(3)->setRowHeight(6);

        $headers = ['Item','Qty Requested','Vendor','Requested By','Date','Status','Approved By','Notes'];
        foreach (self::COLS as $i => $col) {
            $ws->setCellValue($col . '4', $headers[$i]);
        }
        $ws->getRowDimension(4)->setRowHeight(20);
        $ws->getStyle('A4:H4')->applyFromArray([
            'font'      => ['bold'=>true,'color'=>['rgb'=>'FFFFFF'],'size'=>10],
            'fill'      => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>'1F2937']],
            'alignment' => ['horizontal'=>Alignment::HORIZONTAL_CENTER,'vertical'=>Alignment::VERTICAL_CENTER],
        ]);

        foreach ($this->rows as $i => $r) {
            $row = self::DATA_ROW + $i;
            $ws->fromArray([
                $r->item?->name ?? '—',
                $r->requested_quantity . ' ' . ($r->item?->unit_of_measurement ?? ''),
                $r->vendor?->name ?? '—',
                $r->requestedBy?->name ?? '—',
                $r->created_at?->format('d/m/Y') ?? '—',
                ucfirst($r->status),
                $r->approvedBy?->name ?? '—',
                $r->notes ?? '',
            ], null, 'A' . $row);

            $fill = $i % 2 === 0 ? 'FFFFFF' : $theme['light'];
            $ws->getStyle("A{$row}:H{$row}")->applyFromArray([
                'fill'      => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['rgb'=>$fill]],
                'font'      => ['size'=>9],
                'alignment' => ['vertical'=>Alignment::VERTICAL_CENTER],
            ]);
            $rgb = self::STATUS_COLORS[$r->status] ?? '6B7280';
            $ws->getStyle("F{$row}")->getFont()->setBold(true)->getColor()->setRGB($rgb);
            $ws->getRowDimension($row)->setRowHeight(16);
        }

        $lastRow = self::DATA_ROW + $this->rows->count() - 1;
        if ($this->rows->count() > 0) {
            $ws->getStyle("A4:H{$lastRow}")->applyFromArray([
                'borders' => ['allBorders'=>['borderStyle'=>Border::BORDER_THIN,'color'=>['rgb'=>'E5E7EB']]],
            ]);
        }

        $ws->freezePane('A5');
        $ws->setAutoFilter('A4:H4');

        $writer = new Xlsx($ss);
        return response()->streamDownload(
            fn() => $writer->save('php://output'),
            'reorder-requests-' . now()->format('Y-m-d') . '.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }
}

<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{TransportRoute,StudentTransportAllocation};
use App\Services\AuditService;
use Illuminate\Http\Request;

class TransportController extends Controller {
    public function __construct(private AuditService $audit) {}

    public function index() {
        $this->authorize('view_transport');
        $routes = TransportRoute::where('is_active',true)
            ->withCount('allocations')->orderBy('route_name')->get();
        return view('admin.transport.index', compact('routes'));
    }

    public function allocate(Request $request) {
        $this->authorize('manage_transport');
        $data = $request->validate([
            'student_id'           => 'required|exists:students,id',
            'transport_route_id'   => 'required|exists:transport_routes,id',
            'academic_year_id'     => 'required|exists:academic_years,id',
            'pickup_stop'          => 'nullable|string|max:150',
        ]);
        StudentTransportAllocation::updateOrCreate(
            ['student_id'=>$data['student_id'],'academic_year_id'=>$data['academic_year_id']],
            array_merge($data, ['school_id'=>auth()->user()->school_id])
        );
        return back()->with('success','Student allocated to route.');
    }

    public function exportExcel(Request $request) {
        $this->authorize('view_transport');

        $allocations = \App\Models\TransportAllocation::with(['student.class', 'route', 'academicYear'])
            ->when($request->route_id, fn($q) => $q->where('transport_route_id', $request->route_id))
            ->when($request->academic_year_id, fn($q) => $q->where('academic_year_id', $request->academic_year_id))
            ->where('is_active', true)
            ->orderBy('transport_route_id')
            ->limit(2000)
            ->get();

        $school = current_school();
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Transport Allocations');
        $sheet->setShowGridlines(false);

        $lastCol = 'H';

        // Row 1: School name banner
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', strtoupper($school->name ?? 'SCHOOL'));
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '059669']],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(34);

        // Row 2: Subtitle strip
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', 'Transport Route Allocations     |     Generated: ' . now()->format('d M Y, H:i') . '     |     ' . $allocations->count() . ' allocations');
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '065F46']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'D1FAE5']],
            'alignment' => ['horizontal' => 'center'],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(22);

        // Row 3: Spacer
        $sheet->getRowDimension(3)->setRowHeight(8);

        // Row 4: Headers
        $headers = ['#', 'Student', 'Index Number', 'Class', 'Route', 'Pickup Stop', 'Academic Year', 'Allocated Date'];
        foreach ($headers as $i => $h) {
            $sheet->setCellValue(chr(65 + $i) . '4', $h);
        }
        $sheet->getStyle("A4:{$lastCol}4")->applyFromArray([
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1F2937']],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(22);
        $sheet->freezePane('B5');

        // Column widths
        $widths = [5, 28, 16, 15, 25, 20, 18, 14];
        foreach ($widths as $i => $w) $sheet->getColumnDimension(chr(65 + $i))->setWidth($w);

        // Data rows
        $row = 5;
        foreach ($allocations as $i => $alloc) {
            $sheet->setCellValue("A{$row}", $i + 1);
            $sheet->setCellValue("B{$row}", $alloc->student?->full_name);
            $sheet->setCellValueExplicit("C{$row}", $alloc->student?->index_number, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue("D{$row}", $alloc->student?->class?->name);
            $sheet->setCellValue("E{$row}", $alloc->route?->route_name);
            $sheet->setCellValue("F{$row}", $alloc->pickup_stop);
            $sheet->setCellValue("G{$row}", $alloc->academicYear?->name);
            $sheet->setCellValue("H{$row}", $alloc->allocated_date?->format('d M Y'));

            if ($i % 2 === 1) {
                $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'F0FDF4']],
                ]);
            }
            $row++;
        }

        // Styling
        $sheet->getStyle("A5:{$lastCol}" . max($row - 1, 5))->getFont()->setSize(9);
        $sheet->getStyle("A4:{$lastCol}" . max($row - 1, 5))->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => 'thin', 'color' => ['rgb' => 'E5E7EB']],
                'outline'    => ['borderStyle' => 'medium', 'color' => ['rgb' => '059669']],
            ],
        ]);

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        return response()->streamDownload(
            fn() => $writer->save('php://output'),
            'transport-allocations-' . now()->format('Y-m-d') . '.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    public function unallocated() {
        $this->authorize('view_transport');
        $activeYear = \App\Models\AcademicYear::current();
        $students = \App\Models\Student::where('status','Day')->where('is_active',true)
            ->whereDoesntHave('transportAllocation', fn($q)=>$q->where('academic_year_id',$activeYear?->id))
            ->orderBy('full_name')->paginate(config('school-erp.pagination', 20));
        $routes = TransportRoute::where('is_active',true)->get();
        return view('admin.transport.unallocated', compact('students','routes','activeYear'));
    }
}


<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreInventoryBatchRequest;
use App\Http\Requests\Admin\StoreInventoryIssuanceRequest;
use App\Models\{InventoryCategory,InventoryItem,InventoryBatch,InventoryIssuance,InventoryVendor,InventoryReorderRequest,InventoryStockAudit,InventoryStockAuditItem,InventoryBudget,InventoryAdjustment,AcademicYear,Student,Staff,Department,SchoolClass};
use App\Services\{InventoryService, AuditService};
use Illuminate\Http\Request;

class InventoryController extends Controller {
    public function __construct(private InventoryService $inventoryService, private AuditService $audit) {}

    private function respond(Request $request, bool $success, string $message)
    {
        if ($request->wantsJson()) {
            return response()->json(['success' => $success, 'message' => $message], $success ? 200 : 422);
        }
        return back()->with($success ? 'success' : 'error', $message);
    }

    public function index() {
        $this->authorize('view_inventory');
        $school = current_school();

        $items            = $this->inventoryService->getStockSummary();
        $categories       = InventoryCategory::withCount('items')->orderBy('name')->get();
        $totalItems       = $items->count();
        $totalValue       = $items->sum(fn($i) => ($i->stock_remaining ?? 0) * ($i->unit_cost ?? 0));
        $lowStock         = $items->filter(fn($i) => $i->is_low_stock)->count();
        $issuancesToday   = InventoryIssuance::whereDate('issued_date', today())->count();

        // Smart forecasting: average daily consumption over the last 90 days vs current stock,
        // attached directly onto the items the index page already renders.
        $consumption90d = InventoryIssuance::where('issued_date', '>=', now()->subDays(90))
            ->selectRaw('inventory_item_id, SUM(quantity_issued) as total_qty')
            ->groupBy('inventory_item_id')->pluck('total_qty', 'inventory_item_id');
        $items->each(function ($item) use ($consumption90d) {
            $dailyRate = ($consumption90d[$item->id] ?? 0) / 90;
            $item->days_remaining = $dailyRate > 0 ? (int) floor(($item->stock_remaining ?? 0) / $dailyRate) : null;
        });

        $itemsWithoutPendingRequest = InventoryReorderRequest::where('status', 'pending')->pluck('inventory_item_id');
        $pendingReorderCount = $items->filter(fn($i) => $i->is_low_stock && !$itemsWithoutPendingRequest->contains($i->id))->count();
        $pendingApprovalCount = InventoryIssuance::where('status', 'pending')->count();

        $activeBudget = InventoryBudget::with('academicYear')->get()
            ->first(function ($b) {
                [$start, $end] = $b->periodRange();
                return $start && $end && today()->between($start, $end);
            });
        $budgetInfo = $activeBudget ? [
            'allocated' => (float) $activeBudget->allocated_amount,
            'spent' => $activeBudget->spent(),
            'pct' => $activeBudget->allocated_amount > 0 ? min(100, round($activeBudget->spent() / $activeBudget->allocated_amount * 100)) : 0,
        ] : null;

        $vendors = InventoryVendor::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $departments = Department::orderBy('name')->get(['id', 'name']);
        $issuanceThreshold = (float) ($school?->getSetting('inventory_issuance_approval_threshold', 0) ?? 0);

        $categoriesForJs = $categories->map(fn($c) => [
            'id' => $c->id, 'name' => $c->name, 'type' => $c->type,
            'description' => $c->description, 'items_count' => $c->items_count,
        ])->values();

        return view('admin.inventory.index', compact(
            'items', 'categories', 'categoriesForJs', 'totalItems', 'totalValue', 'lowStock', 'issuancesToday',
            'pendingReorderCount', 'pendingApprovalCount', 'budgetInfo', 'vendors', 'departments', 'issuanceThreshold'
        ));
    }

    public function bulkReorderLowStock(Request $request) {
        $this->authorize('receive_inventory');

        $alreadyRequested = InventoryReorderRequest::where('status', 'pending')->pluck('inventory_item_id');
        $suggestions = $this->inventoryService->generateReorderSuggestions()
            ->filter(fn($s) => !$alreadyRequested->contains($s['item']->id));

        $created = 0;
        foreach ($suggestions as $s) {
            InventoryReorderRequest::create([
                'school_id' => auth()->user()->school_id,
                'inventory_item_id' => $s['item']->id,
                'requested_quantity' => $s['suggested_quantity'],
                'status' => 'pending',
                'requested_by' => auth()->id(),
                'notes' => 'Auto-generated from low-stock alert.',
            ]);
            $created++;
        }

        return $this->respond($request, true, $created > 0
            ? "{$created} reorder request(s) created for low-stock items."
            : 'All low-stock items already have a pending reorder request.');
    }

    public function storeCategory(Request $request) {
        $this->authorize('manage_inventory');
        $data = $request->validate([
            'name'        => 'required|string|max:255',
            'type'        => 'required|in:perishable,non_perishable',
            'description' => 'nullable|string|max:500',
        ]);
        $data['school_id'] = auth()->user()->school_id;
        InventoryCategory::create($data);
        return $this->respond($request, true, "Category \"{$data['name']}\" added.");
    }

    public function updateCategory(Request $request, InventoryCategory $category) {
        $this->authorize('manage_inventory');
        $data = $request->validate([
            'name'        => 'required|string|max:255',
            'type'        => 'required|in:perishable,non_perishable',
            'description' => 'nullable|string|max:500',
        ]);
        $category->update($data);
        return $this->respond($request, true, "Category \"{$category->name}\" updated.");
    }

    public function destroyCategory(Request $request, InventoryCategory $category) {
        $this->authorize('manage_inventory');
        if ($category->items()->exists()) {
            return $this->respond($request, false, 'Cannot delete a category that still has items. Move or delete its items first.');
        }
        $name = $category->name;
        $category->delete();
        return $this->respond($request, true, "Category \"{$name}\" deleted.");
    }

    public function storeItem(Request $request) {
        $this->authorize('manage_inventory');
        $data = $request->validate([
            'inventory_category_id' => 'required|exists:inventory_categories,id',
            'name'                  => 'required|string|max:255',
            'unit_of_measurement'   => 'required|string|max:50',
            'reorder_level'         => 'required|integer|min:0',
            'description'           => 'nullable|string|max:500',
            'is_perishable'         => 'boolean',
        ]);
        $data['is_perishable'] = $request->boolean('is_perishable');
        $schoolId = auth()->user()->school_id;
        $data['school_id'] = $schoolId;

        // Use MAX of existing suffix to avoid collision when items have been deleted
        $maxSku = InventoryItem::where('school_id', $schoolId)
            ->where('sku', 'like', 'INV' . $schoolId . '%')
            ->selectRaw('MAX(CAST(SUBSTRING(sku, ' . (strlen('INV' . $schoolId) + 1) . ') AS UNSIGNED)) as max_seq')
            ->value('max_seq') ?? 0;
        $data['sku'] = 'INV' . $schoolId . str_pad($maxSku + 1, 5, '0', STR_PAD_LEFT);

        InventoryItem::create($data);
        return $this->respond($request, true, 'Item added to inventory.');
    }

    public function updateItem(Request $request, InventoryItem $item) {
        $this->authorize('manage_inventory');
        $data = $request->validate([
            'inventory_category_id' => 'required|exists:inventory_categories,id',
            'name'                  => 'required|string|max:255',
            'unit_of_measurement'   => 'required|string|max:50',
            'reorder_level'         => 'required|integer|min:0',
            'description'           => 'nullable|string|max:500',
            'is_perishable'         => 'boolean',
            'is_active'             => 'boolean',
        ]);
        $data['is_perishable'] = $request->boolean('is_perishable');
        $data['is_active']     = $request->boolean('is_active', true);
        $before = $item->only(['name','inventory_category_id','unit_of_measurement','reorder_level','is_perishable','is_active']);
        $item->update($data);
        $this->audit->log('inventory.item_updated', $item, $before, $data);
        return $this->respond($request, true, "Item \"{$item->name}\" updated.");
    }

    public function destroyItem(Request $request, InventoryItem $item) {
        $this->authorize('manage_inventory');
        if ($item->batches()->exists()) {
            // Deactivate instead of hard-delete to preserve history
            $item->update(['is_active' => false]);
            return $this->respond($request, true, "Item \"{$item->name}\" deactivated (has stock history — cannot be permanently deleted).");
        }
        $name = $item->name;
        $item->delete();
        return $this->respond($request, true, "Item \"{$name}\" permanently deleted.");
    }

    public function batches(InventoryItem $item, Request $request) {
        $this->authorize('view_inventory');
        $showAll = $request->boolean('all', false);
        $query = InventoryBatch::where('inventory_item_id', $item->id);
        if (!$showAll) {
            $query->where(fn($q) => $q->where('quantity_remaining', '>', 0)->orWhere('created_at', '>=', now()->subDays(7)));
        }
        $batches = $query->orderByDesc('received_date')->paginate(config('school-erp.pagination', 20));
        $adjustments = InventoryAdjustment::where('inventory_item_id', $item->id)
            ->with('adjustedBy:id,name','batch:id,batch_number')
            ->orderByDesc('created_at')->limit(20)->get();
        $totalAdjusted = InventoryAdjustment::where('inventory_item_id', $item->id)->sum('quantity_delta');
        return view('admin.inventory.batches', compact('item', 'batches', 'showAll', 'adjustments', 'totalAdjusted'));
    }

    public function adjustBatch(Request $request, InventoryBatch $batch) {
        $this->authorize('receive_inventory');
        $data = $request->validate([
            'type'   => 'required|in:write_off,correction,found',
            'quantity_delta' => 'required|integer|not_in:0',
            'reason' => 'required|string|max:500',
        ]);

        $before = $batch->quantity_remaining;
        $after  = max(0, $before + $data['quantity_delta']);

        if ($data['quantity_delta'] < 0 && abs($data['quantity_delta']) > $before) {
            return $this->respond($request, false, "Cannot write off more than the remaining quantity ({$before}).");
        }

        \DB::transaction(function () use ($batch, $data, $before, $after) {
            $batch->update(['quantity_remaining' => $after]);
            InventoryAdjustment::create([
                'school_id'           => auth()->user()->school_id,
                'inventory_batch_id'  => $batch->id,
                'inventory_item_id'   => $batch->inventory_item_id,
                'type'                => $data['type'],
                'quantity_delta'      => $data['quantity_delta'],
                'quantity_before'     => $before,
                'quantity_after'      => $after,
                'reason'              => $data['reason'],
                'adjusted_by'         => auth()->id(),
            ]);
            $this->audit->log('inventory.batch_adjusted', $batch, ['qty' => $before], ['qty' => $after, 'type' => $data['type'], 'reason' => $data['reason']]);
        });

        $delta = $data['quantity_delta'] > 0 ? "+{$data['quantity_delta']}" : $data['quantity_delta'];
        return $this->respond($request, true, "Stock adjusted ({$delta}). New quantity: {$after}.");
    }

    public function receiveBatch(StoreInventoryBatchRequest $request) {
        $this->authorize('receive_inventory');
        $batch = $this->inventoryService->receiveBatch($request->validated());
        return back()->with('success','Batch received: '.$batch->batch_number);
    }

    public function issueStock(StoreInventoryIssuanceRequest $request) {
        $this->authorize('issue_inventory');
        try {
            $issuance = $this->inventoryService->issueStock($request->validated());
            $message = $issuance->status === 'pending'
                ? "This issuance exceeds the approval threshold and is awaiting sign-off — stock has not been deducted yet."
                : 'Stock issued successfully.';
            return back()->with('success', $message);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function issuances(Request $request) {
        $this->authorize('view_inventory');

        $q      = $request->input('q');
        $status = $request->input('status');
        $type   = $request->input('type');
        $item   = $request->input('item_id');
        $from   = $request->input('from');
        $to     = $request->input('to');

        $query = InventoryIssuance::with(['item:id,name,unit_of_measurement', 'batch:id,batch_number', 'issuedBy:id,name', 'approvedBy:id,name'])
            ->when($q, fn($q2) => $q2->where(fn($q3) => $q3
                ->where('recipient_name', 'like', "%{$q}%")
                ->orWhereHas('item', fn($qi) => $qi->where('name', 'like', "%{$q}%"))
            ))
            ->when($status, fn($q2) => $q2->where('status', $status))
            ->when($type,   fn($q2) => $q2->where('recipient_type', $type))
            ->when($item,   fn($q2) => $q2->where('inventory_item_id', $item))
            ->when($from,   fn($q2) => $q2->where('issued_date', '>=', $from))
            ->when($to,     fn($q2) => $q2->where('issued_date', '<=', $to))
            ->orderByDesc('issued_date')->orderByDesc('id');

        $stats = [
            'total'    => InventoryIssuance::count(),
            'approved' => InventoryIssuance::where('status', 'approved')->count(),
            'pending'  => InventoryIssuance::where('status', 'pending')->count(),
            'rejected' => InventoryIssuance::where('status', 'rejected')->count(),
            'qty'      => (int) InventoryIssuance::where('status', 'approved')->sum('quantity_issued'),
        ];

        $issuances = $query->paginate(config('school-erp.pagination', 20))->withQueryString();
        $items     = InventoryItem::orderBy('name')->get(['id', 'name']);

        if ($request->wantsJson()) {
            return response()->json([
                'html' => view('admin.inventory._issuances-table', compact('issuances'))->render(),
            ]);
        }

        return view('admin.inventory.issuances', compact('issuances', 'stats', 'items'));
    }

    public function exportIssuances(Request $request) {
        $this->authorize('view_inventory');
        $rows = InventoryIssuance::with(['item:id,name', 'batch:id,batch_number', 'issuedBy:id,name'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->type,   fn($q) => $q->where('recipient_type', $request->type))
            ->when($request->item_id, fn($q) => $q->where('inventory_item_id', $request->item_id))
            ->when($request->from,   fn($q) => $q->where('issued_date', '>=', $request->from))
            ->when($request->to,     fn($q) => $q->where('issued_date', '<=', $request->to))
            ->orderByDesc('issued_date')->get();

        $school   = current_school();
        $currency = $school?->currency() ?? 'GHS';

        return (new \App\Exports\InventoryIssuancesExport($rows, $school, $currency))->download();
    }

    public function lowStock(Request $request) {
        $this->authorize('view_inventory');

        $items = $this->inventoryService->getStockSummary()->filter(fn($i) => $i->is_low_stock);

        // Demand forecast: avg daily consumption over last 90 days
        $consumption90d = InventoryIssuance::where('issued_date', '>=', now()->subDays(90))
            ->whereIn('status', ['approved'])
            ->selectRaw('inventory_item_id, SUM(quantity_issued) as total_qty')
            ->groupBy('inventory_item_id')
            ->pluck('total_qty', 'inventory_item_id');

        // Pending reorder requests for these items
        $pendingReorders = InventoryReorderRequest::where('status', 'pending')
            ->whereIn('inventory_item_id', $items->pluck('id'))
            ->get(['inventory_item_id', 'id', 'requested_quantity', 'created_at'])
            ->keyBy('inventory_item_id');

        $items->each(function ($item) use ($consumption90d, $pendingReorders) {
            $dailyRate = ($consumption90d[$item->id] ?? 0) / 90;
            $item->daily_rate    = round($dailyRate, 2);
            $item->days_out      = $dailyRate > 0
                ? ($item->stock_remaining > 0 ? (int) floor($item->stock_remaining / $dailyRate) : null)
                : null;
            $item->pending_reorder = $pendingReorders->get($item->id);

            // Urgency: 'critical' = out of stock with active consumption, 'out' = out of stock no consumption,
            // 'urgent' = < 25% of reorder level remaining, 'low' = below reorder level
            if ($item->stock_remaining <= 0 && $dailyRate > 0) $item->urgency = 'critical';
            elseif ($item->stock_remaining <= 0)               $item->urgency = 'out';
            elseif ($item->stock_remaining <= $item->reorder_level * 0.25) $item->urgency = 'urgent';
            else                                                $item->urgency = 'low';
        });

        // Sort: critical first, then out, then urgent, then low; secondary: days_out ascending (soonest crisis first)
        $urgencyOrder = ['critical' => 0, 'out' => 1, 'urgent' => 2, 'low' => 3];
        $items = $items->sortBy([
            fn($a, $b) => $urgencyOrder[$a->urgency] <=> $urgencyOrder[$b->urgency],
            fn($a, $b) => ($a->days_out ?? 9999) <=> ($b->days_out ?? 9999),
        ]);

        // Category filter
        if ($catId = $request->integer('category_id')) {
            $items = $items->where('inventory_category_id', $catId);
        }

        $stats = [
            'total'    => $items->count(),
            'critical' => $items->where('urgency', 'critical')->count(),
            'out'      => $items->where('urgency', 'out')->count(),
            'urgent'   => $items->where('urgency', 'urgent')->count(),
            'pending_reorders' => $pendingReorders->count(),
        ];

        $categories = InventoryCategory::orderBy('name')->get(['id', 'name']);
        $vendors    = InventoryVendor::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('admin.inventory.low-stock', compact('items', 'stats', 'categories', 'vendors', 'catId'));
    }

    public function exportLowStock(Request $request) {
        $this->authorize('view_inventory');
        // Reuse low-stock logic but return export
        $items = $this->inventoryService->getStockSummary()->filter(fn($i) => $i->is_low_stock);
        $consumption90d = InventoryIssuance::where('issued_date', '>=', now()->subDays(90))
            ->whereIn('status', ['approved'])
            ->selectRaw('inventory_item_id, SUM(quantity_issued) as total_qty')
            ->groupBy('inventory_item_id')->pluck('total_qty', 'inventory_item_id');
        $pendingReorders = InventoryReorderRequest::where('status', 'pending')
            ->whereIn('inventory_item_id', $items->pluck('id'))
            ->pluck('requested_quantity', 'inventory_item_id');
        $items->each(function ($item) use ($consumption90d, $pendingReorders) {
            $dailyRate = ($consumption90d[$item->id] ?? 0) / 90;
            $item->daily_rate  = round($dailyRate, 2);
            $item->days_out    = $dailyRate > 0 && $item->stock_remaining > 0 ? (int) floor($item->stock_remaining / $dailyRate) : null;
            $item->pending_reorder_qty = $pendingReorders[$item->id] ?? null;
        });
        $school   = current_school();
        $currency = $school?->currency() ?? 'GHS';
        return (new \App\Exports\InventoryLowStockExport($items->values(), $school, $currency))->download();
    }

    public function exportExcel(Request $request) {
        $this->authorize('view_inventory');

        $items = $this->inventoryService->getStockSummary();

        // Apply optional category filter
        if ($request->category_id) {
            $items = $items->where('inventory_category_id', (int) $request->category_id);
        }

        $school = current_school();
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Inventory Items');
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
        $sheet->setCellValue('A2', 'Inventory Stock Report     |     Generated: ' . now()->format('d M Y, H:i') . '     |     ' . $items->count() . ' items');
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '065F46']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'D1FAE5']],
            'alignment' => ['horizontal' => 'center'],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(22);

        // Row 3: Spacer
        $sheet->getRowDimension(3)->setRowHeight(8);

        // Row 4: Headers
        $headers = ['#', 'Item Name', 'Category', 'Unit', 'Stock Remaining', 'Reorder Level', 'Perishable', 'Status'];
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
        $widths = [5, 30, 20, 14, 16, 14, 12, 14];
        foreach ($widths as $i => $w) $sheet->getColumnDimension(chr(65 + $i))->setWidth($w);

        // Data rows
        $row = 5;
        foreach ($items->values() as $i => $item) {
            $sheet->setCellValue("A{$row}", $i + 1);
            $sheet->setCellValue("B{$row}", $item->name);
            $sheet->setCellValue("C{$row}", $item->category?->name);
            $sheet->setCellValue("D{$row}", $item->unit_of_measurement);
            $sheet->setCellValue("E{$row}", (int) ($item->stock_remaining ?? 0));
            $sheet->setCellValue("F{$row}", $item->reorder_level);
            $sheet->setCellValue("G{$row}", $item->is_perishable ? 'Yes' : 'No');
            $sheet->setCellValue("H{$row}", $item->is_low_stock ? 'Low Stock' : 'OK');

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
            'inventory-stock-' . now()->format('Y-m-d') . '.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    public function expiryReport(Request $request) {
        $this->authorize('view_inventory');

        $school     = current_school();
        $alertDays  = (int) ($school?->getSetting('inventory_expiry_alert_days', 30) ?? 30);
        $currency   = $school?->currency() ?? 'GHS';
        $filterStatus = $request->input('status');        // expired|critical|warning|ok|all
        $filterCat    = $request->integer('category_id');
        $filterDays   = $request->integer('days', $alertDays); // show window

        $query = InventoryBatch::with(['item.category'])
            ->whereNotNull('expiry_date')
            ->where('quantity_remaining', '>', 0)
            ->orderBy('expiry_date');

        // Show only within the selected window unless "all" requested
        if ($filterStatus !== 'all') {
            $query->where('expiry_date', '<=', today()->addDays(max($filterDays, 0)));
        }

        $batches = $query->get()->map(function ($b) {
            $b->days_left   = (int) today()->diffInDays($b->expiry_date, false);
            $b->status      = $b->days_left <= 0 ? 'expired'
                : ($b->days_left <= 7  ? 'critical'
                : ($b->days_left <= 30 ? 'warning' : 'ok'));
            $b->value_at_risk = (float) ($b->unit_cost ?? 0) * $b->quantity_remaining;
            return $b;
        });

        // Category filter
        if ($filterCat) {
            $batches = $batches->filter(fn($b) => $b->item?->inventory_category_id === $filterCat);
        }

        // Status filter
        if ($filterStatus && $filterStatus !== 'all') {
            $batches = $batches->filter(fn($b) => $b->status === $filterStatus);
        }

        // Group by item for the aggregate view
        $grouped = $batches->groupBy('inventory_item_id')->map(function ($group) {
            $item = $group->first()->item;
            return [
                'item'        => $item,
                'batches'     => $group,
                'total_qty'   => $group->sum('quantity_remaining'),
                'total_value' => $group->sum('value_at_risk'),
                'worst_days'  => $group->min('days_left'),
                'worst_status'=> $group->sortBy('days_left')->first()->status,
            ];
        })->sortBy('worst_days');

        $stats = [
            'expired'  => $batches->where('status', 'expired')->count(),
            'critical' => $batches->where('status', 'critical')->count(),
            'warning'  => $batches->where('status', 'warning')->count(),
            'total_value' => $batches->sum('value_at_risk'),
        ];

        $categories = InventoryCategory::orderBy('name')->get(['id', 'name']);

        return view('admin.inventory.expiry-report', compact(
            'batches', 'grouped', 'stats', 'categories',
            'alertDays', 'filterDays', 'filterStatus', 'filterCat', 'currency'
        ));
    }

    public function exportExpiry(Request $request) {
        $this->authorize('view_inventory');
        $school   = current_school();
        $currency = $school?->currency() ?? 'GHS';

        $batches = InventoryBatch::with(['item.category'])
            ->whereNotNull('expiry_date')
            ->where('quantity_remaining', '>', 0)
            ->orderBy('expiry_date')->get()
            ->map(function ($b) {
                $b->days_left     = (int) today()->diffInDays($b->expiry_date, false);
                $b->status        = $b->days_left <= 0 ? 'expired' : ($b->days_left <= 7 ? 'critical' : ($b->days_left <= 30 ? 'warning' : 'ok'));
                $b->value_at_risk = (float) ($b->unit_cost ?? 0) * $b->quantity_remaining;
                return $b;
            });

        return (new \App\Exports\InventoryExpiryExport($batches, $school, $currency))->download();
    }

    public function lookupBySku(Request $request) {
        $this->authorize('issue_inventory');
        $item = InventoryItem::where('sku', $request->sku)->first();
        if (!$item) {
            return response()->json(['found' => false]);
        }
        $stock = (int) ($item->activeBatches()->sum('quantity_remaining'));
        return response()->json([
            'found' => true,
            'id' => $item->id, 'name' => $item->name, 'unit' => $item->unit_of_measurement,
            'stock' => $stock,
        ]);
    }

    // ── Vendors ──────────────────────────────────────────────────────

    public function vendors(Request $request) {
        $this->authorize('view_inventory');

        $vendors = InventoryVendor::withCount('batches')
            ->withSum('batches', 'total_cost')
            ->withMax('batches', 'received_date')
            ->when($request->q, fn($q) => $q->where('name', 'like', '%' . $request->q . '%'))
            ->when($request->status === 'active',   fn($q) => $q->where('is_active', true))
            ->when($request->status === 'inactive', fn($q) => $q->where('is_active', false))
            ->orderBy('name')->get();

        // Distinct items per vendor
        $itemCounts = InventoryBatch::whereIn('inventory_vendor_id', $vendors->pluck('id'))
            ->selectRaw('inventory_vendor_id, COUNT(DISTINCT inventory_item_id) as cnt')
            ->groupBy('inventory_vendor_id')
            ->pluck('cnt', 'inventory_vendor_id');

        $vendors->each(fn($v) => $v->items_count = (int) ($itemCounts[$v->id] ?? 0));

        $stats = [
            'total'        => $vendors->count(),
            'active'       => $vendors->where('is_active', true)->count(),
            'inactive'     => $vendors->where('is_active', false)->count(),
            'total_spend'  => (float) $vendors->sum('batches_sum_total_cost'),
        ];

        $currency = current_school()?->currency() ?? 'GHS';
        return view('admin.inventory.vendors', compact('vendors', 'stats', 'currency'));
    }

    public function toggleVendor(Request $request, InventoryVendor $vendor) {
        $this->authorize('manage_inventory');
        $vendor->update(['is_active' => !$vendor->is_active]);
        $status = $vendor->is_active ? 'activated' : 'deactivated';
        return $this->respond($request, true, "Vendor {$status}.");
    }

    public function storeVendor(Request $request) {
        $this->authorize('manage_inventory');
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:500',
        ]);
        $data['school_id'] = auth()->user()->school_id;
        InventoryVendor::create($data);
        return $this->respond($request, true, 'Vendor added.');
    }

    public function updateVendor(Request $request, InventoryVendor $vendor) {
        $this->authorize('manage_inventory');
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:500',
            'is_active' => 'boolean',
        ]);
        $data['is_active'] = $request->boolean('is_active', true);
        $vendor->update($data);
        return $this->respond($request, true, 'Vendor updated.');
    }

    public function destroyVendor(Request $request, InventoryVendor $vendor) {
        $this->authorize('manage_inventory');
        if ($vendor->batches()->exists()) {
            return $this->respond($request, false, 'Cannot delete — this vendor has received batches on record.');
        }
        $vendor->delete();
        return $this->respond($request, true, 'Vendor removed.');
    }

    // ── Reorder Requests ─────────────────────────────────────────────

    public function reorderRequests(Request $request) {
        $this->authorize('view_inventory');

        $requests = InventoryReorderRequest::with(['item', 'vendor', 'requestedBy', 'approvedBy'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->q, fn($q) => $q->whereHas('item', fn($i) => $i->where('name', 'like', "%{$request->q}%")))
            ->orderByDesc('created_at')->paginate(20)->withQueryString();

        $stats = [
            'pending'  => InventoryReorderRequest::where('status', 'pending')->count(),
            'approved' => InventoryReorderRequest::where('status', 'approved')->count(),
            'received' => InventoryReorderRequest::where('status', 'received')->count(),
            'rejected' => InventoryReorderRequest::where('status', 'rejected')->count(),
        ];

        // Enrich suggestions with urgency/days context
        $consumption90d = InventoryIssuance::where('issued_date', '>=', now()->subDays(90))
            ->whereIn('status', ['approved'])
            ->selectRaw('inventory_item_id, SUM(quantity_issued) as total_qty')
            ->groupBy('inventory_item_id')
            ->pluck('total_qty', 'inventory_item_id');

        $suggestions = $this->inventoryService->generateReorderSuggestions()
            ->map(function ($s) use ($consumption90d) {
                $dailyRate = ($consumption90d[$s['item']->id] ?? 0) / 90;
                $s['daily_rate'] = round($dailyRate, 2);
                $s['days_left']  = $dailyRate > 0 && $s['item']->stock_remaining > 0
                    ? (int) floor($s['item']->stock_remaining / $dailyRate) : null;
                $s['urgency'] = $s['item']->stock_remaining <= 0 && $dailyRate > 0 ? 'critical'
                    : ($s['item']->stock_remaining <= 0 ? 'out' : 'low');
                return $s;
            });

        $vendors = InventoryVendor::where('is_active', true)->orderBy('name')->get();
        $currency = current_school()?->currency() ?? 'GHS';
        $items = InventoryItem::orderBy('name')->get(['id', 'name', 'unit_of_measurement'])
            ->map(fn($i) => ['id' => $i->id, 'name' => $i->name, 'unit' => $i->unit_of_measurement]);

        return view('admin.inventory.reorder-requests', compact(
            'requests', 'vendors', 'suggestions', 'items', 'stats', 'currency'
        ));
    }

    public function exportReorderRequests(Request $request) {
        $this->authorize('view_inventory');
        $rows = InventoryReorderRequest::with(['item', 'vendor', 'requestedBy', 'approvedBy'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->orderByDesc('created_at')->get();
        $school = current_school();
        return (new \App\Exports\InventoryReorderExport($rows, $school))->download();
    }

    public function storeReorderRequest(Request $request) {
        $this->authorize('receive_inventory');
        $data = $request->validate([
            'inventory_item_id' => 'required|exists:inventory_items,id',
            'requested_quantity' => 'required|integer|min:1',
            'inventory_vendor_id' => 'nullable|exists:inventory_vendors,id',
            'notes' => 'nullable|string|max:500',
        ]);
        $data['school_id'] = auth()->user()->school_id;
        $data['requested_by'] = auth()->id();
        $reorder = InventoryReorderRequest::create($data);
        $this->audit->log('inventory.reorder_request_created', $reorder);
        return $this->respond($request, true, 'Reorder request created.');
    }

    public function approveReorderRequest(Request $request, InventoryReorderRequest $reorderRequest) {
        $this->authorize('manage_inventory');
        if ($reorderRequest->status !== 'pending') {
            return $this->respond($request, false, 'Only a pending request can be approved.');
        }
        $reorderRequest->update(['status' => 'approved', 'approved_by' => auth()->id(), 'approved_at' => now()]);
        $this->audit->log('inventory.reorder_request_approved', $reorderRequest);
        return $this->respond($request, true, 'Reorder request approved.');
    }

    public function rejectReorderRequest(Request $request, InventoryReorderRequest $reorderRequest) {
        $this->authorize('manage_inventory');
        if ($reorderRequest->status !== 'pending') {
            return $this->respond($request, false, 'Only a pending request can be rejected.');
        }
        $reorderRequest->update(['status' => 'rejected', 'approved_by' => auth()->id(), 'approved_at' => now()]);
        $this->audit->log('inventory.reorder_request_rejected', $reorderRequest);
        return $this->respond($request, true, 'Reorder request rejected.');
    }

    // ── Issuance Approvals ───────────────────────────────────────────

    public function approvals() {
        $this->authorize('manage_inventory');

        $pending = InventoryIssuance::with(['item:id,name,unit_of_measurement', 'issuedBy:id,name'])
            ->where('status', 'pending')
            ->orderByDesc('created_at')->get();

        $stats = [
            'count'       => $pending->count(),
            'total_value' => (float) $pending->sum('estimated_value'),
            'oldest_days' => $pending->max(fn($p) => $p->created_at->diffInDays(now())),
        ];

        $recent = InventoryIssuance::with(['item:id,name', 'issuedBy:id,name', 'approvedBy:id,name', 'rejectedBy:id,name'])
            ->whereIn('status', ['approved', 'rejected'])
            ->orderByDesc('updated_at')
            ->limit(8)->get();

        $currency = current_school()?->currency() ?? 'GHS';
        return view('admin.inventory.approvals', compact('pending', 'recent', 'stats', 'currency'));
    }

    public function approveIssuanceAction(Request $request, InventoryIssuance $issuance) {
        $this->authorize('manage_inventory');
        try {
            $this->inventoryService->approveIssuance($issuance);
            return $this->respond($request, true, 'Issuance approved and stock deducted.');
        } catch (\RuntimeException $e) {
            return $this->respond($request, false, $e->getMessage());
        }
    }

    public function bulkApproveIssuances(Request $request) {
        $this->authorize('manage_inventory');
        $ids = $request->validate(['ids' => 'required|array', 'ids.*' => 'integer'])['ids'];
        $issuances = InventoryIssuance::whereIn('id', $ids)->where('status', 'pending')->get();
        $approved = 0; $errors = [];
        foreach ($issuances as $issuance) {
            try {
                $this->inventoryService->approveIssuance($issuance);
                $approved++;
            } catch (\RuntimeException $e) {
                $errors[] = $issuance->item?->name . ': ' . $e->getMessage();
            }
        }
        $msg = "{$approved} issuance(s) approved.";
        if (!empty($errors)) $msg .= ' ' . count($errors) . ' failed.';
        return response()->json(['success' => $approved > 0, 'message' => $msg, 'errors' => $errors]);
    }

    public function rejectIssuanceAction(Request $request, InventoryIssuance $issuance) {
        $this->authorize('manage_inventory');
        try {
            $this->inventoryService->rejectIssuance($issuance);
            $issuance->update([
                'rejection_notes' => $request->input('reason'),
                'rejected_by'     => auth()->id(),
            ]);
            return $this->respond($request, true, 'Issuance rejected.');
        } catch (\RuntimeException $e) {
            return $this->respond($request, false, $e->getMessage());
        }
    }

    // ── Purchases (all batches, for budget drill-down) ───────────────

    public function purchases(Request $request) {
        $this->authorize('view_inventory');

        $baseQuery = InventoryBatch::with(['item.category', 'vendor'])
            ->when($request->search, function ($q) use ($request) {
                $term = $request->search;
                $q->where(fn($q2) => $q2
                    ->whereHas('item', fn($i) => $i->where('name', 'like', "%{$term}%"))
                    ->orWhere('batch_number', 'like', "%{$term}%")
                    ->orWhere('supplier_name', 'like', "%{$term}%"));
            })
            ->when($request->vendor_id,   fn($q) => $q->where('inventory_vendor_id', $request->vendor_id))
            ->when($request->category_id, fn($q) => $q->whereHas('item', fn($i) => $i->where('inventory_category_id', $request->category_id)))
            ->when($request->from, fn($q) => $q->whereDate('received_date', '>=', $request->from))
            ->when($request->to,   fn($q) => $q->whereDate('received_date', '<=', $request->to));

        // Stats computed from FILTERED results (fast aggregate, separate from paginated)
        $stats = null;
        if (!$request->wantsJson()) {
            $agg = (clone $baseQuery)->selectRaw('COUNT(*) as cnt, SUM(quantity_received) as total_qty, SUM(total_cost) as total_spend')->first();
            $stats = [
                'batches'      => (int)   ($agg->cnt ?? 0),
                'units'        => (int)   ($agg->total_qty ?? 0),
                'total_spend'  => (float) ($agg->total_spend ?? 0),
                'missing_cost' => (clone $baseQuery)->where('unit_cost', 0)->count(),
            ];
        }

        $batches = $baseQuery->orderByDesc('received_date')->paginate(25)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json([
                'html' => view('admin.inventory._purchases-table', compact('batches'))->render(),
            ]);
        }

        $vendors    = InventoryVendor::orderBy('name')->get(['id', 'name']);
        $categories = InventoryCategory::orderBy('name')->get(['id', 'name']);

        return view('admin.inventory.purchases', compact('batches', 'stats', 'vendors', 'categories'));
    }

    public function exportPurchases(Request $request) {
        $this->authorize('view_inventory');
        $batches = InventoryBatch::with(['item.category', 'vendor'])
            ->when($request->search, function ($q) use ($request) {
                $term = $request->search;
                $q->where(fn($q2) => $q2
                    ->whereHas('item', fn($i) => $i->where('name', 'like', "%{$term}%"))
                    ->orWhere('batch_number', 'like', "%{$term}%")
                    ->orWhere('supplier_name', 'like', "%{$term}%"));
            })
            ->when($request->vendor_id,   fn($q) => $q->where('inventory_vendor_id', $request->vendor_id))
            ->when($request->category_id, fn($q) => $q->whereHas('item', fn($i) => $i->where('inventory_category_id', $request->category_id)))
            ->when($request->from, fn($q) => $q->whereDate('received_date', '>=', $request->from))
            ->when($request->to,   fn($q) => $q->whereDate('received_date', '<=', $request->to))
            ->orderByDesc('received_date')->get();

        $school   = current_school();
        $currency = $school?->currency() ?? 'GHS';
        return (new \App\Exports\InventoryPurchasesExport($batches, $school, $currency))->download();
    }

    // ── Stock Audits ─────────────────────────────────────────────────

    public function stockAudits() {
        $this->authorize('manage_inventory');

        $audits = InventoryStockAudit::with('conductor')
            ->withCount([
                'items as total_items_count',
                'items as checked_items_count' => fn($q) => $q->whereNotNull('found_quantity'),
            ])
            ->orderByDesc('audit_date')->paginate(15);

        // Trend: compare each completed audit's missing count to its predecessor
        $completedInOrder = InventoryStockAudit::where('status', 'completed')->orderBy('audit_date')->pluck('total_missing', 'id');
        $ids = $completedInOrder->keys()->values();
        $previousMissing = [];
        foreach ($ids as $i => $id) {
            $previousMissing[$id] = $i > 0 ? $completedInOrder[$ids[$i - 1]] : null;
        }
        $audits->getCollection()->each(function ($a) use ($previousMissing) {
            $a->missing_trend = $previousMissing[$a->id] ?? null;
        });

        // Summary stats
        $lastCompleted = InventoryStockAudit::where('status', 'completed')->orderByDesc('audit_date')->first(['audit_date']);
        $daysSinceLast = $lastCompleted ? (int) today()->diffInDays($lastCompleted->audit_date, false) * -1 : null;
        $stats = [
            'total'      => InventoryStockAudit::count(),
            'completed'  => InventoryStockAudit::where('status', 'completed')->count(),
            'in_progress'=> InventoryStockAudit::where('status', 'in_progress')->count(),
            'last_date'  => $lastCompleted?->audit_date,
            'days_since' => $daysSinceLast,
            'total_missing_all'  => (int) InventoryStockAudit::where('status', 'completed')->sum('total_missing'),
            'total_damaged_all'  => (int) InventoryStockAudit::where('status', 'completed')->sum('total_damaged'),
        ];

        // Last audited per category for drawer context
        $lastAuditedByCat = InventoryStockAudit::where('status', 'completed')
            ->selectRaw('scope_category, MAX(audit_date) as last_date')
            ->groupBy('scope_category')
            ->pluck('last_date', 'scope_category');

        $categories = InventoryCategory::orderBy('name')->pluck('name');
        $hasActiveAudit = InventoryStockAudit::where('status', 'in_progress')->exists();
        $activeAudit = $hasActiveAudit ? InventoryStockAudit::where('status', 'in_progress')->first() : null;

        return view('admin.inventory.stock-audits', compact(
            'audits', 'categories', 'hasActiveAudit', 'activeAudit', 'stats', 'lastAuditedByCat'
        ));
    }

    public function startStockAudit(Request $request) {
        $this->authorize('manage_inventory');

        if (InventoryStockAudit::where('status', 'in_progress')->exists()) {
            return $this->respond($request, false, 'An audit is already in progress. Finish or cancel it before starting a new one.');
        }

        $data = $request->validate(['category' => 'nullable|string|max:100', 'notes' => 'nullable|string|max:1000']);

        $items = InventoryItem::when($data['category'] ?? null, fn($q) => $q->whereHas('category', fn($c) => $c->where('name', $data['category'])))
            ->get();

        if ($items->isEmpty()) {
            return $this->respond($request, false, 'No items match that category.');
        }

        $audit = InventoryStockAudit::create([
            'school_id'      => auth()->user()->school_id,
            'audit_date'     => today(),
            'conducted_by'   => auth()->id(),
            'status'         => 'in_progress',
            'scope_category' => $data['category'] ?? null,
            'notes'          => $data['notes'] ?? null,
            'total_expected' => $items->sum(fn($i) => $i->batches->sum('quantity_remaining')),
        ]);

        foreach ($items as $item) {
            InventoryStockAuditItem::create([
                'audit_id' => $audit->id,
                'inventory_item_id' => $item->id,
                'expected_quantity' => $item->batches->sum('quantity_remaining'),
            ]);
        }

        $this->audit->log('inventory_stock_audit.started', $audit, null, ['scope_category' => $audit->scope_category, 'items' => $items->count()]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'redirect' => route('admin.inventory.stock-audits.show', $audit)]);
        }
        return redirect()->route('admin.inventory.stock-audits.show', $audit)->with('success', 'Stock audit started.');
    }

    public function cancelStockAudit(Request $request, InventoryStockAudit $stockAudit) {
        $this->authorize('manage_inventory');
        if ($stockAudit->status !== 'in_progress') {
            return $this->respond($request, false, 'Only an in-progress audit can be cancelled.');
        }
        $stockAudit->update(['status' => 'cancelled']);
        $this->audit->log('inventory_stock_audit.cancelled', $stockAudit);
        return $this->respond($request, true, 'Audit cancelled.');
    }

    public function showStockAudit(Request $request, InventoryStockAudit $stockAudit) {
        $this->authorize('manage_inventory');
        $items = $stockAudit->items()->with('item')
            ->when($request->filter === 'unchecked', fn($q) => $q->whereNull('found_quantity'))
            ->when($request->search, fn($q) => $q->whereHas('item', fn($i) => $i->where('name', 'like', '%' . $request->search . '%')))
            ->get()
            ->sortBy(fn($i) => $i->item?->name ?? '')
            ->values();

        if ($request->wantsJson()) {
            return response()->json([
                'html' => view('admin.inventory._stock-audit-items', compact('stockAudit', 'items'))->render(),
            ]);
        }

        return view('admin.inventory.stock-audit-detail', compact('stockAudit', 'items'));
    }

    public function updateStockAuditItem(Request $request, InventoryStockAuditItem $item) {
        $this->authorize('manage_inventory');
        $data = $request->validate([
            'found_quantity' => 'required|integer|min:0',
            'condition' => 'required|in:good,damaged,missing',
            'notes' => 'nullable|string|max:255',
        ]);
        $item->update($data);
        return $this->respond($request, true, 'Item updated.');
    }

    public function markRemainingStockAuditItemsGood(Request $request, InventoryStockAudit $stockAudit) {
        $this->authorize('manage_inventory');
        $count = $stockAudit->items()->whereNull('found_quantity')->count();
        $stockAudit->items()->whereNull('found_quantity')->get()->each(fn($item) =>
            $item->update(['found_quantity' => $item->expected_quantity, 'condition' => 'good'])
        );
        return $this->respond($request, true, "{$count} remaining item(s) marked as found in good condition.");
    }

    public function completeStockAudit(Request $request, InventoryStockAudit $stockAudit) {
        $this->authorize('manage_inventory');
        $items = $stockAudit->items;

        $stockAudit->update([
            'status' => 'completed',
            'total_found' => $items->sum('found_quantity'),
            'total_missing' => $items->where('condition', 'missing')->count(),
            'total_damaged' => $items->where('condition', 'damaged')->count(),
        ]);

        $this->audit->log('inventory_stock_audit.completed', $stockAudit, null, [
            'missing' => $stockAudit->total_missing, 'damaged' => $stockAudit->total_damaged,
        ]);

        return redirect()->route('admin.inventory.stock-audits')->with('success', 'Stock audit completed.');
    }

    /**
     * Write the audit's findings back to live stock: each missing item's
     * oldest non-expired batch is reduced by 1, down to a floor of 0.
     * One-shot — cannot be reapplied once adjustments_applied_at is set.
     */
    public function applyStockAuditAdjustments(Request $request, InventoryStockAudit $stockAudit) {
        $this->authorize('manage_inventory');
        if ($stockAudit->status !== 'completed') {
            return $this->respond($request, false, 'Only a completed audit can be applied to the catalogue.');
        }
        if ($stockAudit->adjustments_applied_at) {
            return $this->respond($request, false, 'These adjustments were already applied on ' . $stockAudit->adjustments_applied_at->format('d M Y') . '.');
        }

        $missingItems = $stockAudit->items()->where('condition', 'missing')->with('item')->get();
        $adjusted = 0;
        foreach ($missingItems as $auditItem) {
            $oldestBatch = InventoryBatch::where('inventory_item_id', $auditItem->inventory_item_id)
                ->where('quantity_remaining', '>', 0)->orderBy('received_date')->first();
            if ($oldestBatch) {
                $oldestBatch->update(['quantity_remaining' => max(0, $oldestBatch->quantity_remaining - 1)]);
                $adjusted++;
            }
        }

        $stockAudit->update(['adjustments_applied_at' => now()]);
        $this->audit->log('inventory_stock_audit.adjustments_applied', $stockAudit, null, ['items_adjusted' => $adjusted]);

        return $this->respond($request, true, "Stock updated — {$adjusted} item(s) reduced by 1 unit for missing stock.");
    }

    public function exportStockAudit(InventoryStockAudit $stockAudit) {
        $this->authorize('manage_inventory');

        $spreadsheet = (new \App\Exports\InventoryStockAuditExport($stockAudit))->build();
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        return response()->streamDownload(
            fn () => $writer->save('php://output'),
            'inventory_stock_audit_' . $stockAudit->audit_date->toDateString() . '.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    // ── Budget ───────────────────────────────────────────────────────

    public function budget() {
        $this->authorize('manage_inventory');

        $budgets = InventoryBudget::with('academicYear')->orderByDesc('created_at')->get();
        $years   = AcademicYear::orderByDesc('start_date')->get();
        $currency = current_school()?->currency() ?? 'GHS';

        // Category spend lookup (for breakdown per card)
        $catSpendAll = InventoryBatch::with('item.category')
            ->selectRaw('inventory_item_id, received_date, total_cost')
            ->get();

        // Enrich each budget
        $budgets->each(function ($b) use ($catSpendAll) {
            [$start, $end] = $b->periodRange();
            $b->_spent     = $b->spent();
            $b->_remaining = max(0, (float) $b->allocated_amount - $b->_spent);
            $b->_pct       = $b->allocated_amount > 0 ? min(100, round($b->_spent / $b->allocated_amount * 100)) : 0;

            // Status
            $now = today();
            if (!$start || !$end) { $b->_status = 'no_period'; }
            elseif ($b->_pct >= 100)            { $b->_status = 'overspent'; }
            elseif ($now->lt($start))            { $b->_status = 'upcoming'; }
            elseif ($now->gt($end))              { $b->_status = 'past'; }
            else                                  { $b->_status = 'active'; }

            // Burn rate + days remaining (only for active)
            if ($b->_status === 'active' && $start) {
                $daysElapsed = max(1, $start->diffInDays($now) + 1);
                $b->_daily_rate  = round($b->_spent / $daysElapsed, 2);
                $b->_days_left   = (int) $now->diffInDays($end, false) * -1;
                // diffInDays(future, false) returns negative for future dates in Carbon 3 — handle:
                $b->_days_left   = max(0, $end->diffInDays($now, false) <= 0 ? $end->diffInDays(today()) : 0);
                $b->_days_left   = (int) max(0, today()->diffInDays($end, false));
                // Simpler: days from today to end (positive if end is in future)
                $b->_days_left   = $end->gt(today()) ? (int) today()->diffInDays($end) : 0;
                $b->_est_exhaust = $b->_daily_rate > 0
                    ? (int) floor($b->_remaining / $b->_daily_rate)
                    : null;
            } else {
                $b->_daily_rate = null;
                $b->_days_left  = null;
                $b->_est_exhaust = null;
            }

            // Category spend breakdown for this period
            $periodBatches = $catSpendAll->filter(function ($batch) use ($start, $end) {
                if (!$start || !$end) return true;
                $d = \Carbon\Carbon::parse($batch->received_date);
                return $d->between($start, $end);
            });

            $b->_cat_breakdown = $periodBatches->groupBy(fn($batch) => $batch->item?->category?->name ?? 'Uncategorised')
                ->map(fn($group) => (float) $group->sum('total_cost'))
                ->sortDesc()
                ->take(4);
        });

        // Sort: active first, then upcoming, past, overspent, no_period
        $order = ['active'=>0,'overspent'=>1,'upcoming'=>2,'past'=>3,'no_period'=>4];
        $budgets = $budgets->sortBy(fn($b) => $order[$b->_status] ?? 5);

        $totalAllocated = (float) $budgets->sum('allocated_amount');
        $totalSpent     = (float) $budgets->sum('_spent');
        $totals = [
            'allocated'  => $totalAllocated,
            'spent'      => $totalSpent,
            'remaining'  => max(0, $totalAllocated - $totalSpent),
            'pct'        => $totalAllocated > 0 ? min(100, round($totalSpent / $totalAllocated * 100)) : 0,
            'active_count' => $budgets->where('_status','active')->count(),
            'overspent_count' => $budgets->where('_status','overspent')->count(),
        ];

        return view('admin.inventory.budget', compact('budgets', 'years', 'totals', 'currency'));
    }

    public function exportBudget() {
        $this->authorize('manage_inventory');
        $budgets  = InventoryBudget::with('academicYear')->orderByDesc('created_at')->get();
        $school   = current_school();
        $currency = $school?->currency() ?? 'GHS';
        $budgets->each(function ($b) { $b->_spent = $b->spent(); $b->_remaining = max(0,$b->allocated_amount-$b->_spent); $b->_pct = $b->allocated_amount>0?min(100,round($b->_spent/$b->allocated_amount*100)):0; [$s,$e]=$b->periodRange(); $b->_start=$s; $b->_end=$e; });
        return (new \App\Exports\InventoryBudgetExport($budgets, $school, $currency))->download();
    }

    private function validateInventoryBudgetRequest(Request $request): array
    {
        $data = $request->validate([
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'allocated_amount' => 'required|numeric|min:0',
            'period_start' => 'nullable|date',
            'period_end' => 'nullable|date|after_or_equal:period_start',
            'notes' => 'nullable|string|max:500',
        ]);

        if (empty($data['academic_year_id']) && (empty($data['period_start']) || empty($data['period_end']))) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'period_start' => 'A start and end date are required for a General (no-year) allocation.',
            ]);
        }

        if (!empty($data['academic_year_id'])) {
            $data['period_start'] = null;
            $data['period_end'] = null;
        }

        return $data;
    }

    public function storeBudget(Request $request) {
        $this->authorize('manage_inventory');
        $data = $this->validateInventoryBudgetRequest($request);
        $data['school_id'] = auth()->user()->school_id;
        InventoryBudget::create($data);
        return $this->respond($request, true, 'Budget allocation added.');
    }

    public function updateBudget(Request $request, InventoryBudget $budget) {
        $this->authorize('manage_inventory');
        $data = $this->validateInventoryBudgetRequest($request);
        $budget->update($data);
        return $this->respond($request, true, 'Budget allocation updated.');
    }

    public function destroyBudget(Request $request, InventoryBudget $budget) {
        $this->authorize('manage_inventory');
        $budget->delete();
        return $this->respond($request, true, 'Budget allocation removed.');
    }

    // ── Analytics ────────────────────────────────────────────────────

    public function analytics() {
        $this->authorize('view_inventory');

        // Analytics only count APPROVED issuances (stock actually moved)
        $mostIssued = InventoryIssuance::where('status', 'approved')
            ->selectRaw('inventory_item_id, SUM(quantity_issued) as total_qty')
            ->groupBy('inventory_item_id')->orderByDesc('total_qty')->limit(10)
            ->with('item')->get();

        $byCategory = InventoryItem::join('inventory_categories', 'inventory_categories.id', '=', 'inventory_items.inventory_category_id')
            ->selectRaw('inventory_categories.name as category, COUNT(*) as item_count')
            ->groupBy('inventory_categories.name')->orderByDesc('item_count')->get();

        $monthlyTrend = InventoryIssuance::where('status', 'approved')
            ->selectRaw("DATE_FORMAT(issued_date, '%Y-%m') as month, SUM(quantity_issued) as total")
            ->where('issued_date', '>=', now()->subMonths(6))
            ->groupBy('month')->orderBy('month')->pluck('total', 'month');

        $topConsumers = InventoryIssuance::where('status', 'approved')
            ->selectRaw('recipient_name, recipient_type, COUNT(*) as issuance_count, SUM(quantity_issued) as total_qty')
            ->groupBy('recipient_name', 'recipient_type')->orderByDesc('total_qty')->limit(10)->get();

        $lowStockCount = $this->inventoryService->getStockSummary()->filter(fn($i) => $i->is_low_stock)->count();
        $expiringCount = InventoryBatch::whereNotNull('expiry_date')->where('quantity_remaining', '>', 0)
            ->where('expiry_date', '<=', today()->addDays(30))->count();

        // Smart forecasting: average daily consumption over the last 90 days vs current stock.
        $consumption90d = InventoryIssuance::where('issued_date', '>=', now()->subDays(90))
            ->selectRaw('inventory_item_id, SUM(quantity_issued) as total_qty')
            ->groupBy('inventory_item_id')->pluck('total_qty', 'inventory_item_id');

        $runningOut = $this->inventoryService->getStockSummary()
            ->map(function ($item) use ($consumption90d) {
                $dailyRate = ($consumption90d[$item->id] ?? 0) / 90;
                $item->days_remaining = $dailyRate > 0 ? (int) floor(($item->stock_remaining ?? 0) / $dailyRate) : null;
                return $item;
            })
            ->filter(fn($i) => $i->days_remaining !== null)
            ->sortBy('days_remaining')
            ->take(10)
            ->values();

        return view('admin.inventory.analytics', compact(
            'mostIssued', 'byCategory', 'monthlyTrend', 'topConsumers', 'lowStockCount', 'expiringCount', 'runningOut'
        ));
    }

    // ── Settings ─────────────────────────────────────────────────────

    public function settings() {
        $this->authorize('manage_inventory');
        $school = current_school();
        $currency = $school?->currency() ?? 'GHS';

        $settings = [
            'inventory_expiry_alert_days'               => (int)   ($school?->getSetting('inventory_expiry_alert_days', 30) ?? 30),
            'inventory_issuance_approval_threshold'     => (float) ($school?->getSetting('inventory_issuance_approval_threshold', 0) ?? 0),
            'inventory_default_reorder_multiplier'      => (float) ($school?->getSetting('inventory_default_reorder_multiplier', 2) ?? 2),
        ];

        // Real-world impact counts for the live preview
        $alertDays    = $settings['inventory_expiry_alert_days'];
        $threshold    = $settings['inventory_issuance_approval_threshold'];

        $realImpact = [
            'batches_expiring'   => InventoryBatch::where('quantity_remaining', '>', 0)
                ->whereNotNull('expiry_date')
                ->where('expiry_date', '>=', today())
                ->where('expiry_date', '<=', today()->addDays($alertDays))
                ->count(),
            'pending_approvals'  => InventoryIssuance::where('status', 'pending')->count(),
            'low_stock_items'    => $this->inventoryService->generateReorderSuggestions()->count(),
        ];

        // Last settings change from audit log
        $lastChange = \DB::table('audit_logs')
            ->where('school_id', $school?->id)
            ->where('action', 'inventory_settings.updated')
            ->orderByDesc('created_at')
            ->first(['user_id', 'created_at', 'new_values']);

        $lastChangedBy = $lastChange
            ? \App\Models\User::find($lastChange->user_id)?->name
            : null;
        $lastChangedAt = $lastChange
            ? \Carbon\Carbon::parse($lastChange->created_at)->diffForHumans()
            : null;

        return view('admin.inventory.settings', compact(
            'settings', 'currency', 'realImpact', 'lastChangedBy', 'lastChangedAt'
        ));
    }

    public function previewSettingImpact(Request $request) {
        $this->authorize('manage_inventory');
        $days      = max(1, (int) $request->integer('days', 30));
        $threshold = max(0, (float) $request->input('threshold', 0));

        $batches   = InventoryBatch::where('quantity_remaining', '>', 0)
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '>=', today())
            ->where('expiry_date', '<=', today()->addDays($days))
            ->count();

        $held = $threshold > 0
            ? InventoryIssuance::where('status', 'approved')
                ->where('estimated_value', '>=', $threshold)
                ->count()
            : 0;

        return response()->json(['batches_flagged' => $batches, 'issuances_held' => $held]);
    }

    public function updateSettings(Request $request) {
        $this->authorize('manage_inventory');
        $school = current_school();

        $data = $request->validate([
            'inventory_expiry_alert_days' => 'required|integer|min:1|max:180',
            'inventory_issuance_approval_threshold' => 'required|numeric|min:0|max:1000000',
            'inventory_default_reorder_multiplier' => 'required|numeric|min:1|max:10',
        ]);

        $before = [];
        foreach ($data as $key => $value) {
            $before[$key] = $school->getSetting($key);
            $school->setSetting($key, (string) $value);
        }

        $this->audit->log('inventory_settings.updated', $school, $before, $data);

        return $this->respond($request, true, 'Inventory settings saved.');
    }

    // ── Recipient search (for the smart Issue Stock combobox) ────────

    public function searchRecipients(Request $request) {
        $this->authorize('issue_inventory');
        $q = $request->query('q', '');
        $type = $request->query('type', 'student');

        if ($type === 'staff') {
            $staff = Staff::where('status', 'active')
                ->where(fn($s) => $s->where('full_name', 'like', "%{$q}%")->orWhere('staff_number', 'like', "%{$q}%"))
                ->limit(10)->get(['id', 'full_name', 'staff_number']);
            return response()->json($staff->map(fn($s) => ['id' => $s->id, 'name' => $s->full_name, 'sub' => $s->staff_number]));
        }

        $students = Student::where('is_active', true)
            ->where(fn($s) => $s->where('full_name', 'like', "%{$q}%")->orWhere('index_number', 'like', "%{$q}%"))
            ->with('class:id,name')
            ->limit(10)->get(['id', 'full_name', 'index_number', 'class_id']);
        return response()->json($students->map(fn($s) => ['id' => $s->id, 'name' => $s->full_name, 'sub' => $s->index_number . ($s->class ? ' · ' . $s->class->name : '')]));
    }

    // ── Bulk Issue by Class ────────────────────────────────────────────

    public function bulkIssueForm() {
        $this->authorize('issue_inventory');

        $stockByItem = InventoryBatch::where('quantity_remaining', '>', 0)
            ->where(fn($q) => $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', today()))
            ->selectRaw('inventory_item_id, SUM(quantity_remaining) as stock')
            ->groupBy('inventory_item_id')
            ->pluck('stock', 'inventory_item_id');

        $classSizes = Student::where('is_active', true)
            ->selectRaw('class_id, COUNT(*) as cnt')
            ->groupBy('class_id')
            ->pluck('cnt', 'class_id');

        $items = InventoryItem::orderBy('name')->get(['id', 'name', 'unit_of_measurement'])
            ->map(fn($i) => [
                'id'    => $i->id,
                'name'  => $i->name,
                'unit'  => $i->unit_of_measurement,
                'stock' => (int) ($stockByItem[$i->id] ?? 0),
            ]);

        $classes = SchoolClass::where('is_active', true)->orderBy('name')->get(['id', 'name'])
            ->map(fn($c) => ['id' => $c->id, 'name' => $c->name, 'size' => (int) ($classSizes[$c->id] ?? 0)]);

        $years = AcademicYear::orderByDesc('start_date')->get(['id', 'name']);
        $activeYearId = AcademicYear::current()?->id;

        return view('admin.inventory.bulk-issue', compact('items', 'classes', 'years', 'activeYearId'));
    }

    public function previewClassIssuance(Request $request) {
        $this->authorize('issue_inventory');
        $data = $request->validate([
            'inventory_item_id' => 'required|exists:inventory_items,id',
            'class_id' => 'required|exists:classes,id',
            'academic_year_id' => 'nullable|exists:academic_years,id',
        ]);

        $item  = InventoryItem::findOrFail($data['inventory_item_id']);
        $class = SchoolClass::findOrFail($data['class_id']);
        $activeYearId = AcademicYear::current()?->id;
        $students = Student::forClassYear((int) $data['class_id'], $data['academic_year_id'] ?? null, $activeYearId)
            ->orderBy('full_name')->get(['id', 'full_name', 'index_number']);

        $yearStart = AcademicYear::find($data['academic_year_id'] ?? $activeYearId)?->start_date ?? today()->startOfYear();
        $alreadyReceived = InventoryIssuance::where('inventory_item_id', $item->id)
            ->where('recipient_type', 'student')
            ->whereIn('recipient_id', $students->pluck('id'))
            ->whereIn('status', ['approved', 'pending'])
            ->where('issued_date', '>=', $yearStart)
            ->pluck('recipient_id')->flip();

        $roster = $students->map(fn($s) => [
            'id' => $s->id,
            'name' => $s->full_name,
            'index' => $s->index_number,
            'already_received' => $alreadyReceived->has($s->id),
        ]);

        $available = InventoryBatch::where('inventory_item_id', $item->id)
            ->where('quantity_remaining', '>', 0)
            ->where(fn($q) => $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', today()))
            ->sum('quantity_remaining');

        return response()->json([
            'item' => ['id' => $item->id, 'name' => $item->name, 'unit' => $item->unit_of_measurement, 'available' => (int) $available],
            'class' => ['id' => $class->id, 'name' => $class->name, 'total' => $students->count()],
            'students' => $roster,
        ]);
    }

    public function bulkIssueToClass(Request $request) {
        $this->authorize('issue_inventory');
        $data = $request->validate([
            'inventory_item_id' => 'required|exists:inventory_items,id',
            'class_id' => 'required|exists:classes,id',
            'quantity_per_student' => 'required|integer|min:1',
            'issued_date' => 'required|date',
            'purpose' => 'nullable|string|max:500',
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'integer|exists:students,id',
        ]);

        $item = InventoryItem::findOrFail($data['inventory_item_id']);
        $class = SchoolClass::findOrFail($data['class_id']);
        $totalNeeded = $data['quantity_per_student'] * count($data['student_ids']);

        $available = InventoryBatch::where('inventory_item_id', $item->id)
            ->where('quantity_remaining', '>', 0)
            ->where(fn($q) => $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', today()))
            ->sum('quantity_remaining');

        if ($available < $totalNeeded) {
            return $this->respond($request, false, "Only {$available} {$item->unit_of_measurement} available, but {$totalNeeded} needed for {$class->name}.");
        }

        $students = Student::whereIn('id', $data['student_ids'])->get(['id', 'full_name']);
        $issued = 0;
        $errors = [];

        foreach ($students as $student) {
            try {
                $this->inventoryService->issueStock([
                    'inventory_item_id' => $item->id,
                    'quantity_issued' => $data['quantity_per_student'],
                    'recipient_name' => $student->full_name,
                    'recipient_type' => 'student',
                    'recipient_id' => $student->id,
                    'purpose' => $data['purpose'] ?? "Class issuance — {$class->name}",
                    'issued_date' => $data['issued_date'],
                ]);
                $issued++;
            } catch (\RuntimeException $e) {
                $errors[] = "{$student->full_name}: {$e->getMessage()}";
            }
        }

        $message = "{$issued} student(s) in {$class->name} issued {$item->name}.";
        if (!empty($errors)) $message .= ' ' . count($errors) . ' skipped: ' . implode(' ', array_slice($errors, 0, 3));

        if ($request->wantsJson()) {
            return response()->json(['success' => $issued > 0, 'message' => $message, 'issued' => $issued, 'errors' => $errors]);
        }
        return redirect()->route('admin.inventory.index')->with('success', $message);
    }
}


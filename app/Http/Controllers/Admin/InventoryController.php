<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreInventoryBatchRequest;
use App\Http\Requests\Admin\StoreInventoryIssuanceRequest;
use App\Models\{InventoryCategory,InventoryItem,InventoryBatch,InventoryIssuance};
use App\Services\InventoryService;
use Illuminate\Http\Request;

class InventoryController extends Controller {
    public function __construct(private InventoryService $inventoryService) {}

    public function index() {
        $this->authorize('view_inventory');
        $items            = $this->inventoryService->getStockSummary();
        $categories       = InventoryCategory::withCount('items')->orderBy('name')->get();
        $totalItems       = $items->count();
        $totalValue       = $items->sum(fn($i) => ($i->stock_remaining ?? 0) * ($i->unit_cost ?? 0));
        $lowStock         = $items->filter(fn($i) => $i->is_low_stock)->count();
        $issuancesToday   = InventoryIssuance::whereDate('issued_date', today())->count();
        return view('admin.inventory.index', compact('items','categories','totalItems','totalValue','lowStock','issuancesToday'));
    }

    public function storeCategory(Request $request) {
        $this->authorize('receive_inventory');
        $data = $request->validate([
            'name'        => 'required|string|max:255',
            'type'        => 'required|in:perishable,non_perishable',
            'description' => 'nullable|string|max:500',
        ]);
        $data['school_id'] = auth()->user()->school_id;
        InventoryCategory::create($data);
        return back()->with('success', "Category \"{$data['name']}\" added.");
    }

    public function storeItem(Request $request) {
        $this->authorize('receive_inventory');
        $data = $request->validate([
            'inventory_category_id' => 'required|exists:inventory_categories,id',
            'name'                  => 'required|string|max:255',
            'unit_of_measurement'   => 'required|string|max:50',
            'reorder_level'         => 'required|integer|min:0',
            'description'           => 'nullable|string|max:500',
            'is_perishable'         => 'boolean',
        ]);
        $data['is_perishable'] = $request->boolean('is_perishable');
        $data['school_id']     = auth()->user()->school_id;
        InventoryItem::create($data);
        return back()->with('success', 'Item added to inventory.');
    }

    public function batches(InventoryItem $item) {
        $this->authorize('view_inventory');
        $batches = InventoryBatch::where('inventory_item_id',$item->id)
            ->orderBy('received_date')->paginate(config('school-erp.pagination', 20));
        return view('admin.inventory.batches', compact('item','batches'));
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
            return back()->with('success','Stock issued successfully.');
        } catch (\RuntimeException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function issuances() {
        $this->authorize('view_inventory');
        $issuances = InventoryIssuance::with(['item','batch','issuedBy'])
            ->orderByDesc('issued_date')->paginate(config('school-erp.pagination', 20));
        return view('admin.inventory.issuances', compact('issuances'));
    }

    public function lowStock() {
        $this->authorize('view_inventory');
        $items = $this->inventoryService->getStockSummary()->filter(fn($i) => $i->is_low_stock);
        return view('admin.inventory.low-stock', compact('items'));
    }

    public function expiryReport() {
        $this->authorize('view_inventory');
        $batches = InventoryBatch::with('item')
            ->whereNotNull('expiry_date')
            ->where('quantity_remaining','>',0)
            ->orderBy('expiry_date')
            ->get()
            ->map(function($b) {
                $b->days_left = now()->diffInDays($b->expiry_date, false);
                $b->status = $b->days_left <= 0 ? 'expired' : ($b->days_left <= 7 ? 'critical' : ($b->days_left <= 30 ? 'warning' : 'ok'));
                return $b;
            });
        return view('admin.inventory.expiry-report', compact('batches'));
    }
}


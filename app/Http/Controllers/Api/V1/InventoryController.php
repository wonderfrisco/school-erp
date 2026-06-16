<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\{InventoryItem,InventoryBatch};
use Illuminate\Http\Request;

class InventoryController extends Controller {
    public function index(Request $request) {
        return response()->json(\App\Services\InventoryService::class ? app(\App\Services\InventoryService::class)->getStockSummary() : collect());
    }
    public function show(InventoryItem $item) { return response()->json($item->load(['category','batches'])); }
}

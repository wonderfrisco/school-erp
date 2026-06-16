<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\{FinancePayment,FinanceExpense};
use App\Services\FinanceService;
use Illuminate\Http\Request;

class FinanceController extends Controller {
    public function __construct(private FinanceService $finance) {}
    public function index(Request $request) {
        return response()->json(FinancePayment::with(['category','student'])
            ->when($request->term_id, fn($q)=>$q->where('term_id',$request->term_id))
            ->paginate($request->per_page ?? 25));
    }
    public function show(FinancePayment $payment) { return response()->json($payment->load(['category','student','recordedBy'])); }
    public function summary(Request $request) {
        $termId = $request->term_id;
        return response()->json([
            'total_income'   => FinancePayment::when($termId,fn($q)=>$q->where('term_id',$termId))->sum('amount'),
            'total_expense'  => FinanceExpense::when($termId,fn($q)=>$q->where('term_id',$termId))->sum('amount'),
        ]);
    }
}

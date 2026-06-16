<?php
namespace App\Policies;
use App\Models\{User,FinancePayment,FinanceExpense};

class FinancePolicy {
    public function viewAny(User $user): bool { return $user->can('view_finance'); }
    public function manage(User $user): bool { return $user->can('manage_finance'); }
    public function export(User $user): bool { return $user->can('export_finance'); }
}

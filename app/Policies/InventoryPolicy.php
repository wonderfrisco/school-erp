<?php
namespace App\Policies;
use App\Models\{User,InventoryItem};

class InventoryPolicy {
    public function viewAny(User $user): bool { return $user->can('view_inventory'); }
    public function manage(User $user): bool { return $user->can('manage_inventory'); }
    public function issue(User $user): bool { return $user->can('issue_inventory'); }
    public function receive(User $user): bool { return $user->can('receive_inventory'); }
}

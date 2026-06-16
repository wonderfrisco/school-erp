<?php
namespace App\Policies;
use App\Models\{User,House};

class HousePolicy {
    public function viewAny(User $user): bool { return $user->can('view_houses'); }
    public function view(User $user, House $house): bool {
        if ($user->hasAnyRole(['house_master','house_mistress'])) {
            return $user->staffProfile?->house_id === $house->id;
        }
        return $user->can('view_houses');
    }
    public function reassign(User $user, House $house): bool {
        if ($user->hasRole('senior_house_master')) { return $house->gender === 'male'; }
        if ($user->hasRole('senior_house_mistress')) { return $house->gender === 'female'; }
        return $user->hasRole('school_admin');
    }
    public function manage(User $user): bool { return $user->can('manage_houses'); }
    public function downloadList(User $user, House $house): bool { return $this->view($user,$house); }
}

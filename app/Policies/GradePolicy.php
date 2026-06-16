<?php
namespace App\Policies;
use App\Models\{User,Grade};

class GradePolicy {
    public function viewAny(User $user): bool { return $user->can('view_grades'); }
    public function view(User $user, Grade $grade): bool {
        if ($user->hasRole('parent_guardian') || $user->role === 'parent') {
            return $grade->student->guardians()->where('user_id',$user->id)->exists();
        }
        if ($user->hasRole('student')) { return $grade->student->user_id === $user->id; }
        return $user->can('view_grades');
    }
    public function create(User $user): bool { return $user->can('enter_grades'); }
    public function lock(User $user): bool { return $user->can('lock_grades'); }
    public function unlock(User $user): bool { return $user->can('unlock_grades'); }
}

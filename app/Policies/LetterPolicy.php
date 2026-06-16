<?php
namespace App\Policies;
use App\Models\{User,Letter};

class LetterPolicy {
    public function viewAny(User $user): bool { return $user->can('view_letters'); }
    public function view(User $user, Letter $letter): bool {
        if ($user->hasRole('class_teacher')) {
            return $letter->related_student_id && \App\Models\Student::where('id',$letter->related_student_id)->where('class_id',$user->staffProfile?->class_id)->exists();
        }
        return $user->can('view_letters');
    }
    public function create(User $user): bool { return $user->can('manage_letters'); }
    public function update(User $user, Letter $letter): bool { return $user->can('manage_letters'); }
    public function manage(User $user): bool { return $user->can('manage_letters'); }
}

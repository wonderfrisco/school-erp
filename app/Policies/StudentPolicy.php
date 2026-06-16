<?php
namespace App\Policies;
use App\Models\{User,Student};

class StudentPolicy {
    public function viewAny(User $user): bool { return $user->can('view_students'); }
    public function view(User $user, Student $student): bool {
        if ($user->hasRole('parent_guardian') || $user->role === 'parent') {
            return $student->guardians()->where('user_id',$user->id)->exists();
        }
        return $user->can('view_students');
    }
    public function create(User $user): bool { return $user->can('create_students'); }
    public function update(User $user, Student $student): bool { return $user->can('edit_students'); }
    public function delete(User $user, Student $student): bool { return $user->can('delete_students'); }
    public function admit(User $user): bool { return $user->can('admit_students'); }
    public function import(User $user): bool { return $user->can('import_students'); }
}

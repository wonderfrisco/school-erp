<?php
namespace App\Policies;
use App\Models\{User,Document};

class DocumentPolicy {
    public function view(User $user, Document $document): bool {
        if ($user->hasRole('parent_guardian') || $user->role === 'parent') {
            return $document->student->guardians()->where('user_id',$user->id)->exists();
        }
        if ($user->hasRole('student')) { return $document->student->user_id === $user->id; }
        return $user->can('view_documents');
    }
    public function approve(User $user): bool { return $user->can('approve_documents'); }
    public function upload(User $user): bool { return $user->can('upload_documents'); }
}

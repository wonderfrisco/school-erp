<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Database\Eloquent\Model;

abstract class BaseStudentPortalController extends Controller
{
    /** Relations eager-loaded on every getStudent() call. Override per controller. */
    protected array $studentRelations = [];

    protected function getStudent(): Student
    {
        return Student::where('user_id', auth('student_portal')->id())
            ->with($this->studentRelations)
            ->firstOrFail();
    }

    /** Abort 403 unless the record belongs to the given student. */
    protected function authorizeStudentOwner(Model $model, Student $student): void
    {
        abort_unless($model->student_id === $student->id, 403);
    }
}

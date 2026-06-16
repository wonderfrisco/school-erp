<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentEnrolment extends Model
{
    use HasSchoolTenant;

    protected $fillable = [
        'school_id', 'student_id', 'class_id', 'stream_id',
        'academic_year_id', 'status', 'enrolled_at', 'left_at',
    ];

    protected $casts = [
        'enrolled_at' => 'date',
        'left_at'     => 'date',
    ];

    public function student(): BelongsTo       { return $this->belongsTo(Student::class); }
    public function class(): BelongsTo         { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function stream(): BelongsTo        { return $this->belongsTo(Stream::class); }
    public function academicYear(): BelongsTo  { return $this->belongsTo(AcademicYear::class); }
    public function school(): BelongsTo        { return $this->belongsTo(School::class); }
}

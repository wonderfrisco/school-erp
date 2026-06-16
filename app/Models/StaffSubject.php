<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffSubject extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];

    public function staff(): BelongsTo        { return $this->belongsTo(Staff::class); }
    public function subject(): BelongsTo      { return $this->belongsTo(Subject::class); }
    public function class(): BelongsTo        { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
}

<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveBalance extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];

    public function staff(): BelongsTo       { return $this->belongsTo(Staff::class); }
    public function leaveType(): BelongsTo   { return $this->belongsTo(LeaveType::class); }
    public function academicYear(): BelongsTo{ return $this->belongsTo(AcademicYear::class); }
}

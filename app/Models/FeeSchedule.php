<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeSchedule extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = [
        'amount'    => 'decimal:2',
        'due_date'  => 'date',
        'is_active' => 'boolean',
    ];

    public function feeCategory(): BelongsTo  { return $this->belongsTo(FeeCategory::class); }
    public function class(): BelongsTo        { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function term(): BelongsTo         { return $this->belongsTo(Term::class); }
    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
}

<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Term extends Model {
    use HasFactory, HasSchoolTenant;
    protected $fillable = ['school_id','academic_year_id','name','start_date','end_date','reopening_date','is_active'];
    protected $casts = ['start_date'=>'date','end_date'=>'date','reopening_date'=>'date','is_active'=>'boolean'];
    public function school(): BelongsTo { return $this->belongsTo(School::class); }
    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
    public function getTotalSchoolDaysAttribute(): int {
        return $this->start_date && $this->end_date
            ? $this->start_date->diffInWeekdays($this->end_date) : 0;
    }
}

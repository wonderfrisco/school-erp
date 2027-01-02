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
    /** School days in the term from the academic calendar (weekdays, less holidays and breaks). */
    public function getTotalSchoolDaysAttribute(): int {
        return $this->start_date && $this->end_date
            ? app(\App\Services\AcademicCalendarService::class)->termSchoolDays($this) : 0;
    }

    /** When school reopens after this term: reopening_date, else the next term's start date. */
    public function getNextReopeningDateAttribute(): ?\Carbon\Carbon {
        return app(\App\Services\AcademicCalendarService::class)->reopeningDate($this);
    }
}

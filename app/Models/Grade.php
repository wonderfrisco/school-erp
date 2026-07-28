<?php
namespace App\Models;

use App\Services\GradingService;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Grade extends Model
{
    use HasFactory, HasSchoolTenant, \App\Traits\Auditable;
    protected $guarded = ['id'];
    protected $casts   = [
        'class_score' => 'decimal:2',
        'exam_score'  => 'decimal:2',
        'total_score' => 'decimal:2',
        'is_locked'   => 'boolean',
        'locked_at'   => 'datetime',
    ];

    public function student(): BelongsTo      { return $this->belongsTo(Student::class); }
    public function subject(): BelongsTo      { return $this->belongsTo(Subject::class); }
    public function class(): BelongsTo        { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function term(): BelongsTo         { return $this->belongsTo(Term::class); }
    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
    public function enteredBy(): BelongsTo    { return $this->belongsTo(User::class, 'entered_by'); }
    public function lockedBy(): BelongsTo     { return $this->belongsTo(User::class, 'locked_by'); }

    /**
     * Compute grade letter using the active grade scale (school → config → GES default).
     */
    public static function computeGrade(float $total): string
    {
        foreach (GradingService::getGradeScale() as $scale) {
            if ($total >= $scale['min'] && $total <= $scale['max']) {
                return $scale['grade'];
            }
        }
        return 'F9';
    }

    public static function gradeRemark(string $grade): string
    {
        return match($grade) {
            'A1'    => 'Excellent',
            'B2'    => 'Very Good',
            'B3'    => 'Good',
            'C4'    => 'Credit',
            'C5'    => 'Credit',
            'C6'    => 'Credit',
            'D7'    => 'Pass',
            'E8'    => 'Pass',
            'F9'    => 'Fail',
            default => '',
        };
    }

    public function getIsPassingAttribute(): bool { return $this->grade !== 'F9'; }
}

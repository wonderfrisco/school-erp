<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportCard extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = ['published_at' => 'datetime', 'generated_at' => 'datetime'];

    /** Random code printed as a QR on the card; /verify/report/{code} confirms it is genuine. */
    public static function newVerifyCode(): string
    {
        do {
            $code = strtoupper(\Illuminate\Support\Str::random(20));
        } while (static::withoutGlobalScopes()->where('verify_code', $code)->exists());
        return $code;
    }

    public function student(): BelongsTo       { return $this->belongsTo(Student::class); }
    public function class(): BelongsTo         { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function term(): BelongsTo          { return $this->belongsTo(Term::class); }
    public function academicYear(): BelongsTo  { return $this->belongsTo(AcademicYear::class); }
    public function classTeacher(): BelongsTo  { return $this->belongsTo(User::class, 'class_teacher_id'); }
    public function headmaster(): BelongsTo    { return $this->belongsTo(User::class, 'headmaster_id'); }
    public function publishedBy(): BelongsTo   { return $this->belongsTo(User::class, 'published_by'); }

    public function getIsPublishedAttribute(): bool { return !is_null($this->published_at); }
}

<?php

namespace App\Models;

use App\Enums\AdmissionStatus;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use HasFactory, HasSchoolTenant, SoftDeletes, \App\Traits\Auditable;

    protected static function boot(): void
    {
        parent::boot();

        // NEVER downgrade admission_status from 'admitted'
        static::updating(function (self $student) {
            $admitted = AdmissionStatus::Admitted->value;
            if ($student->getOriginal('admission_status') === $admitted
                && isset($student->admission_status)
                && $student->admission_status !== $admitted) {
                $student->admission_status = $admitted;
            }
        });
    }

    protected $fillable = [
        'school_id', 'user_id', 'class_id', 'stream_id', 'house_id', 'academic_year_id',
        'program_id', 'index_number', 'enrollment_code', 'student_id_number',
        'full_name', 'gender_id', 'date_of_birth', 'place_of_birth',
        'nationality', 'religion', 'region', 'district',
        'hometown', 'residential_address', 'email', 'contact',
        'ghana_card_number', 'basic_school',
        'aggregate', 'raw_score', 'exam_year',
        'status', 'admission_date', 'admission_status', 'admitted_at',
        'is_protocol', 'is_reported', 'is_final', 'is_full', 'is_active',
        'passport_photo',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'admitted_at'   => 'datetime',
        'admission_date' => 'date',
        'is_protocol' => 'boolean',
        'is_reported' => 'boolean',
        'is_final' => 'boolean',
        'is_full' => 'boolean',
        'is_active' => 'boolean',
        'raw_score' => 'decimal:2',
        'aggregate' => 'integer',
    ];

    // Admission status — use App\Enums\AdmissionStatus for the canonical values.
    // These shorthands are kept for backward compatibility with any code that
    // already references Student::STATUS_*.
    const STATUS_IMPORTED           = AdmissionStatus::Imported->value;
    const STATUS_FORM_PENDING       = AdmissionStatus::FormPending->value;
    const STATUS_FORM_COMPLETED     = AdmissionStatus::FormCompleted->value;
    const STATUS_DOCUMENTS_UPLOADED = AdmissionStatus::DocumentsUploaded->value;
    const STATUS_ADMITTED           = AdmissionStatus::Admitted->value;

    public function subjects(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'student_subjects', 'student_id', 'subject_id')
            ->withPivot('subject_type', 'elective_group', 'class_id')
            ->withTimestamps();
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function class(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function stream(): BelongsTo
    {
        return $this->belongsTo(Stream::class);
    }

    public function house(): BelongsTo
    {
        return $this->belongsTo(House::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function enrolments(): HasMany
    {
        return $this->hasMany(StudentEnrolment::class)->orderByDesc('enrolled_at');
    }

    public function currentEnrolment(): HasOne
    {
        return $this->hasOne(StudentEnrolment::class)->whereNull('left_at')->latestOfMany('enrolled_at');
    }

    public function libraryBorrowings(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(BookBorrowing::class);
    }

    public function guardians(): HasMany
    {
        return $this->hasMany(Guardian::class)->orderBy('priority');
    }

    public function primaryGuardian(): HasOne
    {
        return $this->hasOne(Guardian::class)->where('priority', 'primary');
    }

    public function secondaryGuardian(): HasOne
    {
        return $this->hasOne(Guardian::class)->where('priority', 'secondary');
    }

    public function healthRecord(): HasOne
    {
        return $this->hasOne(HealthRecord::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function reportCards(): HasMany
    {
        return $this->hasMany(ReportCard::class);
    }

    public function downloads(): HasMany
    {
        return $this->hasMany(StudentDownload::class);
    }

    public function disciplineRecords(): HasMany
    {
        return $this->hasMany(DisciplineRecord::class);
    }

    public function disciplineRewards(): HasMany
    {
        return $this->hasMany(DisciplineReward::class);
    }

    public function sickBayVisits(): HasMany
    {
        return $this->hasMany(HealthVisit::class);
    }

    public function transportAllocation(): HasOne
    {
        return $this->hasOne(TransportAllocation::class);
    }

    // ── Backward-compatible accessors for dropped/renamed columns ─────────

    /** gender string derived from gender_id so all existing code still works */
    public function getGenderAttribute(): string
    {
        return match((int) $this->gender_id) {
            2       => 'female',
            default => 'male',
        };
    }

    public function getRegionNameAttribute(): ?string      { return $this->attributes['region'] ?? null; }
    public function getDistrictNameAttribute(): ?string    { return $this->attributes['district'] ?? null; }
    public function getHomeTownAttribute(): ?string        { return $this->attributes['hometown'] ?? null; }
    public function getAddressAttribute(): ?string         { return $this->attributes['residential_address'] ?? null; }
    public function getStudentCodeAttribute(): ?string     { return $this->attributes['enrollment_code'] ?? null; }
    public function getStudentIdNumberAttribute(): ?string { return $this->attributes['student_id_number'] ?? null; }
    public function getPreviousSchoolAttribute(): ?string  { return $this->attributes['basic_school'] ?? null; }
    public function getPlacedProgramAttribute(): ?string   { return $this->program?->name; }
    public function getProgramNameAttribute(): ?string     { return $this->program?->name; }

    // ── Passport photo ────────────────────────────────────────────────────

    /**
     * Get the passport photo URL via signed URL.
     */
    public function getPassportPhotoUrlAttribute(): ?string
    {
        if (!$this->passport_photo) return null;
        // Photos stored in public disk — use asset URL
        return asset('storage/' . $this->passport_photo);
    }

    /**
     * Check if all mandatory documents are uploaded.
     */
    public function hasAllMandatoryDocuments(): bool
    {
        $mandatoryTypes = DocumentType::where('school_id', $this->school_id)
            ->where('is_mandatory', true)->pluck('id');

        $uploadedApproved = $this->documents()
            ->whereIn('document_type_id', $mandatoryTypes)
            ->where('status', 'approved')
            ->pluck('document_type_id');

        return $mandatoryTypes->diff($uploadedApproved)->isEmpty();
    }

    /**
     * Format date of birth as DD/MM/YYYY (Ghana standard).
     */
    public function getFormattedDobAttribute(): string
    {
        return $this->date_of_birth?->format('d/m/Y') ?? 'N/A';
    }

    public function getFormattedRawScoreAttribute(): string
    {
        if ($this->raw_score === null) return '—';
        $val = (float) $this->attributes['raw_score'];
        return $val == (int) $val ? (string)(int)$val : rtrim(rtrim(number_format($val, 2), '0'), '.');
    }

    /**
     * Scope: admitted students only.
     */
    public function scopeAdmitted(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('admission_status', AdmissionStatus::Admitted->value);
    }

    /**
     * Scope: students still in the admission pipeline (not yet admitted).
     */
    public function scopePendingAdmission(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->whereIn('admission_status', AdmissionStatus::nonAdmitted());
    }

    /**
     * Scope students to those who were in a specific class during a specific academic year.
     *
     * This is the single source of truth for "who belongs on this grade sheet / report card".
     *
     * ── Current year ──────────────────────────────────────────────────────────
     * Uses students.class_id directly. This is fast and covers newly admitted or
     * imported students who may not yet have a student_enrolments record.
     *
     * ── Historical year ───────────────────────────────────────────────────────
     * Uses student_enrolments as the source of truth. After promotion, a student's
     * students.class_id changes to their new class — but the enrolment record
     * preserves the fact that they were in the old class during the old year.
     * This allows grade entry and report cards to work correctly for any past period.
     *
     * @param int       $classId         The class being queried.
     * @param int|null  $academicYearId  The year being queried.
     * @param int|null  $activeYearId    The currently active academic year (used to detect "current").
     * @param bool      $requireActive   true  → only active students (grade entry).
     *                                   false → all enrolled students including inactive/graduated
     *                                           (report cards for past years where graduated
     *                                            students still need their documents).
     */
    public function scopeForClassYear(
        \Illuminate\Database\Eloquent\Builder $query,
        int   $classId,
        ?int  $academicYearId,
        ?int  $activeYearId,
        bool  $requireActive = true
    ): \Illuminate\Database\Eloquent\Builder {
        $isCurrentYear = !$academicYearId
            || ($activeYearId && $academicYearId === $activeYearId);

        if ($isCurrentYear) {
            // Current year: students.class_id is always up-to-date for active students.
            $query->where('class_id', $classId);
        } else {
            // Historical year: use enrolments as the primary source, with a fallback to
            // the grades table for students who have existing grade records but no
            // enrolment entry (e.g. imported data, or grades entered before the
            // promotion/enrolment system was introduced).
            $query->where(fn($q) => $q
                ->whereHas('enrolments', fn($e) => $e
                    ->where('class_id', $classId)
                    ->where('academic_year_id', $academicYearId)
                )
                ->orWhereHas('grades', fn($g) => $g
                    ->where('class_id', $classId)
                    ->where('academic_year_id', $academicYearId)
                )
            );
        }

        if ($requireActive) {
            $query->where('is_active', true);
        }

        return $query;
    }
}

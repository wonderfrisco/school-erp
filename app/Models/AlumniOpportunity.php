<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A job, internship, scholarship or similar, shown once staff approve it. */
class AlumniOpportunity extends Model
{
    use HasSchoolTenant;

    public const TYPES = [
        'job'          => 'Job',
        'internship'   => 'Internship',
        'attachment'   => 'Industrial attachment',
        'scholarship'  => 'Scholarship',
        'volunteering' => 'Volunteering / career day',
    ];

    public const AUDIENCES = ['both' => 'Students and alumni', 'students' => 'Current students', 'alumni' => 'Alumni only'];

    protected $guarded = ['id'];

    protected $casts = ['deadline' => 'date', 'reviewed_at' => 'datetime'];

    public function alumni(): BelongsTo   { return $this->belongsTo(Alumni::class); }
    public function poster(): BelongsTo   { return $this->belongsTo(User::class, 'posted_by'); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }

    /** Approved and not past its deadline. */
    public function scopeLive(Builder $q): Builder
    {
        return $q->where('status', 'approved')
            ->where(fn (Builder $d) => $d->whereNull('deadline')->orWhereDate('deadline', '>=', today()));
    }

    public function scopeForStudents(Builder $q): Builder
    {
        return $q->whereIn('audience', ['both', 'students']);
    }

    public function scopeForAlumni(Builder $q): Builder
    {
        return $q->whereIn('audience', ['both', 'alumni']);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }

    public function posterLabel(): string
    {
        return $this->alumni ? "{$this->alumni->full_name} (Class of {$this->alumni->graduation_year})" : 'School';
    }

    public function isExpired(): bool
    {
        return $this->deadline !== null && $this->deadline->lt(today());
    }
}

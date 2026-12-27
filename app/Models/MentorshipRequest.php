<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MentorshipRequest extends Model
{
    use HasSchoolTenant;

    public const OPEN_STATUSES = ['pending', 'accepted'];

    public const STATUSES = [
        'pending'   => 'Waiting for the mentor',
        'accepted'  => 'Accepted',
        'declined'  => 'Declined',
        'cancelled' => 'Cancelled',
        'closed'    => 'Ended',
    ];

    protected $guarded = ['id'];

    protected $casts = ['responded_at' => 'datetime', 'closed_at' => 'datetime'];

    public function mentor(): BelongsTo  { return $this->belongsTo(AlumniMentor::class, 'alumni_mentor_id'); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereIn('status', self::OPEN_STATUSES);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    /** What the mentor sees of the student: first name and class only. */
    public function studentLabel(): string
    {
        $student = $this->student;
        if (! $student) {
            return 'A student';
        }

        $first = strtok((string) $student->full_name, ' ') ?: 'A student';
        $class = $student->class?->name;

        return $class ? "{$first} ({$class})" : $first;
    }
}

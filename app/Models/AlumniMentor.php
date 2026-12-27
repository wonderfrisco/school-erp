<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AlumniMentor extends Model
{
    use HasSchoolTenant;

    public const STATUSES = ['pending' => 'Waiting for approval', 'approved' => 'Approved', 'rejected' => 'Not approved', 'suspended' => 'Suspended'];

    protected $guarded = ['id'];

    protected $casts = [
        'fields'       => 'array',
        'max_mentees'  => 'integer',
        'share_phone'  => 'boolean',
        'share_email'  => 'boolean',
        'is_accepting' => 'boolean',
        'reviewed_at'  => 'datetime',
    ];

    public function alumni(): BelongsTo   { return $this->belongsTo(Alumni::class); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function requests(): HasMany   { return $this->hasMany(MentorshipRequest::class); }

    /** Approved, accepting and belonging to an active alumnus — what students may see. */
    public function scopeVisibleToStudents(Builder $q): Builder
    {
        return $q->where('status', 'approved')
            ->where('is_accepting', true)
            ->whereHas('alumni', fn (Builder $a) => $a->where('status', Alumni::STATUS_ACTIVE));
    }

    public function activeMenteeCount(): int
    {
        return $this->requests()->where('status', 'accepted')->count();
    }

    public function hasRoom(): bool
    {
        return $this->activeMenteeCount() < $this->max_mentees;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }
}

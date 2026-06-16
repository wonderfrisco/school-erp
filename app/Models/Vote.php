<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vote extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = [
        'is_open'              => 'boolean',
        'scheduled_start_at'   => 'datetime',
        'scheduled_end_at'     => 'datetime',
        'opened_at'            => 'datetime',
        'closed_at'            => 'datetime',
        'published_at'         => 'datetime',
        'voter_count_at_open'  => 'integer',
    ];

    const AUDIENCES = [
        'student' => 'Students',
        'parent'  => 'Parents / Guardians',
        'staff'   => 'Staff',
        'alumni'  => 'Alumni',
    ];

    public function audienceLabel(): string
    {
        return self::AUDIENCES[$this->eligible_voters] ?? ucfirst($this->eligible_voters);
    }

    public function statusLabel(): string
    {
        if ($this->is_open)       return 'Open';
        if ($this->published_at)  return 'Results Published';
        if ($this->closed_at)     return 'Closed';
        if ($this->scheduled_start_at?->isFuture()) return 'Upcoming';
        return 'Draft';
    }

    public function statusBadgeClass(): string
    {
        return match($this->statusLabel()) {
            'Open'              => 'badge-green',
            'Results Published' => 'badge-blue',
            'Upcoming'          => 'badge-yellow',
            default             => 'badge-gray',
        };
    }

    /** Is this election a re-run of a tied position? */
    public function isRerun(): bool
    {
        return $this->rerun_of_position_id !== null;
    }

    public function positions(): HasMany     { return $this->hasMany(VotePosition::class); }
    public function createdBy(): BelongsTo   { return $this->belongsTo(User::class, 'created_by'); }
    public function publishedBy(): BelongsTo { return $this->belongsTo(User::class, 'published_by'); }
    /** The position this election is a re-run of (if any). */
    public function rerunOfPosition(): BelongsTo { return $this->belongsTo(VotePosition::class, 'rerun_of_position_id'); }
}

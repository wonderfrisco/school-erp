<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class PtaMember extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];
    protected $casts = ['joined_at' => 'date'];

    public const ROLES = [
        'chairman' => 'Chairman', 'vice_chairman' => 'Vice Chairman',
        'secretary' => 'Secretary', 'treasurer' => 'Treasurer',
        'financial_secretary' => 'Financial Secretary', 'organizer' => 'Organizer', 'member' => 'Member',
    ];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function dues(): HasMany { return $this->hasMany(PtaDue::class, 'member_id'); }
    public function attendances(): HasMany { return $this->hasMany(PtaMeetingAttendance::class, 'member_id'); }

    public function isExecutive(): bool
    {
        return in_array($this->role, ['chairman', 'vice_chairman', 'secretary', 'treasurer', 'financial_secretary', 'organizer']);
    }

    public function calculateEngagement(): int
    {
        $meetings = $this->attendances()->where('attended', true)->count();
        $dues = $this->dues()->where('status', 'paid')->count();
        return ($meetings * 10) + ($dues * 15);
    }
}

<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Guardian extends Model
{
    use HasSchoolTenant;
    protected $guarded = ['id'];

    // DB uses phone_number; some code uses contact — support both
    protected $appends = ['contact'];

    /**
     * One parent account per family: only the first (primary) guardian of a
     * student may be linked to a user account. A second guardian (or one moved
     * down to second) is always saved without an account link.
     */
    protected static function booted(): void
    {
        static::saving(function (Guardian $g) {
            if ($g->priority !== null && $g->priority !== 'primary') {
                $g->user_id = null;
            }
        });
    }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }

    /** All guardian records for a given user (multi-child) */
    public static function childrenForUser(int $userId): \Illuminate\Database\Eloquent\Collection
    {
        return static::where('user_id', $userId)
            ->with(['student.school','student.class','student.house','student.academicYear'])
            ->orderBy('priority')
            ->get();
    }
    public function parentUser(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function user(): BelongsTo    { return $this->belongsTo(User::class); }

    public function getContactAttribute(): ?string  { return $this->phone_number; }
    public function setContactAttribute(string $v): void { $this->attributes['phone_number'] = $v; }

    // full_name alias → name column
    public function getFullNameAttribute(): ?string  { return $this->attributes['name'] ?? null; }
    public function setFullNameAttribute(string $v): void { $this->attributes['name'] = $v; }

    public function getIsPrimaryAttribute(): bool { return $this->priority === 'primary'; }
}

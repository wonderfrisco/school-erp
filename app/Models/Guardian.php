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

        // The parent's account carries the number PTA texts and code sign-in use.
        static::saved(fn (Guardian $g) => $g->syncAccountPhone());
    }

    /**
     * Keep the linked parent account's phone in step with this record: a new
     * number here replaces the account's, and a newly linked account with no
     * number takes this one. The parent's other children's records that still
     * hold the old number change too. Staff accounts keep their own number.
     */
    public function syncAccountPhone(): void
    {
        $phone = trim((string) $this->phone_number);
        $changed = $this->wasChanged('phone_number') || $this->wasRecentlyCreated;
        if (! $this->user_id || $phone === '' || ! ($changed || $this->wasChanged('user_id'))) {
            return;
        }
        $user = User::find($this->user_id);
        if (! $user || $user->role !== 'parent' || $user->phone === $phone || (! $changed && filled($user->phone))) {
            return;
        }

        $old = (string) $user->phone;
        $user->forceFill(['phone' => $phone])->saveQuietly();
        if ($old !== '') {
            static::withoutGlobalScopes()->where('user_id', $this->user_id)->where('id', '!=', $this->id)
                ->where('phone_number', $old)->update(['phone_number' => $phone]);
        }
    }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }

    /**
     * Students whose first guardian can't be reached by SMS: no phone number,
     * or one that isn't a valid Ghana number (so no SMS, no sign-in code).
     *
     * @return array<int, int>
     */
    public static function unreachableStudentIds(): array
    {
        return static::where('priority', 'primary')->toBase()->get(['student_id', 'phone_number'])
            ->reject(fn ($g) => \App\Support\PhoneNumber::firstGhana($g->phone_number))
            ->pluck('student_id')->unique()->values()->all();
    }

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

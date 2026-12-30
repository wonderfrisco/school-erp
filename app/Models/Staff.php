<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Staff extends Model {
    use HasFactory, HasSchoolTenant, SoftDeletes;
    protected $fillable = [
        'school_id','user_id','staff_number','full_name','photo','gender',
        'date_of_birth','phone_number','email','department_id','employment_type',
        'specialization','emergency_contact_phone','class_id','house_id',
        'status','joining_date','address','ghana_card_number'
    ];
    protected $casts = ['date_of_birth'=>'date','joining_date'=>'date'];

    public function getFullNameAttribute(): string {
        if (!empty($this->attributes['full_name'])) return $this->attributes['full_name'];
        return trim(($this->attributes['first_name'] ?? '') . ' ' . ($this->attributes['last_name'] ?? ''));
    }

    /** Resolves department name from the BelongsTo relation without column/relation name conflict. */
    public function getDepartmentNameAttribute(): ?string
    {
        if ($this->relationLoaded('department')) {
            return $this->relations['department']?->name;
        }
        if ($this->department_id) {
            return $this->department()->first()?->name;
        }
        return null;
    }

    /** Initials (up to 2 letters) for avatar display. */
    public function getInitialsAttribute(): string
    {
        return collect(explode(' ', $this->full_name))
            ->map(fn($w) => strtoupper(substr($w, 0, 1)))
            ->filter()
            ->take(2)
            ->implode('');
    }

    /** Human-readable tenure from joining_date. */
    public function getTenureAttribute(): ?string
    {
        if (!$this->joining_date) return null;
        $diff = $this->joining_date->diff(now());
        if ($diff->y > 0) {
            return $diff->y . ' yr' . ($diff->y > 1 ? 's' : '')
                . ($diff->m > 0 ? ', ' . $diff->m . ' mo' : '');
        }
        if ($diff->m > 0) {
            return $diff->m . ' month' . ($diff->m > 1 ? 's' : '');
        }
        return $diff->days . ' days';
    }

    public function school(): BelongsTo     { return $this->belongsTo(School::class); }
    public function user(): BelongsTo       { return $this->belongsTo(User::class); }
    public function class(): BelongsTo      { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function house(): BelongsTo      { return $this->belongsTo(House::class); }
    public function department(): BelongsTo { return $this->belongsTo(Department::class); }
    public function subjects(): HasMany            { return $this->hasMany(StaffSubject::class); }
    public function coordinatedSubjects(): HasMany { return $this->hasMany(CoordinatorSubject::class); }
    public function leaveApplications(): HasMany { return $this->hasMany(LeaveApplication::class); }
    public function leaveBalances(): HasMany     { return $this->hasMany(LeaveBalance::class); }
    public function attendances(): HasMany       { return $this->hasMany(Attendance::class); }

    /**
     * Options for the searchable staff picker (admin.partials.staff-picker).
     * The picker posts a user id, so staff without a login account are listed
     * but disabled. $current: users already assigned (e.g. a HOD who has since
     * left) stay selectable, so editing a record never clears them by accident.
     *
     * With $byStaff the picker posts a staff id instead (e.g. a housemaster),
     * so every staff member can be picked and $current holds Staff records.
     *
     * @param  \Illuminate\Support\Collection<int, Staff>  $staff
     * @param  iterable<\App\Models\User|Staff>  $current
     */
    public static function pickerOptions(\Illuminate\Support\Collection $staff, iterable $current = [], bool $byStaff = false): \Illuminate\Support\Collection
    {
        $sub = fn ($s) => collect([$s->staff_number, $s->department])->filter()->implode(' · ') ?: 'Staff';
        $options = $staff->map(fn ($s) => [
            'id'       => $byStaff ? $s->id : ($s->user_id ?: 'staff-' . $s->id),
            'name'     => $s->full_name,
            'sub'      => $sub($s),
            'disabled' => ! $byStaff && ! $s->user_id,
        ]);
        $listed = $byStaff ? $staff->pluck('id')->all() : $staff->pluck('user_id')->filter()->all();
        foreach (collect($current)->filter()->unique('id') as $u) {
            if (! in_array($u->id, $listed, true)) {
                $options->push(['id' => $u->id, 'name' => $byStaff ? $u->full_name : $u->name,
                    'sub' => 'Currently assigned', 'disabled' => false]);
            }
        }

        return $options->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();
    }
}

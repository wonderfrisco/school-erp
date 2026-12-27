<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens, HasRoles, SoftDeletes;

    protected $fillable = [
        'school_id', 'name', 'username', 'email', 'phone', 'role',
        'password', 'is_active', 'force_password_change',
        'deactivated_at', 'deactivated_by',
        'failed_login_attempts', 'locked_until',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',
        'deactivated_at' => 'datetime',
        'locked_until' => 'datetime',
        'failed_login_attempts'   => 'integer',
        'force_password_change'   => 'boolean',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function preference(): HasOne
    {
        return $this->hasOne(UserPreference::class);
    }

    public function loginHistories(): HasMany
    {
        return $this->hasMany(LoginHistory::class)->orderByDesc('login_at');
    }

    public function studentProfile(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function staffProfile(): HasOne
    {
        return $this->hasOne(Staff::class);
    }

    /**
     * Check if account is locked.
     */
    public function isParent(): bool { return $this->role === 'parent'; }
    public function isAdmin(): bool  { return !in_array($this->role, ['parent','student','alumni']); }
    public function isAlumni(): bool { return $this->role === 'alumni'; }
    public function isLocked(): bool
    {
        if ($this->locked_until === null) {
            return false;
        }
        return $this->locked_until->isFuture();
    }

    /**
     * Check if user is deactivated.
     */
    public function isDeactivated(): bool
    {
        return !$this->is_active;
    }

    /**
     * Increment failed login attempts; lock after 5.
     */
    public function incrementFailedLogins(): void
    {
        $this->increment('failed_login_attempts');

        if ($this->failed_login_attempts >= 5) {
            $this->update(['locked_until' => now()->addMinutes(30)]);
        }
    }

    /**
     * Reset failed login attempts on successful login.
     */
    public function resetFailedLogins(): void
    {
        $this->update(['failed_login_attempts' => 0, 'locked_until' => null]);
    }

    /**
     * Get the user's theme preference.
     */
    public function getThemeAttribute(): string
    {
        return $this->preference?->theme ?? 'light';
    }

    /**
     * Full role name for display.
     */
    public function getPrimaryRoleAttribute(): string
    {
        return $this->getRoleNames()->first() ?? 'No Role';
    }

    // ── House access scoping ───────────────────────────────────────────────

    /** Memoised house-access descriptor (resolved once per request). */
    private ?array $_houseAccess = null;

    /**
     * Describes which houses this user may see/manage. Consumed by
     * House::scopeAccessibleBy() and House::accessibleBy().
     *
     *   ['mode' => 'all']                              — unrestricted (admins, headmaster)
     *   ['mode' => 'genders', 'genders' => [...]]      — senior house staff (gender-wide)
     *   ['mode' => 'houses',  'house_ids' => [...]]     — junior house staff (assigned house only)
     */
    public function houseAccess(): array
    {
        return $this->_houseAccess ??= $this->resolveHouseAccess();
    }

    /** Roles whose holders always see every house, regardless of any house role they also hold. */
    private const HOUSE_ADMIN_ROLES = ['super_admin', 'school_admin', 'headmaster', 'assistant_headmaster'];

    private function resolveHouseAccess(): array
    {
        // Administrative roles are never restricted by a house overlay. This must
        // be checked first so a headmaster who also holds a house role keeps
        // school-wide access.
        if ($this->hasAnyRole(self::HOUSE_ADMIN_ROLES)) {
            return ['mode' => 'all'];
        }

        // Senior house staff oversee every house of their gender (mixed houses
        // are co-managed by both senior roles).
        if ($this->hasRole('senior_house_master')) {
            return ['mode' => 'genders', 'genders' => ['male', 'mixed']];
        }
        if ($this->hasRole('senior_house_mistress')) {
            return ['mode' => 'genders', 'genders' => ['female', 'mixed']];
        }

        // Junior house staff are scoped to the single house they are assigned to.
        // An unassigned junior sees no houses (empty id set).
        if ($this->hasAnyRole(['house_master', 'house_mistress'])) {
            $houseId = $this->staffProfile?->house_id;
            return ['mode' => 'houses', 'house_ids' => $houseId ? [(int) $houseId] : []];
        }

        // Admins, headmaster, and anyone else with view_houses: unrestricted.
        return ['mode' => 'all'];
    }

    /** Gender values this user may create/manage houses for, or null if unrestricted. */
    public function allowedHouseGenders(): ?array
    {
        $access = $this->houseAccess();
        return $access['mode'] === 'genders' ? $access['genders'] : null;
    }

    // ── Class access scoping ───────────────────────────────────────────────

    /** Roles whose holders always see every class, regardless of any teaching role they hold. */
    private const CLASS_ADMIN_ROLES = ['super_admin', 'school_admin', 'headmaster', 'assistant_headmaster'];

    private ?array $_classAccess = null;

    /**
     * Describes which classes this user may view. Consumed by
     * SchoolClass::scopeAccessibleBy() and SchoolClass::accessibleBy().
     *
     *   ['mode' => 'all']                            — unrestricted (admins, cross-class staff)
     *   ['mode' => 'classes', 'class_ids' => [...]]  — class teacher (their form class only)
     */
    public function classAccess(): array
    {
        return $this->_classAccess ??= $this->resolveClassAccess();
    }

    private function resolveClassAccess(): array
    {
        // Admins are never restricted.
        if ($this->hasAnyRole(self::CLASS_ADMIN_ROLES)) {
            return ['mode' => 'all'];
        }

        // A class teacher is scoped to the single class they are assigned to.
        // Subject teachers / HODs work across classes and remain unrestricted.
        if ($this->hasRole('class_teacher') && !$this->hasAnyRole(['hod', 'subject_coordinator'])) {
            $classId = $this->staffProfile?->class_id;
            return ['mode' => 'classes', 'class_ids' => $classId ? [(int) $classId] : []];
        }

        return ['mode' => 'all'];
    }
}

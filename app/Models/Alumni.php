<?php
namespace App\Models;

use App\Support\PhoneNumber;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Alumni extends Model
{
    use HasSchoolTenant;

    public const STATUS_ACTIVE   = 'active';
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_PENDING  = 'pending';

    public const SOURCE_GRADUATION  = 'graduation';
    public const SOURCE_SELF_SIGNUP = 'self_signup';
    public const SOURCE_MANUAL      = 'manual';
    public const SOURCE_IMPORT      = 'import';

    protected $table   = 'alumni';
    protected $guarded = ['id'];

    /** Mirror the column defaults so new, unsaved-then-unreloaded models behave the same. */
    protected $attributes = [
        'directory_visible' => false,
    ];

    protected $casts = [
        'contact_verified_at' => 'datetime',
        'consent_at'          => 'datetime',
        'last_login_at'       => 'datetime',
        'signup_details'      => 'array',
        'privacy'             => 'array',
        'directory_visible'   => 'boolean',
        'removal_requested_at'=> 'datetime',
    ];

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function user(): BelongsTo    { return $this->belongsTo(User::class); }
    public function school(): BelongsTo  { return $this->belongsTo(School::class); }
    public function house(): BelongsTo   { return $this->belongsTo(House::class); }
    public function region(): BelongsTo  { return $this->belongsTo(GhanaRegion::class, 'region_id'); }

    public function duePayments(): HasMany
    {
        return $this->hasMany(AlumniDuePayment::class);
    }

    public function donations(): HasMany
    {
        return $this->hasMany(AlumniDonation::class);
    }

    public function mentor(): HasOne
    {
        return $this->hasOne(AlumniMentor::class);
    }

    public function opportunities(): HasMany
    {
        return $this->hasMany(AlumniOpportunity::class);
    }

    public function offices(): HasMany
    {
        return $this->hasMany(AlumniOfficer::class);
    }

    public function education(): HasMany
    {
        return $this->hasMany(AlumniEducation::class)->orderByDesc('end_year')->orderByDesc('start_year');
    }

    /** One privacy switch, falling back to the defaults in config/school-erp.php. */
    public function shows(string $key): bool
    {
        $defaults = config('school-erp.alumni.privacy_defaults', []);

        return (bool) (($this->privacy ?? [])[$key] ?? $defaults[$key] ?? false);
    }

    /** Listed in the portal directory, for other alumni to find. */
    public function isListed(): bool
    {
        return $this->directory_visible && $this->status === self::STATUS_ACTIVE;
    }

    /** "Accra, Greater Accra" / "London, United Kingdom" — whatever is filled in. */
    public function locationLabel(): ?string
    {
        $place = $this->region?->name ?? ($this->country && strcasecmp($this->country, 'Ghana') !== 0 ? $this->country : null);

        return collect([$this->current_location, $place])->filter()->unique()->implode(', ') ?: null;
    }

    /** "Software Engineer at MTN Ghana" — whatever is filled in. */
    public function workLabel(): ?string
    {
        $title = $this->job_title ?: $this->current_occupation;

        return match (true) {
            $title && $this->employer => "{$title} at {$this->employer}",
            default                   => $title ?: $this->employer,
        };
    }

    /** Everyone except sign-ups still awaiting approval. */
    public function scopeConfirmed($query)
    {
        return $query->where($this->getTable().'.status', '!=', self::STATUS_PENDING);
    }

    public function scopePending($query)
    {
        return $query->where($this->getTable().'.status', self::STATUS_PENDING);
    }

    public function isPending(): bool { return $this->status === self::STATUS_PENDING; }

    public function isContactVerified(): bool { return $this->contact_verified_at !== null; }

    /** Phone in +233 format, or null when missing/invalid. */
    public function smsPhone(): ?string
    {
        return $this->phone_number ? PhoneNumber::normalizeGhana((string) $this->phone_number) : null;
    }
}

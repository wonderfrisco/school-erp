<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class AcademicYear extends Model {
    use HasFactory, HasSchoolTenant;
    protected $fillable = ['school_id','name','start_date','end_date','is_active'];
    protected $casts = ['start_date'=>'date','end_date'=>'date','is_active'=>'boolean'];

    public function school(): BelongsTo { return $this->belongsTo(School::class); }

    public function getFormattedNameAttribute(): string
    {
        $format = school_setting('academic_year_format', 'slash');
        $name = $this->name ?? '';
        return match ($format) {
            'dash'   => str_replace('/', '-', $name),
            'single' => (string) (preg_match('/\d{4}$/', $name, $m) ? $m[0] : $name),
            default  => $name,
        };
    }
    public function terms(): HasMany { return $this->hasMany(Term::class); }
    public function activeTerm() { return $this->hasOne(Term::class)->where('is_active',true); }
    public function students(): HasMany { return $this->hasMany(Student::class); }

    /**
     * Return the active academic year for the current school (web-request context).
     * Resolved once per request via a singleton binding — 34 controllers call this
     * per request; without caching that is 34 redundant DB round-trips.
     *
     * In jobs/queue HasSchoolTenant is not applied; use an explicit school_id query.
     */
    public static function current(): ?static
    {
        $key = 'active_academic_year_' . (auth()->user()?->school_id ?? 'none');

        if (app()->bound($key)) {
            return app($key);
        }

        $year = static::where('is_active', true)->first();
        app()->instance($key, $year);

        return $year;
    }

    /**
     * Flush the request-level cache for the active year.
     * Must be called whenever is_active changes (activate/deactivate).
     */
    public static function flushCurrentCache(?int $schoolId = null): void
    {
        $sid = $schoolId ?? auth()->user()?->school_id ?? 'none';
        if (app()->bound("active_academic_year_{$sid}")) {
            app()->forgetInstance("active_academic_year_{$sid}");
        }
    }

    /**
     * Deactivate all other years for this school, then mark this one active.
     * Wrapped in a transaction so the two updates are atomic.
     */
    public function activate(): void
    {
        DB::transaction(function () {
            static::where('school_id', $this->school_id)->update(['is_active' => false]);
            $this->update(['is_active' => true]);
        });

        // Flush so subsequent current() calls in this request return the new value
        static::flushCurrentCache($this->school_id);
    }
}

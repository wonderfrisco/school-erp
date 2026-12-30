<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Color extends Model {
    use HasFactory, HasSchoolTenant;
    protected $fillable = ['school_id','name','hex_code'];
    public function school(): BelongsTo { return $this->belongsTo(School::class); }
    public function houses() { return $this->hasMany(House::class); }

    /** Common house colours, given to a school the first time it has none. */
    public const DEFAULTS = [
        'Red' => '#dc2626', 'Blue' => '#2563eb', 'Green' => '#16a34a', 'Yellow' => '#eab308',
        'Purple' => '#7c3aed', 'Orange' => '#ea580c', 'Pink' => '#db2777', 'Maroon' => '#7f1d1d',
        'Navy' => '#1e3a8a', 'Sky Blue' => '#0ea5e9', 'Gold' => '#ca8a04', 'Brown' => '#92400e',
        'Grey' => '#6b7280', 'Black' => '#111827',
    ];

    /** The school's house colours, creating the default palette if it has none yet. */
    public static function paletteFor(int $schoolId): \Illuminate\Database\Eloquent\Collection
    {
        if (! static::withoutGlobalScopes()->where('school_id', $schoolId)->exists()) {
            foreach (self::DEFAULTS as $name => $hex) {
                static::withoutGlobalScopes()->create(['school_id' => $schoolId, 'name' => $name, 'hex_code' => $hex]);
            }
        }

        return static::withoutGlobalScopes()->where('school_id', $schoolId)->orderBy('id')->get();
    }

    /** A custom colour picked on a house form: reuse the school's colour with that hex, or add it. */
    public static function custom(int $schoolId, string $hex, ?string $name = null): self
    {
        $hex = strtolower($hex);

        return static::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $schoolId, 'hex_code' => $hex],
            ['name' => trim((string) $name) !== '' ? trim($name) : strtoupper($hex)]
        );
    }
}

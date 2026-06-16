<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Gender extends Model
{
    protected $table   = 'genders';
    protected $guarded = ['id'];

    // Constants for easy use in code
    const MALE   = 1;
    const FEMALE = 2;
    const MIXED  = 3;
    const OTHER  = 4;

    public function students(): HasMany  { return $this->hasMany(Student::class); }
    public function staff(): HasMany     { return $this->hasMany(Staff::class); }
    public function houses(): HasMany    { return $this->hasMany(House::class); }

    /** Resolve gender_id from any string input */
    public static function idFrom(string $val): int
    {
        return match(strtolower(trim($val))) {
            'male',   'm', 'boy',  'boys'  => self::MALE,
            'female', 'f', 'girl', 'girls' => self::FEMALE,
            'mixed'                         => self::MIXED,
            default                         => self::OTHER,
        };
    }

    /** Badge Tailwind classes */
    public function badgeClass(): string
    {
        return match($this->id) {
            self::MALE   => 'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-400',
            self::FEMALE => 'bg-pink-100 text-pink-700 dark:bg-pink-500/15 dark:text-pink-400',
            self::MIXED  => 'bg-purple-100 text-purple-700 dark:bg-purple-500/15 dark:text-purple-400',
            default      => 'bg-gray-100 text-gray-600 dark:bg-white/5 dark:text-gray-400',
        };
    }

    /** Options for <select> — excludes mixed and other by default */
    public static function selectOptions(bool $includeMixed = false): array
    {
        $query = self::orderBy('sort_order');
        if (!$includeMixed) $query->whereIn('id', [self::MALE, self::FEMALE]);
        return $query->pluck('label', 'id')->toArray();
    }
}

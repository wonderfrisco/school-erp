<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;

/** Optional details for a graduation year. Members are the alumni of that year. */
class AlumniYearGroup extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];

    public function displayName(): string
    {
        return $this->name ? "Class of {$this->graduation_year} · {$this->name}" : "Class of {$this->graduation_year}";
    }

    /** Year group row for a year, without saving one until there is something to store. */
    public static function forYear(string $year): self
    {
        return static::firstOrNew(['graduation_year' => $year]);
    }
}

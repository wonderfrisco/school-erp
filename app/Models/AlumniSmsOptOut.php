<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A phone number that must not receive alumni bulk SMS (login codes still go). */
class AlumniSmsOptOut extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];

    public function alumni(): BelongsTo { return $this->belongsTo(Alumni::class); }
}

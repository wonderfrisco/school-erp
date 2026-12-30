<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A number the school must not bulk-text, whichever audience it turns up in. */
class SmsOptOut extends Model
{
    use HasSchoolTenant;

    protected $fillable = ['school_id', 'phone', 'name', 'reason', 'created_by'];

    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}

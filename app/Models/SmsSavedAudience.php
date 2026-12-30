<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;

/** A named audience (who + filters) to reuse in the bulk SMS builder. */
class SmsSavedAudience extends Model
{
    use HasSchoolTenant;

    protected $fillable = ['school_id', 'name', 'audience', 'created_by'];

    protected $casts = ['audience' => 'array'];
}

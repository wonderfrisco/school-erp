<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimetableVersion extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];
    protected $casts = ['snapshot' => 'array'];

    public function term(): BelongsTo { return $this->belongsTo(Term::class); }
    public function createdBy(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}

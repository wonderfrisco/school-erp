<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsTemplate extends Model
{
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts = ['config' => 'array'];

    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}

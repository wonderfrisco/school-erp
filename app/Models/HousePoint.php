<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HousePoint extends Model
{
    use HasSchoolTenant;

    protected $fillable = [
        'school_id', 'house_id', 'awarded_by',
        'points', 'category', 'description', 'awarded_at',
    ];

    protected $casts = [
        'points'     => 'integer',
        'awarded_at' => 'date',
    ];

    public function house(): BelongsTo    { return $this->belongsTo(House::class); }
    public function awardedBy(): BelongsTo { return $this->belongsTo(User::class, 'awarded_by'); }
}

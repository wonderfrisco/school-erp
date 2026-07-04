<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class ExamSchedule extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];
    protected $casts = ['start_date' => 'date', 'end_date' => 'date'];

    public function term(): BelongsTo { return $this->belongsTo(Term::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function slots(): HasMany { return $this->hasMany(ExamSlot::class, 'schedule_id'); }

    public function daysCount(): int { return $this->start_date->diffInDays($this->end_date) + 1; }
}

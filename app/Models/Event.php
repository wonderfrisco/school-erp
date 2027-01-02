<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Event extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = ['event_date' => 'date', 'end_date' => 'date', 'reminder_sent' => 'boolean'];

    public function createdBy(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}

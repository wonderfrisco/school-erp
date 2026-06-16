<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Alias — actual model is Event.php; this exists for backward compat
class SchoolEvent extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $table   = 'events';
    protected $casts   = ['event_date' => 'date', 'reminder_sent' => 'boolean'];

    public function createdBy(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}

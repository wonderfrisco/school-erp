<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsLog extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = ['sent_at' => 'datetime'];

    public function sender(): BelongsTo { return $this->belongsTo(User::class, 'sender_id'); }
    public function school(): BelongsTo { return $this->belongsTo(School::class); }
}

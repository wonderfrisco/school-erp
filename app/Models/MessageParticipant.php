<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessageParticipant extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = ['last_read_at' => 'datetime'];

    public function thread(): BelongsTo { return $this->belongsTo(MessageThread::class, 'message_thread_id'); }
    public function user(): BelongsTo   { return $this->belongsTo(User::class); }
}

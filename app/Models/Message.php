<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Message extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];

    public function thread(): BelongsTo       { return $this->belongsTo(MessageThread::class, 'message_thread_id'); }
    public function sender(): BelongsTo       { return $this->belongsTo(User::class, 'sender_id'); }
    public function attachments(): HasMany    { return $this->hasMany(MessageAttachment::class); }
}

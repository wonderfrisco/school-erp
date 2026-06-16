<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MessageThread extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];

    public function createdBy(): BelongsTo      { return $this->belongsTo(User::class, 'created_by'); }
    public function messages(): HasMany         { return $this->hasMany(Message::class); }
    public function participants(): HasMany     { return $this->hasMany(MessageParticipant::class); }
    public function latestMessage()             { return $this->hasOne(Message::class)->latestOfMany(); }
}

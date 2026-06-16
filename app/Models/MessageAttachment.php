<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessageAttachment extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];

    public function message(): BelongsTo { return $this->belongsTo(Message::class); }
}

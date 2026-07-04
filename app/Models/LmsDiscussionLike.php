<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsDiscussionLike extends Model
{
    protected $guarded = ['id'];
    public $timestamps = false;

    public function reply(): BelongsTo { return $this->belongsTo(LmsDiscussionReply::class, 'reply_id'); }
    public function user(): BelongsTo  { return $this->belongsTo(\App\Models\User::class); }
}

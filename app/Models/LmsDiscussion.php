<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class LmsDiscussion extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['is_pinned' => 'boolean', 'is_locked' => 'boolean', 'is_announcement' => 'boolean', 'last_reply_at' => 'datetime'];

    public function course(): BelongsTo { return $this->belongsTo(LmsCourse::class, 'course_id'); }
    public function author(): BelongsTo { return $this->belongsTo(User::class, 'author_id'); }
    public function replies(): HasMany { return $this->hasMany(LmsDiscussionReply::class, 'discussion_id'); }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class LmsDiscussionReply extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['is_best_answer' => 'boolean'];

    public function discussion(): BelongsTo { return $this->belongsTo(LmsDiscussion::class, 'discussion_id'); }
    public function author(): BelongsTo { return $this->belongsTo(User::class, 'author_id'); }
    public function parent(): BelongsTo { return $this->belongsTo(self::class, 'parent_id'); }
    public function children(): HasMany { return $this->hasMany(self::class, 'parent_id'); }
}

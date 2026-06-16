<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts = [
        'published_at' => 'datetime',
        'expires_at'   => 'datetime',
        'send_sms'     => 'boolean',
        'send_email'   => 'boolean',
        'is_urgent'    => 'boolean',
    ];

    public function getStatusAttribute(): string
    {
        if (!$this->published_at || $this->published_at->isFuture()) return 'scheduled';
        if ($this->expires_at && $this->expires_at->isPast())        return 'expired';
        return 'active';
    }

    public function createdBy(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function school(): BelongsTo    { return $this->belongsTo(School::class); }

    public function getIsActiveAttribute(): bool {
        if (!$this->published_at || $this->published_at->isFuture()) return false;
        return !$this->expires_at || $this->expires_at->isFuture();
    }
}

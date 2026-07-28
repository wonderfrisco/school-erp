<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Visitor extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];

    protected $casts = [
        'checked_in_at' => 'datetime',
        'checked_out_at' => 'datetime',
    ];

    public const STATUSES = [
        'checked_in' => 'On Site',
        'checked_out' => 'Checked Out',
    ];

    public function host(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'host_staff_id');
    }

    public function checkedInBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    public function checkedOutBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_out_by');
    }

    public function isOnSite(): bool
    {
        return $this->status === 'checked_in';
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'checked_in' => 'green',
            'checked_out' => 'gray',
            default => 'gray',
        };
    }
}

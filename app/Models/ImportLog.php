<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportLog extends Model
{
    protected $fillable = [
        'school_id', 'user_id', 'type', 'filename', 'file_path',
        'total_rows', 'saved_rows', 'error_count', 'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getTypeLabel(): string
    {
        return match ($this->type) {
            'ges' => 'GES / CSSPS',
            'protocol' => 'Protocol List',
            'full' => 'Full Migration',
            default => ucfirst($this->type),
        };
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LibraryStockAuditItem extends Model
{
    protected $guarded = ['id'];

    public function audit(): BelongsTo { return $this->belongsTo(LibraryStockAudit::class, 'audit_id'); }
    public function book(): BelongsTo { return $this->belongsTo(Book::class); }
}

<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsResource extends Model
{
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts = ['is_public' => 'boolean'];

    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    public function uploader(): BelongsTo { return $this->belongsTo(User::class, 'uploaded_by'); }

    public function sizeFormatted(): string
    {
        $b = $this->file_size;
        if ($b >= 1048576) return round($b / 1048576, 1) . ' MB';
        if ($b >= 1024) return round($b / 1024) . ' KB';
        return $b . ' B';
    }
}

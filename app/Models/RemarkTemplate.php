<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RemarkTemplate extends Model
{
    use HasSchoolTenant;

    protected $fillable = ['school_id', 'type', 'body', 'sort_order', 'is_active'];
    protected $casts    = ['is_active' => 'boolean', 'sort_order' => 'integer'];

    public function school(): BelongsTo { return $this->belongsTo(School::class); }

    /** Ordered active templates for a given type. */
    public static function forType(string $type): \Illuminate\Database\Eloquent\Collection
    {
        return static::where('type', $type)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }
}

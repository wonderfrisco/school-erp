<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryVendor extends Model
{
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts = ['is_active' => 'boolean'];

    public function batches(): HasMany { return $this->hasMany(InventoryBatch::class); }
    public function reorderRequests(): HasMany { return $this->hasMany(InventoryReorderRequest::class); }
}

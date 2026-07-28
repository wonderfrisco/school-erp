<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class InventoryCategory extends Model {
    use HasFactory, HasSchoolTenant;
    protected $guarded = ['id'];
    public function items(): HasMany { return $this->hasMany(InventoryItem::class, 'inventory_category_id'); }
}

<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransportRoute extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = ['stops' => 'array', 'is_active' => 'boolean'];

    public function allocations(): HasMany { return $this->hasMany(TransportAllocation::class); }
    public function students(): HasMany    { return $this->hasMany(TransportAllocation::class)->where('is_active', true); }

    // route_name is the DB column; provide a 'name' alias for convenience
    public function getNameAttribute(): ?string { return $this->route_name; }

    public function getOccupancyCountAttribute(): int {
        return $this->allocations()->where('is_active', true)->count();
    }
}

<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeCategory extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = ['is_compulsory' => 'boolean', 'is_active' => 'boolean'];

    public function schedules(): HasMany { return $this->hasMany(FeeSchedule::class); }
}

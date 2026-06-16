<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeaveType extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = ['requires_documentation' => 'boolean', 'is_active' => 'boolean'];

    public function applications(): HasMany { return $this->hasMany(LeaveApplication::class); }
    public function balances(): HasMany     { return $this->hasMany(LeaveBalance::class); }
}

<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DisciplineOffense extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];

    public function records(): HasMany { return $this->hasMany(DisciplineRecord::class, 'discipline_offense_id'); }
}

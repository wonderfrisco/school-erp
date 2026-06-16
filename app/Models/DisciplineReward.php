<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisciplineReward extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = ['award_date' => 'date'];

    public function student(): BelongsTo   { return $this->belongsTo(Student::class); }
    public function awardedBy(): BelongsTo { return $this->belongsTo(User::class, 'awarded_by'); }
}

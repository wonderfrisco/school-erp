<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SickBayVisit extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = [
        'visit_date'           => 'date',
        'discharge_date'       => 'date',
        'referred_to_hospital' => 'boolean',
    ];

    public function student(): BelongsTo       { return $this->belongsTo(Student::class); }
    public function attendingStaff(): BelongsTo { return $this->belongsTo(Staff::class, 'attending_staff_id'); }
    public function getIsAdmittedAttribute(): bool { return is_null($this->discharge_date); }
}

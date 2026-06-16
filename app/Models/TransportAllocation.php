<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportAllocation extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = ['allocated_date' => 'date', 'is_active' => 'boolean'];

    public function student(): BelongsTo       { return $this->belongsTo(Student::class); }
    public function route(): BelongsTo         { return $this->belongsTo(TransportRoute::class, 'transport_route_id'); }
    public function academicYear(): BelongsTo  { return $this->belongsTo(AcademicYear::class); }
}

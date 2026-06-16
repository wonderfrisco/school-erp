<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class IdCard extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = ['generated_at' => 'datetime'];

    public function generatedBy(): BelongsTo   { return $this->belongsTo(User::class, 'generated_by'); }
    public function academicYear(): BelongsTo  { return $this->belongsTo(AcademicYear::class); }
    // Polymorphic via cardholder_type / cardholder_id
    public function student(): BelongsTo { return $this->belongsTo(Student::class, 'cardholder_id'); }
    public function staff(): BelongsTo   { return $this->belongsTo(Staff::class, 'cardholder_id'); }
}

<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model {
    use HasFactory, HasSchoolTenant;
    protected $fillable = ['school_id','name','code','type','program','level','is_active','department_id','coordinator_id'];
    protected $casts = ['is_active'=>'boolean'];
    public function school(): BelongsTo        { return $this->belongsTo(School::class); }
    public function department(): BelongsTo    { return $this->belongsTo(Department::class); }
    public function coordinator(): BelongsTo   { return $this->belongsTo(User::class, 'coordinator_id'); }
    public function grades(): HasMany          { return $this->hasMany(Grade::class); }
    public function staffAssignments(): HasMany { return $this->hasMany(StaffSubject::class); }
    /** Pivot rows linking this subject to classes — enables withCount('classSubjects') */
    public function classSubjects(): HasMany   { return $this->hasMany(ClassSubject::class); }
}

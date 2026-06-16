<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Stream extends Model {
    use HasSchoolTenant;
    protected $fillable = ['school_id','class_id','name','capacity','is_active'];
    protected $casts = ['is_active'=>'boolean','capacity'=>'integer'];
    public function school(): BelongsTo { return $this->belongsTo(School::class); }
    public function class(): BelongsTo { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function students() { return $this->hasMany(Student::class); }
}

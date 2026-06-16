<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Alumni extends Model {
    use HasSchoolTenant;
    protected $table   = 'alumni';
    protected $guarded = ['id'];

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function user(): BelongsTo    { return $this->belongsTo(User::class); }
    public function school(): BelongsTo  { return $this->belongsTo(School::class); }
}

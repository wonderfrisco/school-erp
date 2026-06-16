<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolHoliday extends Model {
    use HasSchoolTenant;
    protected $fillable = ['school_id','term_id','date','name','created_by'];
    protected $casts    = ['date' => 'date'];

    public function term(): BelongsTo { return $this->belongsTo(Term::class); }
    public function createdBy(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}

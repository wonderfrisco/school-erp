<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolProspectus extends Model
{
    use HasSchoolTenant;

    protected $table   = 'school_prospectus'; // NOT pluralized
    protected $guarded = ['id'];
    protected $casts   = ['uploaded_at' => 'datetime'];

    public function gender(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Gender::class);
    }

    public function uploadedBy(): BelongsTo { return $this->belongsTo(User::class, 'uploaded_by'); }
    public function school(): BelongsTo     { return $this->belongsTo(School::class); }
}

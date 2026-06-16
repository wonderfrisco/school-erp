<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Certificate extends Model {
    use HasSchoolTenant, SoftDeletes;
    protected $guarded = ['id'];
    protected $casts   = [
        'requested_at' => 'datetime', 'approved_at'  => 'datetime',
        'generated_at' => 'datetime', 'downloaded_at' => 'datetime',
        'deleted_at'   => 'datetime',
    ];

    public function revokedBy(): BelongsTo { return $this->belongsTo(User::class, 'revoked_by'); }

    public function student(): BelongsTo      { return $this->belongsTo(Student::class); }
    public function academicYear(): BelongsTo  { return $this->belongsTo(AcademicYear::class); }
    public function requestedBy(): BelongsTo   { return $this->belongsTo(User::class, 'requested_by'); }
    public function approvedBy(): BelongsTo    { return $this->belongsTo(User::class, 'approved_by'); }
}

<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CertificateRequest extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $table   = 'transcript_requests';
    protected $casts   = [
        'requested_at' => 'datetime', 'approved_at' => 'datetime',
        'generated_at' => 'datetime', 'downloaded_at' => 'datetime',
    ];

    public function student(): BelongsTo     { return $this->belongsTo(Student::class); }
    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
    public function requestedBy(): BelongsTo  { return $this->belongsTo(User::class, 'requested_by'); }
    public function approvedBy(): BelongsTo   { return $this->belongsTo(User::class, 'approved_by'); }
}

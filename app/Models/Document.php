<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = ['reviewed_at' => 'datetime', 'can_reupload' => 'boolean'];

    public function student(): BelongsTo      { return $this->belongsTo(Student::class); }
    public function documentType(): BelongsTo  { return $this->belongsTo(DocumentType::class); }
    public function reviewedBy(): BelongsTo    { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function uploadedBy(): BelongsTo    { return $this->belongsTo(User::class, 'uploaded_by'); }

    // original_filename is the DB column; file_name is an alias
    public function getFileNameAttribute(): string  { return $this->original_filename ?? basename($this->file_path ?? ''); }
    public function getIsApprovedAttribute(): bool   { return $this->status === 'approved'; }
    public function getUploadedAtAttribute()         { return $this->created_at; }
    public function getIsPendingAttribute(): bool    { return $this->status === 'pending'; }
    public function getIsRejectedAttribute(): bool   { return $this->status === 'rejected'; }
    public function getReviewNoteAttribute(): ?string { return $this->rejection_note; }
}

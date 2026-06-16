<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Letter extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = ['received_date' => 'date', 'responded_at' => 'datetime', 'notified_at' => 'datetime'];

    public function relatedStudent(): BelongsTo { return $this->belongsTo(Student::class, 'related_student_id'); }
    public function relatedStaff(): BelongsTo   { return $this->belongsTo(Staff::class, 'related_staff_id'); }
    public function receivedBy(): BelongsTo     { return $this->belongsTo(User::class, 'received_by'); }
    public function assignedTo(): BelongsTo     { return $this->belongsTo(User::class, 'assigned_to'); }
    public function respondedBy(): BelongsTo    { return $this->belongsTo(User::class, 'responded_by'); }
    public function attachments(): HasMany      { return $this->hasMany(LetterAttachment::class); }

    public function getIsPendingAttribute(): bool { return in_array($this->status, ['received', 'under_review']); }
}

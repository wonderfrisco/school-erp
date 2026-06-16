<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentDownload extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = ['is_visible' => 'boolean', 'uploaded_at' => 'datetime', 'generated_at' => 'datetime'];

    public function student(): BelongsTo    { return $this->belongsTo(Student::class); }
    public function uploadedBy(): BelongsTo { return $this->belongsTo(User::class, 'uploaded_by'); }
}

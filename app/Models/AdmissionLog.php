<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdmissionLog extends Model
{
    protected $fillable = ['student_id','school_id','event','description','performed_by'];

    public function student(): BelongsTo    { return $this->belongsTo(Student::class); }
    public function performedBy(): BelongsTo{ return $this->belongsTo(User::class, 'performed_by'); }

    /** Convenience logger */
    public static function record(Student $student, string $event, string $description = '', ?int $performedBy = null): void
    {
        try {
            static::create([
                'student_id'   => $student->id,
                'school_id'    => $student->school_id,
                'event'        => $event,
                'description'  => $description,
                'performed_by' => $performedBy ?? auth()->id(),
            ]);
        } catch (\Throwable) {}
    }
}

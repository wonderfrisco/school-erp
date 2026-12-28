<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LetterTemplate extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts = ['is_active' => 'boolean'];

    public function createdBy(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }

    /** Placeholder key => description. Written in a body as {{key}} (spaces inside the braces are allowed). */
    public static function placeholders(): array {
        return [
            'sender_name'    => 'Who sent the letter',
            'reference'      => 'Letter reference number',
            'subject'        => 'Letter subject',
            'date'           => 'Date the letter was received',
            'today'          => "Today's date",
            'school_name'    => 'Your school name',
            'school_address' => 'School address',
            'school_phone'   => 'School phone',
        ];
    }

    public function render(Letter $letter): string {
        $values = [
            'sender_name'    => $letter->sender_name,
            'reference'      => $letter->reference_number,
            'subject'        => $letter->subject,
            'date'           => $letter->received_date?->format('d/m/Y') ?? '',
            'school_name'    => $letter->school?->name ?? '',
            'school_address' => $letter->school?->address ?? '',
            'school_phone'   => $letter->school?->phone ?? '',
            'today'          => now()->format('d/m/Y'),
        ];

        // Tolerates "{{ sender_name }}" as well as "{{sender_name}}"; unknown tokens are left untouched.
        return preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/i', function ($m) use ($values) {
            $key = strtolower($m[1]);
            return array_key_exists($key, $values) ? (string) $values[$key] : $m[0];
        }, (string) $this->body);
    }
}

<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsTemplate extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];

    protected $casts = ['placeholders' => 'array', 'is_active' => 'boolean'];

    public const CATEGORIES = [
        'fees' => 'Fee Reminders',
        'attendance' => 'Attendance',
        'results' => 'Exam Results',
        'events' => 'Events & Notices',
        'discipline' => 'Discipline',
        'general' => 'General',
    ];

    public const PLACEHOLDERS = [
        '{student_name}' => 'Student full name',
        '{parent_name}' => 'Parent/Guardian name',
        '{class}' => 'Class name',
        '{school}' => 'School name',
        '{term}' => 'Current term',
        '{year}' => 'Academic year',
        '{amount}' => 'Fee amount',
        '{balance}' => 'Fee balance',
        '{date}' => 'Current date',
        '{event}' => 'Event name',
        '{score}' => 'Score/grade',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function render(array $data = []): string
    {
        return self::renderRaw($this->body, $data);
    }

    /** Substitute {placeholder} tokens in any raw template string. */
    public static function renderRaw(string $body, array $data): string
    {
        foreach ($data as $key => $value) {
            $body = str_replace('{'.$key.'}', (string) $value, $body);
        }

        return $body;
    }

    public function incrementUsage(): void
    {
        $this->increment('usage_count');
    }
}

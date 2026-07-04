<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailTemplate extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];
    protected $casts = ['placeholders' => 'array', 'is_active' => 'boolean'];

    public const CATEGORIES = [
        'fees' => 'Fee Reminders',
        'results' => 'Exam Results',
        'attendance' => 'Attendance',
        'welcome' => 'Welcome Emails',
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
        '{score}' => 'Score/grade',
        '{subject}' => 'Subject name',
        '{teacher}' => 'Teacher name',
    ];

    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }

    public function render(array $data = []): string
    {
        $body = $this->body;
        foreach ($data as $key => $value) {
            $body = str_replace('{' . $key . '}', (string) $value, $body);
        }
        return $body;
    }

    public function renderSubject(array $data = []): string
    {
        $subject = $this->subject;
        foreach ($data as $key => $value) {
            $subject = str_replace('{' . $key . '}', (string) $value, $subject);
        }
        return $subject;
    }
}

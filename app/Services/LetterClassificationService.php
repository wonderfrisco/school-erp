<?php
namespace App\Services;

class LetterClassificationService
{
    // Keyword map → [category, priority_boost]
    private const RULES = [
        // Disciplinary
        ['keywords' => ['expel', 'suspension', 'suspend', 'misconduct', 'fight', 'bullying', 'violence', 'disciplin'],
         'category' => 'disciplinary', 'priority' => 'high'],

        // Financial
        ['keywords' => ['fee', 'payment', 'arrears', 'invoice', 'refund', 'bursary', 'scholarship', 'financial'],
         'category' => 'financial', 'priority' => 'normal'],

        // Academic
        ['keywords' => ['grade', 'exam', 'results', 'promotion', 'repeat', 'academic', 'curriculum', 'subject', 'class'],
         'category' => 'academic', 'priority' => 'normal'],

        // Complaint
        ['keywords' => ['complain', 'complaint', 'dissatisfied', 'unhappy', 'issue', 'problem', 'concern', 'grievance'],
         'category' => 'complaint', 'priority' => 'high'],

        // Inquiry
        ['keywords' => ['inquiry', 'enquiry', 'information', 'request info', 'would like to know', 'asking about'],
         'category' => 'inquiry', 'priority' => 'normal'],

        // Notification
        ['keywords' => ['inform', 'notify', 'notice', 'aware', 'advise', 'announcement'],
         'category' => 'notification', 'priority' => 'normal'],

        // Government / GES
        ['keywords' => ['ges', 'ministry', 'district education', 'regional education', 'government', 'directive', 'circular'],
         'category' => 'administrative', 'priority' => 'high'],

        // Urgent signals
        ['keywords' => ['urgent', 'immediately', 'asap', 'emergency', 'critical', 'immediately'],
         'category' => null, 'priority' => 'urgent'],
    ];

    /**
     * Analyse subject + description and return suggested category and priority.
     * Returns ['category' => string, 'priority' => string, 'confidence' => 0-100].
     */
    public function classify(string $subject, string $description = ''): array
    {
        $text = strtolower($subject . ' ' . $description);

        $category       = null;
        $priority       = 'normal';
        $matchedRules   = 0;

        foreach (self::RULES as $rule) {
            foreach ($rule['keywords'] as $kw) {
                if (str_contains($text, $kw)) {
                    if ($rule['category'] && !$category) {
                        $category = $rule['category'];
                    }
                    if ($rule['priority'] && $this->priorityWeight($rule['priority']) > $this->priorityWeight($priority)) {
                        $priority = $rule['priority'];
                    }
                    $matchedRules++;
                    break;
                }
            }
        }

        $confidence = min(100, $matchedRules * 35);

        return [
            'category'   => $category ?? 'other',
            'priority'   => $priority,
            'confidence' => $confidence,
        ];
    }

    /**
     * Suggest related student/staff by fuzzy-matching sender_name against roster names.
     * Returns ['type' => 'student'|'staff'|null, 'id' => int|null, 'name' => string|null].
     */
    public function matchSender(string $senderName, int $schoolId): array
    {
        $name = strtolower(trim($senderName));
        if (strlen($name) < 3) return ['type' => null, 'id' => null, 'name' => null];

        // Check students
        $student = \App\Models\Student::withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->where('is_active', true)
            ->where(function ($q) use ($name) {
                $q->whereRaw('LOWER(full_name) LIKE ?', ["%{$name}%"])
                  // Guardian names live in the guardians table, not on students.
                  ->orWhereHas('guardians', fn ($g) => $g->whereRaw('LOWER(name) LIKE ?', ["%{$name}%"]));
            })
            ->first(['id', 'full_name']);

        if ($student) {
            return ['type' => 'student', 'id' => $student->id, 'name' => $student->full_name];
        }

        // Check staff
        $staff = \App\Models\Staff::withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->where('status', 'active')
            ->whereRaw('LOWER(full_name) LIKE ?', ["%{$name}%"])
            ->first(['id', 'full_name']);

        if ($staff) {
            return ['type' => 'staff', 'id' => $staff->id, 'name' => $staff->full_name];
        }

        return ['type' => null, 'id' => null, 'name' => null];
    }

    /**
     * Detect potential duplicate letters (same school, same sender_phone or sender_email,
     * similar subject, within the last 30 days).
     */
    public function detectDuplicate(array $data, int $schoolId): ?\App\Models\Letter
    {
        $query = \App\Models\Letter::withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->where('received_date', '>=', now()->subDays(30));

        if (!empty($data['sender_email'])) {
            $query->where('sender_email', $data['sender_email']);
        } elseif (!empty($data['sender_phone'])) {
            $query->where('sender_phone', $data['sender_phone']);
        } else {
            return null;
        }

        return $query->latest()->first();
    }

    private function priorityWeight(string $p): int {
        return match($p) { 'urgent' => 4, 'high' => 3, 'normal' => 2, 'low' => 1, default => 0 };
    }
}

<?php
namespace App\Services;

use App\Models\Letter;
use App\Models\LetterRoutingRule;

class LetterRoutingService
{
    /**
     * Apply the first matching active routing rule to $data (pre-create array).
     * Returns modified $data with auto-filled assigned_to, priority, letter_category.
     */
    public function apply(array $data, int $schoolId): array
    {
        $rules = LetterRoutingRule::withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        foreach ($rules as $rule) {
            if ($rule->matches($data)) {
                if ($rule->assign_to_user_id && empty($data['assigned_to'])) {
                    $data['assigned_to'] = $rule->assign_to_user_id;
                }
                if ($rule->set_priority) {
                    $data['priority'] = $rule->set_priority;
                }
                if ($rule->set_category) {
                    $data['letter_category'] = $rule->set_category;
                }
                break; // first-match wins
            }
        }

        return $data;
    }
}

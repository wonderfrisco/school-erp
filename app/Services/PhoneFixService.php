<?php

namespace App\Services;

use App\Models\Guardian;
use App\Models\Staff;
use App\Models\Student;
use App\Support\PhoneNumber;
use Illuminate\Support\Collection;

/**
 * Phone numbers on record that SMS can't use, for the "Phone numbers to fix"
 * list: guardians of active students, active staff and students' own numbers.
 *
 *  - fix:     something is typed but no Ghana number can be read from it
 *  - missing: a student's first guardian has no number at all
 *  - tidy:    readable, but typed oddly (two numbers, letter O…); SMS works
 */
class PhoneFixService
{
    public const TYPES = ['fix' => 'Can’t be read', 'missing' => 'First guardian has no number', 'tidy' => 'Readable, but typed oddly'];

    /** @return Collection<int, array{type: string, who: string, role: string, phone: string, problem: string, url: string}> */
    public function issues(): Collection
    {
        $rows = collect();

        $students = Student::where('is_active', true)->get(['id', 'full_name', 'contact'])->keyBy('id');

        $guardians = Guardian::whereIn('student_id', $students->keys())
            ->orderBy('priority')->orderBy('id')->get(['id', 'student_id', 'name', 'phone_number', 'priority']);
        foreach ($guardians as $g) {
            $student = $students[$g->student_id];
            $role = ($g->priority === 'primary' ? 'First guardian' : 'Second guardian').' of '.$student->full_name;
            $url = route('admin.admission.edit', $g->student_id);
            if (trim((string) $g->phone_number) === '') {
                if ($g->priority === 'primary') {
                    $rows->push($this->row('missing', (string) $g->name, $role, '', 'No phone number', $url));
                }
                continue;
            }
            $this->check($rows, (string) $g->name, $role, (string) $g->phone_number, $url);
        }

        foreach ($students as $s) {
            if (trim((string) $s->contact) !== '') {
                $this->check($rows, $s->full_name, 'Student’s own number', (string) $s->contact, route('admin.admission.edit', $s->id));
            }
        }

        foreach (Staff::where('status', 'active')->whereNotNull('phone_number')->where('phone_number', '!=', '')
            ->orderBy('full_name')->get(['id', 'full_name', 'phone_number']) as $s) {
            $this->check($rows, $s->full_name, 'Staff', (string) $s->phone_number, route('admin.staff.edit', $s->id));
        }

        return $rows;
    }

    /** @return array<string, int> type => how many */
    public function counts(?Collection $issues = null): array
    {
        $issues ??= $this->issues();

        return collect(self::TYPES)->map(fn ($l, $type) => $issues->where('type', $type)->count())->all();
    }

    private function check(Collection $rows, string $who, string $role, string $raw, string $url): void
    {
        if (PhoneNumber::normalizeGhana($raw)) {
            return; // one clean number: nothing to do
        }
        $found = PhoneNumber::ghanaAll($raw);
        if (! $found) {
            $rows->push($this->row('fix', $who, $role, $raw, PhoneNumber::problem($raw), $url));

            return;
        }
        $rows->push($this->row('tidy', $who, $role, $raw, count($found) > 1
            ? count($found).' numbers in one field: SMS goes to '.$this->local($found[0])
            : 'Read as '.$this->local($found[0]), $url));
    }

    private function local(string $e164): string
    {
        return '0'.substr($e164, 4);
    }

    private function row(string $type, string $who, string $role, string $phone, string $problem, string $url): array
    {
        return compact('type', 'who', 'role', 'phone', 'problem', 'url');
    }
}

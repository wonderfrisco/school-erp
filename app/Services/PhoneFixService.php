<?php

namespace App\Services;

use App\Models\Guardian;
use App\Models\Staff;
use App\Models\Student;
use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Phone numbers on record that SMS can't use, for the "Phone numbers to fix"
 * list: guardians of active students, active staff and students' own numbers.
 *
 *  - fix:     something is typed but no number can be read from it
 *  - missing: a student's first guardian has no number at all
 *  - tidy:    readable, but typed oddly (two numbers, letter O…); SMS works
 *  - abroad:  one number outside Ghana; kept, but SMS can't reach it
 *
 * Each row can be corrected in place (update), and "tidy" rows carry a plan
 * that tidyAll() applies: one number per field, a second number moved to the
 * student's other guardian when that guardian has no usable number.
 */
class PhoneFixService
{
    public const TYPES = [
        'fix' => 'Can’t be read',
        'missing' => 'First guardian has no number',
        'tidy' => 'Readable, but typed oddly',
        'abroad' => 'Abroad',
    ];

    /** Who may correct which kind of record. */
    public const ABILITY = ['guardian' => 'edit_students', 'student' => 'edit_students', 'staff' => 'manage_staff'];

    /**
     * @return Collection<int, array{type: string, kind: string, id: int, who: string, role: string, phone: string,
     *                               problem: string, url: string, plan: ?array, plan_text: ?string}>
     */
    public function issues(): Collection
    {
        $rows = collect();

        $students = Student::where('is_active', true)->get(['id', 'full_name', 'contact'])->keyBy('id');

        $guardians = Guardian::whereIn('student_id', $students->keys())
            ->orderBy('priority')->orderBy('id')->get(['id', 'student_id', 'name', 'phone_number', 'priority']);
        $byStudent = $guardians->groupBy('student_id');
        foreach ($guardians as $g) {
            $student = $students[$g->student_id];
            $role = ($g->priority === 'primary' ? 'First guardian' : 'Second guardian').' of '.$student->full_name;
            $url = route('admin.admission.show', $g->student_id);
            if (PhoneNumber::isBlank($g->phone_number)) {
                if ($g->priority === 'primary') {
                    $rows->push($this->row('missing', 'guardian', $g->id, (string) $g->name, $role, (string) $g->phone_number, 'No phone number', $url));
                }
                continue;
            }
            $other = $byStudent[$g->student_id]->first(fn ($o) => $o->id !== $g->id);
            $this->check($rows, 'guardian', $g->id, (string) $g->name, $role, (string) $g->phone_number, $url, $other);
        }

        foreach ($students as $s) {
            if (! PhoneNumber::isBlank($s->contact)) {
                $this->check($rows, 'student', $s->id, $s->full_name, 'Student’s own number', (string) $s->contact, route('admin.admission.edit', $s->id));
            }
        }

        foreach (Staff::where('status', 'active')->whereNotNull('phone_number')->where('phone_number', '!=', '')
            ->orderBy('full_name')->get(['id', 'full_name', 'phone_number']) as $s) {
            if (! PhoneNumber::isBlank($s->phone_number)) {
                $this->check($rows, 'staff', $s->id, $s->full_name, 'Staff', (string) $s->phone_number, route('admin.staff.edit', $s->id));
            }
        }

        return $rows;
    }

    /** @return array<string, int> type => how many */
    public function counts(?Collection $issues = null): array
    {
        $issues ??= $this->issues();

        return collect(self::TYPES)->map(fn ($l, $type) => $issues->where('type', $type)->count())->all();
    }

    /**
     * Put one number on a record. Other guardian records holding exactly the
     * same old text for the same person (brothers and sisters) change too, and
     * so does the linked sign-in account when its phone was the old, unusable
     * one. Returns how many records changed.
     */
    public function update(string $kind, int $id, string $phone): int
    {
        return DB::transaction(function () use ($kind, $id, $phone) {
            [$model, $column] = $this->target($kind, $id);
            $old = (string) $model->{$column};
            $model->update([$column => $phone]);
            $changed = 1;

            if ($kind === 'guardian' && trim($old) !== '') {
                $changed += Guardian::where('id', '!=', $model->id)->where('phone_number', $old)->where('name', $model->name)
                    ->update(['phone_number' => $phone]);
            }
            if (in_array($kind, ['guardian', 'staff'], true) && $model->user_id && ($user = User::find($model->user_id))) {
                if (! $user->phone || $user->phone === $old || ! PhoneNumber::normalizeGhana((string) $user->phone)) {
                    $user->update(['phone' => $phone]);
                }
            }

            return $changed;
        });
    }

    /**
     * Apply every "tidy" plan. Rows whose numbers can't be split anywhere
     * (the other guardian already has a different number, or there is no
     * other guardian) are left as they are; SMS still reads them.
     *
     * @return array{tidied: int, left: int}
     */
    public function tidyAll(?callable $can = null): array
    {
        $tidied = $left = 0;
        foreach ($this->issues()->where('type', 'tidy') as $row) {
            if (! $row['plan'] || ($can && ! $can($row['kind']))) {
                $left++;

                continue;
            }
            foreach ($row['plan'] as [$kind, $id, $phone]) {
                $this->update($kind, $id, $phone);
            }
            $tidied++;
        }

        return compact('tidied', 'left');
    }

    /** @return array{0: \Illuminate\Database\Eloquent\Model, 1: string} */
    private function target(string $kind, int $id): array
    {
        return match ($kind) {
            'guardian' => [Guardian::findOrFail($id), 'phone_number'],
            'student' => [Student::findOrFail($id), 'contact'],
            'staff' => [Staff::findOrFail($id), 'phone_number'],
        };
    }

    private function check(Collection $rows, string $kind, int $id, string $who, string $role, string $raw, string $url, ?Guardian $other = null): void
    {
        if (($clean = PhoneNumber::normalizeGhana($raw)) && PhoneNumber::local($clean) === $raw) {
            return; // one clean number: nothing to do
        }
        $found = PhoneNumber::ghanaAll($raw);
        if (! $found) {
            if ($abroad = PhoneNumber::abroad($raw)) {
                $rows->push($this->row('abroad', $kind, $id, $who, $role, $raw, 'Kept for calls and WhatsApp; SMS can’t reach it', $url));
            } else {
                $rows->push($this->row('fix', $kind, $id, $who, $role, $raw, PhoneNumber::problem($raw), $url));
            }

            return;
        }
        if (count($found) === 1 && $clean) {
            return; // only spacing or +233: SMS reads it exactly; not worth listing
        }

        [$plan, $text] = $this->plan($kind, $id, $found, $other);
        $rows->push($this->row('tidy', $kind, $id, $who, $role, $raw, count($found) > 1
            ? count($found).' numbers in one field: SMS goes to '.PhoneNumber::local($found[0])
            : 'Read as '.PhoneNumber::local($found[0]), $url, $plan, $text));
    }

    /** What tidying this row would do: [changes, words] — changes null when it can't. */
    private function plan(string $kind, int $id, array $found, ?Guardian $other): array
    {
        $first = PhoneNumber::local($found[0]);
        if (count($found) === 1) {
            return [[[$kind, $id, $first]], "Becomes $first"];
        }
        if ($kind !== 'guardian' || ! $other) {
            return [null, 'Left as is: this record has room for one number only'];
        }

        $theirs = PhoneNumber::ghanaAll($other->phone_number);
        $rest = array_values(array_diff(array_slice($found, 1), $theirs, [$found[0]]));
        if (! $rest) {
            return [[[$kind, $id, $first]], "Becomes $first (the other number is already {$other->name}’s)"];
        }
        if (! $theirs && ! PhoneNumber::abroad($other->phone_number) && count($rest) === 1) {
            $second = PhoneNumber::local($rest[0]);

            return [[[$kind, $id, $first], ['guardian', $other->id, $second]], "Becomes $first; $second moves to {$other->name}"];
        }

        return [null, "Left as is: {$other->name} already has a different number"];
    }

    private function row(string $type, string $kind, int $id, string $who, string $role, string $phone, string $problem, string $url,
        ?array $plan = null, ?string $plan_text = null): array
    {
        return compact('type', 'kind', 'id', 'who', 'role', 'phone', 'problem', 'url', 'plan', 'plan_text');
    }
}

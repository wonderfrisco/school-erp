<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\FeeSchedule;
use App\Models\FinancePayment;
use App\Models\Gender;
use App\Models\Guardian;
use App\Models\School;
use App\Models\SmsOptOut;
use App\Models\Staff;
use App\Models\Student;
use App\Models\Term;
use App\Support\PhoneNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Turns a bulk SMS audience (a group plus filters) into the list of people to
 * text, each with the values for the message's {placeholders}.
 *
 * Spec keys: group (parents|students|staff|custom), primary_only, class_ids,
 * levels, program_ids, house_ids, residence (Day|Boarding), gender
 * (male|female), owing_min, absent_today, departments, phones.
 */
class SmsAudienceService
{
    public const GROUPS = ['parents', 'students', 'staff', 'custom'];

    /** Placeholders each group can use (all groups also get the COMMON ones). */
    public const PLACEHOLDERS = [
        'parents'  => ['parent_name' => 'Parent/guardian name', 'student_name' => 'Child’s full name (all children, if several)',
                       'first_name' => 'Child’s first name', 'class' => 'Class', 'house' => 'House', 'balance' => 'Fees owing this term'],
        'students' => ['student_name' => 'Student full name', 'first_name' => 'First name', 'class' => 'Class',
                       'house' => 'House', 'balance' => 'Fees owing this term'],
        'staff'    => ['staff_name' => 'Staff full name', 'first_name' => 'First name'],
        'custom'   => [],
    ];

    public const COMMON = ['school' => 'School name', 'term' => 'Current term', 'year' => 'Academic year', 'date' => 'Today’s date'];

    private ?array $termCache = null;

    /** @return array<string, string> key => description */
    public static function placeholdersFor(string $group): array
    {
        return (self::PLACEHOLDERS[$group] ?? []) + self::COMMON;
    }

    /**
     * @return array{recipients: Collection<int, array{phone: string, name: string, vars: array<string, string>}>,
     *               skipped: Collection<int, array{name: string, phone: string, reason: string}>, label: string}
     */
    public function resolve(array $spec, School $school): array
    {
        $group = in_array($spec['group'] ?? null, self::GROUPS, true) ? $spec['group'] : 'parents';
        $this->termCache = null;
        $common = $this->commonVars($school);

        [$people, $skipped] = match ($group) {
            'parents'  => $this->parents($spec, $school),
            'students' => $this->students($spec, $school),
            'staff'    => $this->staff($spec),
            'custom'   => $this->custom($spec),
        };

        // The do-not-text list applies to every audience.
        $optedOut = self::optedOut($school, $people->pluck('phone')->all());
        if ($optedOut) {
            foreach ($people as $key => $p) {
                if (isset($optedOut[$p['phone']])) {
                    $skipped->push(['name' => $p['name'], 'phone' => $p['phone'], 'reason' => 'On the do-not-text list']);
                    $people->forget($key);
                }
            }
        }

        return [
            'recipients' => $people->map(fn ($p) => [...$p, 'vars' => $p['vars'] + $common])->values(),
            'skipped'    => $skipped->values(),
            'label'      => $this->label($group, $spec),
        ];
    }

    /**
     * Which of these normalised numbers are on the school's do-not-text list.
     *
     * @return array<string, true>
     */
    public static function optedOut(School $school, array $phones): array
    {
        if (! $phones) {
            return [];
        }

        return SmsOptOut::withoutGlobalScopes()->where('school_id', $school->id)
            ->pluck('phone')->intersect($phones)->flip()->map(fn () => true)->all();
    }

    /** Fill {placeholders}; unknown ones are left as typed (see unknownPlaceholders). */
    public static function render(string $template, array $vars): string
    {
        return strtr($template, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
    }

    /** Placeholders in the message that this group can't fill, e.g. ["{score}"]. */
    public static function unknownPlaceholders(string $message, string $group): array
    {
        preg_match_all('/\{(\w+)\}/', $message, $m);

        return collect($m[1])->unique()->reject(fn ($k) => array_key_exists($k, self::placeholdersFor($group)))
            ->map(fn ($k) => '{'.$k.'}')->values()->all();
    }

    // ── Groups ──────────────────────────────────────────────────────────────

    private function students(array $spec, School $school): array
    {
        $students = $this->studentQuery($spec)->with(['class:id,name', 'house:id,name'])
            ->get(['id', 'full_name', 'contact', 'class_id', 'house_id']);
        $students = $this->applyOwing($students, $spec, $school);

        $people = collect();
        $skipped = collect();
        foreach ($students as $s) {
            $phones = $this->numbers((string) $s->contact, $spec);
            if (! $phones) {
                $skipped->push(['name' => $s->full_name, 'phone' => (string) $s->contact, 'reason' => PhoneNumber::problem($s->contact)]);
                continue;
            }
            foreach ($phones as $phone) {
                if (! $people->has($phone)) { // siblings sharing one number get one text
                    $people->put($phone, ['phone' => $phone, 'name' => $s->full_name, 'vars' => $this->studentVars(collect([$s]), $school)]);
                }
            }
        }

        return [$people, $skipped];
    }

    private function parents(array $spec, School $school): array
    {
        $students = $this->studentQuery($spec)->with(['class:id,name', 'house:id,name'])
            ->get(['id', 'full_name', 'class_id', 'house_id'])->keyBy('id');
        $students = $this->applyOwing($students, $spec, $school)->keyBy('id');

        $guardians = Guardian::whereIn('student_id', $students->keys())
            ->when($spec['primary_only'] ?? true, fn ($q) => $q->where('priority', 'primary'))
            ->orderBy('id')->get(['id', 'student_id', 'name', 'phone_number']);

        $byPhone = [];
        $skipped = collect();
        foreach ($guardians as $g) {
            $phones = $this->numbers((string) $g->phone_number, $spec);
            if (! $phones) {
                $skipped->push(['name' => $g->name.' (parent of '.($students[$g->student_id]->full_name ?? '?').')',
                    'phone' => (string) $g->phone_number, 'reason' => PhoneNumber::problem($g->phone_number)]);
                continue;
            }
            foreach ($phones as $phone) {
                $byPhone[$phone]['name'] ??= $g->name;
                $byPhone[$phone]['students'][$g->student_id] = $students[$g->student_id];
            }
        }

        // Students in the audience with no guardian at all are worth knowing about.
        $withGuardian = $guardians->pluck('student_id')->flip();
        foreach ($students as $s) {
            if (! isset($withGuardian[$s->id])) {
                $skipped->push(['name' => $s->full_name, 'phone' => '', 'reason' => 'No '.(($spec['primary_only'] ?? true) ? 'primary ' : '').'guardian on record']);
            }
        }

        $people = collect($byPhone)->map(fn ($p, $phone) => [
            'phone' => $phone,
            'name'  => $p['name'],
            'vars'  => ['parent_name' => $p['name']] + $this->studentVars(collect($p['students'])->values(), $school),
        ]);

        return [$people, $skipped];
    }

    private function staff(array $spec): array
    {
        $staff = Staff::where('status', 'active')
            ->when(! empty($spec['departments']), fn ($q) => $q->whereIn('department', (array) $spec['departments']))
            ->when(in_array($spec['gender'] ?? '', ['male', 'female'], true), fn ($q) => $q->where('gender', $spec['gender']))
            ->orderBy('full_name')->get(['id', 'full_name', 'phone_number']);

        $people = collect();
        $skipped = collect();
        foreach ($staff as $s) {
            $phones = $this->numbers((string) $s->phone_number, $spec);
            if (! $phones) {
                $skipped->push(['name' => $s->full_name, 'phone' => (string) $s->phone_number, 'reason' => PhoneNumber::problem($s->phone_number)]);
                continue;
            }
            foreach ($phones as $phone) {
                $people->put($phone, ['phone' => $phone, 'name' => $s->full_name,
                    'vars' => ['staff_name' => $s->full_name, 'first_name' => $this->firstName($s->full_name)]]);
            }
        }

        return [$people, $skipped];
    }

    private function custom(array $spec): array
    {
        $people = collect();
        $skipped = collect();
        // Split on commas, semicolons and new lines; each piece may still hold
        // several numbers ("0244 123 456 0201234567", "024…/020…").
        foreach (preg_split('/[,;\r\n]+/', (string) ($spec['phones'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $piece) {
            $piece = trim($piece);
            if ($piece === '') {
                continue;
            }
            $phones = PhoneNumber::ghanaAll($piece);
            if (! $phones) {
                $skipped->push(['name' => '', 'phone' => $piece, 'reason' => PhoneNumber::problem($piece)]);
            }
            foreach ($phones as $phone) {
                $people->put($phone, ['phone' => $phone, 'name' => '', 'vars' => []]);
            }
        }

        return [$people, $skipped];
    }

    // ── Filters ─────────────────────────────────────────────────────────────

    private function studentQuery(array $spec): Builder
    {
        $ids = fn ($key) => array_values(array_filter(array_map('intval', (array) ($spec[$key] ?? []))));

        return Student::where('is_active', true)
            ->when($ids('class_ids'), fn ($q, $v) => $q->whereIn('class_id', $v))
            ->when($ids('levels'), fn ($q, $v) => $q->whereHas('class', fn ($c) => $c->whereIn('level_number', $v)))
            ->when($ids('program_ids'), fn ($q, $v) => $q->whereIn('program_id', $v))
            ->when($ids('house_ids'), fn ($q, $v) => $q->whereIn('house_id', $v))
            ->when(in_array($spec['residence'] ?? '', ['Day', 'Boarding'], true), fn ($q) => $q->where('status', $spec['residence']))
            ->when(in_array($spec['gender'] ?? '', ['male', 'female'], true),
                fn ($q) => $q->where('gender_id', $spec['gender'] === 'male' ? Gender::MALE : Gender::FEMALE))
            ->when(! empty($spec['absent_today']), fn ($q) => $q->whereHas('attendances',
                fn ($a) => $a->whereDate('date', today())->where('status', 'absent')))
            ->orderBy('full_name');
    }

    /** Keep students owing at least owing_min this term, and remember everyone's balance. */
    private function applyOwing(Collection $students, array $spec, School $school): Collection
    {
        $balances = $this->balances($students);
        $students->each(fn ($s) => $s->setAttribute('sms_balance', $balances[$s->id] ?? 0.0));

        $min = (float) ($spec['owing_min'] ?? 0);

        return ($spec['owing_min'] ?? '') !== '' && $spec['owing_min'] !== null
            ? $students->filter(fn ($s) => $s->sms_balance > 0 && $s->sms_balance >= $min)
            : $students;
    }

    /**
     * Fees owing this term per student: the term's active fee schedules for
     * their class (or all classes) minus their payments — the same figures as
     * Finance › Student Ledger.
     *
     * @return array<int, float>
     */
    private function balances(Collection $students): array
    {
        $term = $this->term()['model'];
        if (! $term || $students->isEmpty()) {
            return [];
        }
        $schedules = FeeSchedule::where('term_id', $term->id)->where('is_active', true)->get(['class_id', 'amount']);
        $general = (float) $schedules->whereNull('class_id')->sum('amount');
        $byClass = $schedules->whereNotNull('class_id')->groupBy('class_id')->map->sum('amount');
        $paid = FinancePayment::active()->where('term_id', $term->id)->whereIn('student_id', $students->pluck('id'))
            ->selectRaw('student_id, SUM(amount) as total')->groupBy('student_id')->pluck('total', 'student_id');

        return $students->mapWithKeys(fn ($s) => [
            $s->id => round(max(0, $general + (float) ($byClass[$s->class_id] ?? 0) - (float) ($paid[$s->id] ?? 0)), 2),
        ])->all();
    }

    // ── Values for placeholders ─────────────────────────────────────────────

    /** @param  Collection<int, Student>  $students  one or more (siblings) */
    private function studentVars(Collection $students, School $school): array
    {
        $join = fn (Collection $items) => $items->filter()->unique()->values()->pipe(fn ($c) => $c->count() > 1
            ? $c->slice(0, -1)->implode(', ').' and '.$c->last()
            : (string) $c->first());

        return [
            'student_name' => $join($students->pluck('full_name')),
            'first_name'   => $join($students->map(fn ($s) => $this->firstName($s->full_name))),
            'class'        => $join($students->map(fn ($s) => $s->class?->name)),
            'house'        => $join($students->map(fn ($s) => $s->house?->name)),
            'balance'      => $school->currency().' '.number_format((float) $students->sum('sms_balance'), 2),
        ];
    }

    private function commonVars(School $school): array
    {
        return [
            'school' => $school->name,
            'term'   => $this->term()['name'],
            'year'   => AcademicYear::current()?->name ?? '',
            'date'   => now()->format('j M Y'),
        ];
    }

    private function term(): array
    {
        if ($this->termCache === null) {
            $term = Term::where('is_active', true)->orderByDesc('start_date')->first();
            $this->termCache = ['model' => $term, 'name' => $term?->name ?? ''];
        }

        return $this->termCache;
    }

    private function firstName(?string $full): string
    {
        return (string) strtok(trim((string) $full), ' ');
    }

    /**
     * The number(s) to text for one record's phone field: the first Ghana
     * number in it, or every one when the sender asked for all numbers.
     *
     * @return list<string>
     */
    private function numbers(string $raw, array $spec): array
    {
        $all = PhoneNumber::ghanaAll($raw);

        return ! empty($spec['all_numbers']) ? $all : array_slice($all, 0, 1);
    }

    private function label(string $group, array $spec): string
    {
        $parts = [match ($group) {
            'parents'  => ($spec['primary_only'] ?? true) ? 'Parents (primary guardian)' : 'Parents (all guardians)',
            'students' => 'Students',
            'staff'    => 'Staff',
            'custom'   => 'Custom numbers',
        }];
        $count = fn ($k) => count(array_filter((array) ($spec[$k] ?? [])));
        if ($count('class_ids')) $parts[] = $count('class_ids').' '.($count('class_ids') === 1 ? 'class' : 'classes');
        if ($count('levels')) $parts[] = 'Form '.implode(', ', (array) $spec['levels']);
        if ($count('program_ids')) $parts[] = $count('program_ids').' programme(s)';
        if ($count('house_ids')) $parts[] = $count('house_ids').' house(s)';
        if (! empty($spec['residence'])) $parts[] = $spec['residence'];
        if (! empty($spec['gender'])) $parts[] = ucfirst($spec['gender']);
        if (($spec['owing_min'] ?? '') !== '' && $spec['owing_min'] !== null) $parts[] = 'owing ≥ '.$spec['owing_min'];
        if (! empty($spec['absent_today'])) $parts[] = 'absent today';
        if ($count('departments')) $parts[] = implode(', ', (array) $spec['departments']);
        if (! empty($spec['all_numbers']) && $group !== 'custom') $parts[] = 'every number on record';

        return implode(' · ', $parts);
    }
}

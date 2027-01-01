<?php

namespace App\Services;

use App\Models\House;
use App\Models\PtaMeeting;
use App\Models\PtaMember;
use App\Models\SchoolClass;
use App\Models\Term;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Who a PTA meeting invites. A meeting's audience is null (every active
 * member) or a set of groups:
 *
 *   levels    Form 1, 2, 3        (a child's class level)
 *   status    Day, Boarding       (a child's boarding status)
 *   houses    house ids
 *   classes   class ids
 *   programs  programme ids
 *   officers  PTA officers only   (role other than member)
 *   owing     owing PTA dues this term
 *   members   named members, always invited on top of the groups
 *
 * Within a group any choice counts; across groups a parent must match every
 * group. The child groups must all match the same child, so "Form 1 + Day"
 * means parents of a Form 1 day student.
 */
class PtaAudienceService
{
    public const CHILD_GROUPS = ['levels', 'status', 'houses', 'classes', 'programs'];

    public const STATUSES = ['Day' => 'Day', 'Boarding' => 'Boarding'];

    /** The audience a meeting type starts with on the schedule form. */
    public const TYPE_DEFAULTS = ['general' => 'all', 'emergency' => 'all', 'executive' => 'officers', 'committee' => 'members'];

    /**
     * Clean an audience from a form or a stored meeting. Null means everyone.
     *
     * @return array<string, mixed>|null
     */
    public function normalize(?array $in): ?array
    {
        if (! $in || ($in['mode'] ?? 'groups') === 'all') {
            return null;
        }
        // sorted, so the same groups picked in another order compare equal
        $ints = function ($v) { $v = array_values(array_unique(array_filter(array_map('intval', (array) $v)))); sort($v); return $v; };
        $out = array_filter([
            'levels' => $ints($in['levels'] ?? []),
            'status' => array_values(array_intersect(array_keys(self::STATUSES), (array) ($in['status'] ?? []))),
            'houses' => $ints($in['houses'] ?? []),
            'classes' => $ints($in['classes'] ?? []),
            'programs' => $ints($in['programs'] ?? []),
            'officers' => ! empty($in['officers']),
            'owing' => ! empty($in['owing']),
            'members' => $ints($in['members'] ?? []),
        ]);

        return $out ?: null;
    }

    /** Active members a meeting (or a draft audience) invites. */
    public function members(int $schoolId, ?array $audience): Builder
    {
        $q = PtaMember::withoutGlobalScopes()->where('pta_members.school_id', $schoolId)->where('pta_members.status', 'active');
        $a = $this->normalize($audience === null ? null : ['mode' => 'groups'] + $audience);
        if (! $a) {
            return $q;
        }
        $named = $a['members'] ?? [];
        $hasRule = (bool) array_intersect_key($a, array_flip([...self::CHILD_GROUPS, 'officers', 'owing']));

        if (! $hasRule) {
            return $q->whereIn('pta_members.id', $named ?: [0]);
        }

        return $q->where(function ($w) use ($a, $named, $schoolId) {
            $w->where(fn ($r) => $this->applyRule($r, $a, $schoolId));
            if ($named) {
                $w->orWhereIn('pta_members.id', $named);
            }
        });
    }

    /** Whether one member is in a meeting's audience. */
    public function invites(PtaMeeting $meeting, PtaMember $member): bool
    {
        return $member->status === 'active'
            && $this->members($meeting->school_id, $meeting->audience)->where('pta_members.id', $member->id)->exists();
    }

    /**
     * What the schedule form shows while groups are picked: how many parents,
     * how many can get a text and which student records can't be matched.
     *
     * @return array{parents: int, textable: int, no_phone: int, gaps: list<string>, warnings: list<string>}
     */
    public function preview(int $schoolId, ?array $audience): array
    {
        $a = $this->normalize($audience === null ? null : ['mode' => 'groups'] + $audience);
        $ids = $this->members($schoolId, $a)->select('pta_members.id');
        $parents = (clone $ids)->count();
        $textable = PtaMember::withoutGlobalScopes()->whereIn('pta_members.id', $ids)
            ->join('users', 'users.id', '=', 'pta_members.user_id')
            ->whereNotNull('users.phone')->where('users.phone', '!=', '')->count();

        return [
            'parents' => $parents,
            'textable' => $textable,
            'no_phone' => max(0, $parents - $textable),
            'gaps' => $this->gaps($schoolId, $a),
            'warnings' => $this->warnings($schoolId, $a, $parents),
        ];
    }

    /** A short description, e.g. "Form 1 · Day students · 3 named parents". */
    public function describe(?array $audience, ?array $options = null): string
    {
        $a = $this->normalize($audience === null ? null : ['mode' => 'groups'] + $audience);
        if (! $a) {
            return 'All parents';
        }
        $o = $options ?? $this->options();
        $names = fn (string $key, array $ids) => collect($o[$key])->whereIn('id', $ids)->pluck('name')->implode(', ');
        $parts = array_filter([
            isset($a['levels']) ? collect($a['levels'])->sort()->map(fn ($l) => 'Form '.$l)->implode(', ') : null,
            isset($a['status']) ? implode(' & ', $a['status']).' students' : null,
            isset($a['programs']) ? $names('programs', $a['programs']) : null,
            isset($a['houses']) ? $names('houses', $a['houses']) : null,
            isset($a['classes']) ? $names('classes', $a['classes']) : null,
            ! empty($a['officers']) ? 'PTA officers' : null,
            ! empty($a['owing']) ? 'Owing PTA dues' : null,
        ]);
        $n = count($a['members'] ?? []);
        if ($n) {
            $parts[] = ($parts ? '+ ' : '').$n.' named '.($n === 1 ? 'parent' : 'parents');
        }

        return implode(' · ', $parts);
    }

    /**
     * Choices for the audience picker, each with how many parents (active
     * PTA members with a current child in it) it holds.
     */
    public function options(): array
    {
        $schoolId = (int) (current_school()?->id ?? auth()->user()?->school_id);
        $count = fn (string $col, bool $classes = false) => DB::table('pta_members as m')
            ->join('guardians as g', 'g.user_id', '=', 'm.user_id')->join('students as s', 's.id', '=', 'g.student_id')
            ->when($classes, fn ($q) => $q->join('classes as c', 'c.id', '=', 's.class_id'))
            ->where('m.school_id', $schoolId)->where('m.status', 'active')->where('s.is_active', true)->whereNull('s.deleted_at')
            ->whereNotNull($col)->groupBy($col)->selectRaw("$col as k, COUNT(DISTINCT m.id) as n")->pluck('n', 'k');

        $byLevel = $count('c.level_number', classes: true);
        $byStatus = $count('s.status');
        $byProgram = $count('s.program_id');
        $byHouse = $count('s.house_id');
        $byClass = $count('s.class_id');

        return [
            'total' => PtaMember::withoutGlobalScopes()->where('school_id', $schoolId)->where('status', 'active')->count(),
            'levels' => SchoolClass::where('is_active', true)->whereNotNull('level_number')->distinct()->orderBy('level_number')->pluck('level_number')
                ->map(fn ($l) => ['id' => (int) $l, 'name' => 'Form '.$l, 'n' => (int) ($byLevel[$l] ?? 0)])->values()->all(),
            'statuses' => collect(self::STATUSES)->map(fn ($v, $k) => ['id' => $k, 'name' => $v, 'n' => (int) ($byStatus[$k] ?? 0)])->values()->all(),
            'programs' => DB::table('programs')->where('school_id', $schoolId)->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name'])
                ->map(fn ($p) => ['id' => $p->id, 'name' => self::readable($p->name), 'n' => (int) ($byProgram[$p->id] ?? 0)])->all(),
            'houses' => House::orderBy('name')->get(['id', 'name'])
                ->map(fn ($h) => ['id' => $h->id, 'name' => self::readable($h->name), 'n' => (int) ($byHouse[$h->id] ?? 0)])->all(),
            'classes' => SchoolClass::where('is_active', true)->orderBy('level_number')->orderBy('name')->get(['id', 'name', 'level_number'])
                ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'group' => $c->level_number ? 'Form '.$c->level_number : 'Other', 'n' => (int) ($byClass[$c->id] ?? 0)])->all(),
            'officers' => PtaMember::where('status', 'active')->where('role', '!=', 'member')->count(),
        ];
    }

    /** "EA LAMPTEY" reads as "EA Lamptey": all-capital names become title case, initials stay. */
    public static function readable(string $name): string
    {
        if ($name !== mb_strtoupper($name)) {
            return $name;
        }

        return implode(' ', array_map(fn ($w) => mb_strlen($w) <= 2 ? $w : mb_convert_case($w, MB_CASE_TITLE), explode(' ', $name)));
    }

    /** The named members of an audience, for showing them in the picker again. */
    public function namedMembers(?array $audience): array
    {
        $ids = $audience['members'] ?? [];

        return $ids ? PtaMember::whereIn('pta_members.id', $ids)->join('users', 'users.id', '=', 'pta_members.user_id')
            ->get(['pta_members.id', 'users.name', 'users.phone'])
            ->map(fn ($m) => ['id' => $m->id, 'name' => $m->name, 'phone' => $m->phone])->all() : [];
    }

    // ── Internals ───────────────────────────────────────────────────────────

    private function applyRule($w, array $a, int $schoolId): void
    {
        $this->whereChild($w, $a);
        if (! empty($a['officers'])) {
            $w->where('pta_members.role', '!=', 'member');
        }
        if (! empty($a['owing'])) {
            $term = Term::withoutGlobalScopes()->where('school_id', $schoolId)->where('is_active', true)->value('id');
            $w->whereExists(fn ($s) => $s->from('pta_dues as d')->whereColumn('d.member_id', 'pta_members.id')
                ->whereIn('d.status', ['unpaid', 'partial'])->when($term, fn ($x) => $x->where('d.term_id', $term)));
        }
    }

    /**
     * Limit a member query to parents with a current child in every chosen
     * child group (form, day/boarding, house, class, programme), the same child.
     */
    public function whereChild($q, array $groups): void
    {
        $child = array_intersect_key($groups, array_flip(self::CHILD_GROUPS));
        if ($child) {
            $q->whereExists(function ($s) use ($child) {
                $s->from('guardians as g')->join('students as s', 's.id', '=', 'g.student_id')
                    ->whereColumn('g.user_id', 'pta_members.user_id')
                    ->where('s.is_active', true)->whereNull('s.deleted_at');
                $this->childFilter($s, $child);
            });
        }
    }

    /** Limit a query on students (alias s) to the chosen child groups. */
    private function childFilter($s, array $child): void
    {
        if (isset($child['levels'])) {
            $s->join('classes as c', 'c.id', '=', 's.class_id')->whereIn('c.level_number', $child['levels']);
        }
        if (isset($child['status'])) {
            $s->whereIn('s.status', $child['status']);
        }
        if (isset($child['houses'])) {
            $s->whereIn('s.house_id', $child['houses']);
        }
        if (isset($child['classes'])) {
            $s->whereIn('s.class_id', $child['classes']);
        }
        if (isset($child['programs'])) {
            $s->whereIn('s.program_id', $child['programs']);
        }
    }

    /**
     * Children each parent account is the first guardian of, counting only
     * children in the chosen child groups (form, day/boarding, house, class,
     * programme). user_id => count.
     */
    public function childCounts(int $schoolId, ?array $audience): \Illuminate\Support\Collection
    {
        $a = $this->normalize($audience === null ? null : ['mode' => 'groups'] + $audience) ?? [];
        $child = array_intersect_key($a, array_flip(self::CHILD_GROUPS));
        $q = \Illuminate\Support\Facades\DB::table('guardians as g')->join('students as s', 's.id', '=', 'g.student_id')
            ->where('g.school_id', $schoolId)->whereNotNull('g.user_id')->where('g.priority', 'primary')
            ->where('s.is_active', true)->whereNull('s.deleted_at');
        $this->childFilter($q, $child);

        return $q->selectRaw('g.user_id, COUNT(DISTINCT g.student_id) as children')->groupBy('g.user_id')->pluck('children', 'g.user_id');
    }

    /** Current students the chosen groups can't place, so their parents may be missed. */
    private function gaps(int $schoolId, ?array $a): array
    {
        if (! $a) {
            return [];
        }
        $students = fn () => DB::table('students as s')->where('s.school_id', $schoolId)->where('s.is_active', true)->whereNull('s.deleted_at');
        $out = [];
        if (isset($a['levels']) || isset($a['classes'])) {
            $noClass = $students()->whereNull('s.class_id')->count();
            if ($noClass) {
                $out[] = number_format($noClass).' '.($noClass === 1 ? 'student has' : 'students have').' no class, so their parents can’t match a form or class.';
            }
        }
        if (isset($a['levels'])) {
            $noLevel = $students()->join('classes as c', 'c.id', '=', 's.class_id')->whereNull('c.level_number')->count();
            if ($noLevel) {
                $out[] = number_format($noLevel).' '.($noLevel === 1 ? 'student is' : 'students are').' in a class with no form set.';
            }
        }
        if (isset($a['houses'])) {
            $noHouse = $students()->whereNull('s.house_id')->count();
            if ($noHouse) {
                $out[] = number_format($noHouse).' '.($noHouse === 1 ? 'student has' : 'students have').' no house.';
            }
        }
        if (isset($a['programs'])) {
            $noProgram = $students()->whereNull('s.program_id')->count();
            if ($noProgram) {
                $out[] = number_format($noProgram).' '.($noProgram === 1 ? 'student has' : 'students have').' no programme.';
            }
        }

        return $out;
    }

    private function warnings(int $schoolId, ?array $a, int $parents): array
    {
        $out = [];
        if ($a && ! empty($a['officers']) && ! PtaMember::withoutGlobalScopes()->where('school_id', $schoolId)->where('status', 'active')->where('role', '!=', 'member')->exists()) {
            $out[] = 'No PTA officers are recorded yet. Give members their roles under PTA → Members.';
        }
        if ($a && ! empty($a['owing']) && ! Term::withoutGlobalScopes()->where('school_id', $schoolId)->where('is_active', true)->exists()) {
            $out[] = 'There is no active term, so dues from every term count.';
        }
        if ($parents === 0) {
            $out[] = 'Nobody matches these groups.';
        }

        return $out;
    }
}

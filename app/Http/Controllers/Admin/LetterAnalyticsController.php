<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Letter;
use App\Models\User;
use App\Services\LetterSlaService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LetterAnalyticsController extends Controller
{
    private const OPEN     = ['received', 'under_review'];
    private const RANGES   = ['30d' => 'Last 30 days', '90d' => 'Last 90 days', '6m' => 'Last 6 months', '12m' => 'Last 12 months', 'ytd' => 'This year'];
    private const COLUMNS  = ['id', 'reference_number', 'subject', 'letter_type', 'letter_category', 'sender_type', 'sender_name', 'priority', 'status',
                              'received_date', 'created_at', 'responded_at', 'responded_by', 'assigned_to', 'sla_deadline', 'sla_breached', 'confidential'];

    public function index(Request $request)
    {
        $this->authorize('view_letters');

        $f = $this->filters($request);
        [$from, $to] = [$f['from'], $f['to']];
        $days     = (int) $from->diffInDays($to) + 1;
        $prevTo   = $from->copy()->subDay()->endOfDay();
        $prevFrom = $from->copy()->subDays($days)->startOfDay();

        $cur  = $this->query($f)->whereBetween('received_date', [$from->toDateString(), $to->toDateString()])->get(self::COLUMNS);
        $prev = $this->query($f)->whereBetween('received_date', [$prevFrom->toDateString(), $prevTo->toDateString()])->get(self::COLUMNS);
        $open = $this->query($f)->whereIn('status', self::OPEN)->get(self::COLUMNS);

        $m  = $this->metrics($cur);
        $pm = $this->metrics($prev);

        $categories  = Letter::categories();
        $senderTypes = Letter::senderTypes();
        $now         = now();

        // ── Volume over time (stacked by letter type) ──
        $bucket = $days <= 31 ? 'day' : ($days <= 120 ? 'week' : 'month');
        $volume = $this->volume($cur, $from, $to, $bucket);

        // ── Categories ──
        $byCategory = $cur->groupBy(fn ($l) => $l->letter_category ?: 'other')->map(function (Collection $g, $key) use ($categories, $prev, $now) {
            $mm = $this->metrics($g);
            return [
                'key'      => $key,
                'label'    => $categories[$key] ?? ucfirst($key),
                'count'    => $g->count(),
                'prev'     => $prev->filter(fn ($l) => ($l->letter_category ?: 'other') === $key)->count(),
                'open'     => $g->whereIn('status', self::OPEN)->count(),
                'overdue'  => $g->filter(fn ($l) => $this->isOverdue($l, $now))->count(),
                'median'   => $mm['median'],
                'responded'=> $mm['responded'],
                'onTime'   => $mm['onTimeRate'],
            ];
        })->sortByDesc('count')->values();

        // ── Sender types ──
        $bySender = $cur->groupBy('sender_type')->map(fn (Collection $g, $k) => [
            'label' => $senderTypes[$k] ?? ucfirst(str_replace('_', ' ', (string) $k)),
            'count' => $g->count(),
        ])->sortByDesc('count')->values();

        // ── SLA by priority ──
        $sla        = app(LetterSlaService::class);
        $byPriority = collect(['urgent', 'high', 'normal', 'low'])->map(function ($p) use ($cur, $sla) {
            $g  = $cur->where('priority', $p);
            $mm = $this->metrics($g);
            return [
                'key'      => $p,
                'label'    => ucfirst($p),
                'target'   => (int) now()->startOfDay()->diffInHours($sla->calculateDeadline($p, now()->startOfDay())),
                'count'    => $g->count(),
                'onTime'   => $mm['onTime'],
                'late'     => $mm['late'],
                'rate'     => $mm['onTimeRate'],
                'median'   => $mm['median'],
            ];
        });

        // ── Response-time distribution ──
        $bands = [['< 1 day', 0, 24], ['1–2 days', 24, 72], ['3–5 days', 72, 144], ['6–10 days', 144, 264], ['Over 10 days', 264, PHP_INT_MAX]];
        $responseDist = collect($bands)->map(fn ($b) => [
            'label' => $b[0],
            'count' => collect($m['hours'])->filter(fn ($h) => $h >= $b[1] && $h < $b[2])->count(),
        ]);

        // ── Ageing of letters still open (now, not limited to the period) ──
        $ageBands = [['0–2 days', 0, 3], ['3–7 days', 3, 8], ['8–14 days', 8, 15], ['15–30 days', 15, 31], ['Over 30 days', 31, PHP_INT_MAX]];
        $ageing = collect($ageBands)->map(fn ($b) => [
            'label' => $b[0],
            'count' => $open->filter(function ($l) use ($b, $now) {
                $age = $l->received_date ? (int) $l->received_date->copy()->startOfDay()->diffInDays($now) : 0;
                return $age >= $b[1] && $age < $b[2];
            })->count(),
        ]);

        // ── Weekday intake ──
        $weekdays = collect(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'])->map(fn ($d, $i) => [
            'label' => $d,
            'count' => $cur->filter(fn ($l) => $l->received_date && $l->received_date->dayOfWeekIso === $i + 1)->count(),
        ]);

        // ── Staff workload ──
        $userIds = $open->pluck('assigned_to')->merge($cur->pluck('responded_by'))->filter()->unique();
        $names   = User::whereIn('id', $userIds)->pluck('name', 'id');
        $staff   = $userIds->map(function ($id) use ($open, $cur, $names, $now) {
            $mine     = $open->where('assigned_to', $id);
            $resolved = $cur->where('responded_by', $id)->filter(fn ($l) => $l->responded_at);
            return [
                'id'       => $id,
                'name'     => $names[$id] ?? 'Former user',
                'open'     => $mine->count(),
                'overdue'  => $mine->filter(fn ($l) => $this->isOverdue($l, $now))->count(),
                'resolved' => $resolved->count(),
                'median'   => $this->median($resolved->map(fn ($l) => $this->responseHours($l))->all()),
            ];
        })->sortBy([['overdue', 'desc'], ['open', 'desc'], ['resolved', 'desc']])->values();
        $unassigned = [
            'open'    => $open->whereNull('assigned_to')->count(),
            'overdue' => $open->whereNull('assigned_to')->filter(fn ($l) => $this->isOverdue($l, $now))->count(),
        ];

        // ── Status mix of the period's letters ──
        $statusLabels = ['received' => 'Received', 'under_review' => 'Under review', 'responded' => 'Responded', 'approved' => 'Approved', 'rejected' => 'Rejected', 'archived' => 'Archived'];
        $statusMix = collect($statusLabels)->map(fn ($label, $k) => ['key' => $k, 'label' => $label, 'count' => $cur->where('status', $k)->count()])->values();

        $kpis = [
            'received'   => ['now' => $m['count'],      'prev' => $pm['count']],
            'resolved'   => ['now' => $m['resolved'],   'prev' => $pm['resolved'], 'rate' => $m['count'] ? (int) round($m['resolved'] / $m['count'] * 100) : null],
            'onTime'     => ['now' => $m['onTimeRate'], 'prev' => $pm['onTimeRate'], 'n' => $m['onTime'] + $m['late']],
            'median'     => ['now' => $m['median'],     'prev' => $pm['median']],
            'openNow'    => $open->count(),
            'overdueNow' => $open->filter(fn ($l) => $this->isOverdue($l, $now))->count(),
        ];

        $insights = $this->insights($kpis, $byCategory, $byPriority, $staff, $weekdays, $f['rangeLabel'], $m);

        return view('admin.letters.analytics', [
            'f' => $f, 'ranges' => self::RANGES, 'categories' => $categories, 'days' => $days,
            'prevFrom' => $prevFrom, 'prevTo' => $prevTo,
            'kpis' => $kpis, 'insights' => $insights, 'volume' => $volume, 'bucket' => $bucket,
            'byCategory' => $byCategory, 'bySender' => $bySender, 'byPriority' => $byPriority,
            'responseDist' => $responseDist, 'ageing' => $ageing, 'weekdays' => $weekdays,
            'staff' => $staff, 'unassigned' => $unassigned, 'statusMix' => $statusMix,
        ]);
    }

    /** CSV of the letters behind the report, with the same filters. */
    public function export(Request $request): StreamedResponse
    {
        $this->authorize('view_letters');
        $f       = $this->filters($request);
        $letters = $this->query($f)
            ->whereBetween('received_date', [$f['from']->toDateString(), $f['to']->toDateString()])
            ->with(['assignedTo:id,name', 'respondedBy:id,name'])
            ->orderBy('received_date')->get();
        $cats = Letter::categories();
        $now  = now();
        $name = 'letters-report-' . $f['from']->format('Ymd') . '-' . $f['to']->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($letters, $cats, $now) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Excel-friendly UTF-8
            fputcsv($out, ['Reference', 'Received', 'Type', 'Category', 'Priority', 'Subject', 'Sender', 'Sender type', 'Status',
                           'Assigned to', 'SLA deadline', 'First response', 'Response time (hours)', 'SLA result', 'Responded by']);
            foreach ($letters as $l) {
                $hours = $this->responseHours($l);
                fputcsv($out, [
                    $l->reference_number,
                    $l->received_date?->format('Y-m-d'),
                    ucfirst($l->letter_type),
                    $cats[$l->letter_category] ?? ucfirst((string) $l->letter_category),
                    ucfirst($l->priority),
                    $l->confidential ? 'Confidential' : $l->subject,
                    $l->confidential ? 'Confidential' : $l->sender_name,
                    ucfirst(str_replace('_', ' ', (string) $l->sender_type)),
                    ucfirst(str_replace('_', ' ', $l->status)),
                    $l->assignedTo?->name,
                    $l->sla_deadline?->format('Y-m-d H:i'),
                    $l->responded_at?->format('Y-m-d H:i'),
                    $hours === null ? '' : round($hours, 1),
                    match ($this->slaOutcome($l, $now)) { 'on_time' => 'On time', 'late' => 'Late', 'pending' => 'Not due yet', default => '' },
                    $l->respondedBy?->name,
                ]);
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ─────────────────────────────────────────────────────────────────────

    private function filters(Request $request): array
    {
        $range = (string) $request->query('range', '');
        // Old links used ?months=3|6|12
        if ($range === '' && $request->filled('months')) {
            $range = match ((int) $request->query('months')) { 3 => '90d', 12 => '12m', default => '6m' };
        }

        $to = now()->endOfDay();
        if ($range === 'custom') {
            try {
                $from = Carbon::parse((string) $request->query('from'))->startOfDay();
                $to   = Carbon::parse((string) $request->query('to', now()->toDateString()))->endOfDay();
            } catch (\Throwable) {
                $range = '90d';
            }
            if ($range === 'custom') {
                if ($from->gt($to)) [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
                if ($from->diffInDays($to) > 3 * 366) $from = $to->copy()->subYears(3)->startOfDay();
            }
        }
        if ($range !== 'custom') {
            $range = array_key_exists($range, self::RANGES) ? $range : '90d';
            $from  = match ($range) {
                '30d'  => now()->subDays(29)->startOfDay(),
                '6m'   => now()->subMonthsNoOverflow(6)->addDay()->startOfDay(),
                '12m'  => now()->subMonthsNoOverflow(12)->addDay()->startOfDay(),
                'ytd'  => now()->startOfYear(),
                default=> now()->subDays(89)->startOfDay(),
            };
        }

        $type = in_array($request->query('type'), ['incoming', 'outgoing', 'internal'], true) ? $request->query('type') : '';
        $cat  = array_key_exists((string) $request->query('category'), Letter::categories()) ? (string) $request->query('category') : '';

        return [
            'range' => $range, 'from' => $from, 'to' => $to, 'type' => $type, 'category' => $cat,
            'rangeLabel' => $range === 'custom'
                ? $from->format('j M Y') . ' – ' . $to->format('j M Y')
                : self::RANGES[$range],
        ];
    }

    private function query(array $f)
    {
        return Letter::query()
            ->when($f['type'], fn ($q, $t) => $q->where('letter_type', $t))
            ->when($f['category'], fn ($q, $c) => $q->where('letter_category', $c));
    }

    private function responseHours(Letter $l): ?float
    {
        if (! $l->responded_at || ! $l->created_at) return null;
        return max(0, $l->created_at->diffInMinutes($l->responded_at, false)) / 60;
    }

    /** on_time | late | pending | null (no deadline) */
    private function slaOutcome(Letter $l, Carbon $now): ?string
    {
        if (! $l->sla_deadline) return null;
        if ($l->responded_at) return $l->responded_at->lte($l->sla_deadline) ? 'on_time' : 'late';
        if (in_array($l->status, self::OPEN, true)) return $now->gt($l->sla_deadline) ? 'late' : 'pending';
        return $l->sla_breached ? 'late' : 'on_time';
    }

    private function isOverdue(Letter $l, Carbon $now): bool
    {
        return in_array($l->status, self::OPEN, true) && $l->sla_deadline && $now->gt($l->sla_deadline);
    }

    private function median(array $values): ?float
    {
        $values = array_values(array_filter($values, fn ($v) => $v !== null));
        if (! $values) return null;
        sort($values);
        $n = count($values);
        return $n % 2 ? $values[intdiv($n, 2)] : ($values[$n / 2 - 1] + $values[$n / 2]) / 2;
    }

    private function metrics(Collection $letters): array
    {
        $now      = now();
        $hours    = $letters->map(fn ($l) => $this->responseHours($l))->filter(fn ($h) => $h !== null)->values()->all();
        $outcomes = $letters->map(fn ($l) => $this->slaOutcome($l, $now))->countBy();
        $onTime   = (int) ($outcomes['on_time'] ?? 0);
        $late     = (int) ($outcomes['late'] ?? 0);

        return [
            'count'      => $letters->count(),
            'resolved'   => $letters->whereNotIn('status', self::OPEN)->count(),
            'responded'  => count($hours),
            'hours'      => $hours,
            'median'     => $this->median($hours),
            'onTime'     => $onTime,
            'late'       => $late,
            'onTimeRate' => ($onTime + $late) ? (int) round($onTime / ($onTime + $late) * 100) : null,
        ];
    }

    private function volume(Collection $letters, Carbon $from, Carbon $to, string $bucket): array
    {
        $keyOf = fn (Carbon $d) => match ($bucket) {
            'day'   => $d->toDateString(),
            'week'  => $d->copy()->startOfWeek()->toDateString(),
            default => $d->format('Y-m'),
        };
        $out    = [];
        $cursor = match ($bucket) { 'day' => $from->copy(), 'week' => $from->copy()->startOfWeek(), default => $from->copy()->startOfMonth() };
        while ($cursor->lte($to)) {
            $label = match ($bucket) {
                'day'   => $cursor->format('j M'),
                'week'  => 'Week of ' . $cursor->format('j M'),
                default => $cursor->format('M Y'),
            };
            $short = match ($bucket) { 'day' => $cursor->format('j'), 'week' => $cursor->format('j M'), default => $cursor->format('M') };
            $out[$keyOf($cursor)] = ['label' => $label, 'short' => $short, 'incoming' => 0, 'outgoing' => 0, 'internal' => 0];
            $cursor = match ($bucket) { 'day' => $cursor->addDay(), 'week' => $cursor->addWeek(), default => $cursor->addMonthNoOverflow() };
        }
        foreach ($letters as $l) {
            if (! $l->received_date) continue;
            $k = $keyOf($l->received_date);
            if (isset($out[$k][$l->letter_type])) $out[$k][$l->letter_type]++;
        }
        return array_values($out);
    }

    private function fmtHours(?float $h): string
    {
        if ($h === null) return '—';
        return $h < 48 ? round($h) . ' h' : round($h / 24, 1) . ' days';
    }

    private function insights($kpis, Collection $byCategory, Collection $byPriority, Collection $staff, Collection $weekdays, string $rangeLabel, array $m): array
    {
        $out = [];
        $r = $kpis['received'];
        if ($r['now'] === 0) {
            return [['tone' => '', 'text' => 'No letters were received in this period. Try a longer range.']];
        }
        if ($r['prev'] > 0) {
            $pct = (int) round(($r['now'] - $r['prev']) / $r['prev'] * 100);
            if (abs($pct) >= 10) {
                $out[] = ['tone' => $pct > 0 ? 'warn' : '', 'text' => "Intake is <b>" . ($pct > 0 ? 'up' : 'down') . ' ' . abs($pct) . "%</b> on the previous period ({$r['now']} letters vs {$r['prev']})."];
            }
        }
        if ($top = $byCategory->first()) {
            $share = (int) round($top['count'] / max(1, $r['now']) * 100);
            if ($share >= 25 && $byCategory->count() > 1) {
                $out[] = ['tone' => '', 'text' => "<b>" . e($top['label']) . "</b> makes up {$share}% of all letters ({$top['count']})."];
            }
        }
        $slow = $byCategory->filter(fn ($c) => $c['responded'] >= 3 && $c['median'] !== null)->sortByDesc('median')->first();
        if ($slow && $m['median'] && $slow['median'] > $m['median'] * 1.5) {
            $out[] = ['tone' => 'warn', 'text' => "<b>" . e($slow['label']) . "</b> letters are the slowest to answer: a typical reply takes " . $this->fmtHours($slow['median']) . " against " . $this->fmtHours($m['median']) . " overall."];
        }
        $weak = $byPriority->filter(fn ($p) => $p['rate'] !== null && ($p['onTime'] + $p['late']) >= 3 && $p['rate'] < 80)->sortBy('rate')->first();
        if ($weak) {
            $out[] = ['tone' => 'warn', 'text' => "Only <b>{$weak['rate']}%</b> of " . strtolower($weak['label']) . "-priority letters met their {$weak['target']}-hour target."];
        }
        $busy = $staff->first();
        if ($busy && $busy['overdue'] >= 2) {
            $out[] = ['tone' => 'warn', 'text' => "<b>" . e($busy['name']) . "</b> holds {$busy['overdue']} overdue letters. Consider reassigning some."];
        }
        $peak = $weekdays->sortByDesc('count')->first();
        if ($peak && $peak['count'] >= 5 && $peak['count'] >= $weekdays->sum('count') * 0.3) {
            $out[] = ['tone' => '', 'text' => "Most letters arrive on <b>{$peak['label']}</b>. Plan desk cover for that day."];
        }
        if ($kpis['onTime']['now'] !== null && $kpis['onTime']['now'] >= 90 && $kpis['onTime']['n'] >= 5) {
            $out[] = ['tone' => 'ok', 'text' => "<b>{$kpis['onTime']['now']}%</b> of letters were answered within their deadline. Well done."];
        }
        return array_slice($out ?: [['tone' => 'ok', 'text' => 'Nothing unusual in this period.']], 0, 5);
    }
}

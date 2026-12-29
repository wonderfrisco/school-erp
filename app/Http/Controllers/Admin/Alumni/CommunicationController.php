<?php

namespace App\Http\Controllers\Admin\Alumni;

use App\Http\Controllers\Controller;
use App\Models\Alumni;
use App\Models\AlumniCampaign;
use App\Models\AlumniSmsOptOut;
use App\Services\AlumniCampaignService;
use App\Services\AlumniService;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** SMS campaigns to alumni, with history, templates, cost estimate and the opt-out list. */
class CommunicationController extends Controller
{
    public function __construct(private AlumniService $alumni, private AlumniCampaignService $campaigns) {}

    public function index(Request $request): View
    {
        $this->authorize('send_alumni_messages');
        $school = current_school();

        // Unique valid numbers per year group (opt-outs removed), for the live preview.
        $counts  = $this->alumni->recipientCountsByYear();
        $price   = $this->campaigns->pricePerSms($school);
        $blocked = AlumniSmsOptOut::pluck('phone')->flip();

        // Reach per year group: active alumni, reachable numbers, no usable number, opted out.
        $reach = [];
        $totals = ['active' => 0, 'no_phone' => 0, 'opted_out' => 0];
        Alumni::where('status', Alumni::STATUS_ACTIVE)->get(['graduation_year', 'phone_number'])
            ->each(function ($a) use (&$reach, &$totals, $blocked) {
                $y = (string) $a->graduation_year;
                $reach[$y] ??= ['year' => $y, 'active' => 0, 'no_phone' => 0, 'opted_out' => 0];
                $reach[$y]['active']++;
                $totals['active']++;
                $phone = PhoneNumber::normalizeGhana((string) $a->phone_number);
                if (! $phone) {
                    $reach[$y]['no_phone']++;
                    $totals['no_phone']++;
                } elseif (isset($blocked[$phone])) {
                    $reach[$y]['opted_out']++;
                    $totals['opted_out']++;
                }
            });
        $reach = collect($reach)->map(fn ($r) => $r + [
            'numbers' => $counts[$r['year']] ?? 0,
            'pct'     => $r['active'] ? (int) round(($r['active'] - $r['no_phone'] - $r['opted_out']) / $r['active'] * 100) : 0,
        ])->sortByDesc('year')->values();

        // Sending history and spend.
        $history = AlumniCampaign::with('sender:id,name')->latest()->paginate(15)->withQueryString();
        $recent  = AlumniCampaign::where('created_at', '>=', now()->subMonths(5)->startOfMonth())->get(['recipients', 'segments', 'estimated_cost', 'sent_count', 'status', 'created_at']);

        $months = collect(range(5, 0))->map(function ($back) use ($recent) {
            $m    = now()->subMonths($back)->startOfMonth();
            $rows = $recent->filter(fn ($c) => $c->created_at->isSameMonth($m));

            return [
                'label'    => $m->format('M'),
                'full'     => $m->format('F Y'),
                'messages' => $rows->count(),
                'credits'  => (int) $rows->sum(fn ($c) => $c->recipients * $c->segments),
                'cost'     => (float) $rows->sum('estimated_cost'),
            ];
        });

        $done      = $recent->where('status', '!=', 'queued')->where('created_at', '>=', now()->subDays(90));
        $delivered = $done->sum('recipients') ? (int) round($done->sum('sent_count') / $done->sum('recipients') * 100) : null;
        $last      = AlumniCampaign::latest()->first(['created_at', 'audience']);

        return view('admin.alumni.communication.index', [
            'years'           => $this->alumni->years(),
            'recipientCounts' => $counts,
            'selectedYear'    => (string) $request->query('year', ''),
            'templates'       => config('school-erp.alumni.sms_templates', []),
            'price'           => $price,
            'senderName'      => $school->sms_sender_id ?? $school->short_name ?? config('sms.sender_id') ?? $school->name,
            'history'         => $history,
            'optOuts'         => AlumniSmsOptOut::with('alumni:id,full_name,graduation_year')->latest()->limit(50)->get(),
            'optOutCount'     => AlumniSmsOptOut::count(),
            'reach'           => $reach,
            'stats'           => [
                'active'     => $totals['active'],
                'numbers'    => $counts[''] ?? 0,
                'no_phone'   => $totals['no_phone'],
                'opted_out'  => $totals['opted_out'],
                'reach_pct'  => $totals['active'] ? (int) round(($totals['active'] - $totals['no_phone'] - $totals['opted_out']) / $totals['active'] * 100) : 0,
                'month_msgs' => $months->last()['messages'],
                'month_sms'  => $months->last()['credits'],
                'month_cost' => $months->last()['cost'],
                'delivered'  => $delivered,
                'queued'     => AlumniCampaign::where('status', 'queued')->count(),
                'last'       => $last,
            ],
            'months'          => $months,
        ]);
    }

    public function send(Request $request): RedirectResponse
    {
        $this->authorize('send_alumni_messages');

        $data = $request->validate([
            'message' => 'required|string|min:5|max:480',
            'year'    => 'nullable|integer',
        ]);

        $year   = isset($data['year']) ? (string) $data['year'] : null;
        $phones = $this->alumni->smsRecipients($year);

        if ($phones === []) {
            return back()->withInput()->with('error', 'No alumni with a valid phone number match that selection.');
        }

        $campaign = $this->campaigns->send(current_school(), $phones, trim($data['message']), $year ? "Class of {$year}" : 'All alumni', $request->user());

        return redirect()->route('admin.alumni.communication.index')
            ->with('success', 'SMS to '.number_format($campaign->recipients).' unique number(s) is being sent in the background. Estimated cost: '
                .school_currency().' '.number_format((float) $campaign->estimated_cost, 2).'.');
    }

    public function storeOptOut(Request $request): RedirectResponse
    {
        $this->authorize('send_alumni_messages');

        $data = $request->validate(['phone' => 'required|string|max:20']);

        if (! $this->campaigns->optOut((int) current_school_id(), $data['phone'], 'staff')) {
            return back()->withErrors(['phone' => 'That is not a valid Ghana phone number.']);
        }

        return back()->with('success', 'Number added to the opt-out list. It will not get alumni bulk SMS.');
    }

    public function destroyOptOut(AlumniSmsOptOut $optOut): RedirectResponse
    {
        $this->authorize('send_alumni_messages');

        $optOut->delete();

        return back()->with('success', 'Number removed from the opt-out list.');
    }
}

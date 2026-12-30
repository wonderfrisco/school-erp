<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendSmsCampaignChunkJob;
use App\Models\SmsCampaign;
use App\Models\SmsCampaignRecipient;
use App\Models\Staff;
use App\Services\AuditService;
use App\Services\SmsAudienceService;
use App\Services\SmsService;
use App\Support\PhoneNumber;
use App\Support\SmsText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Bulk SMS: build an audience, preview the personalised messages and their
 * real cost, send a test to yourself, then send as a background campaign.
 */
class SmsCampaignController extends Controller
{
    private const CHUNK = 200;

    public function __construct(private SmsAudienceService $audiences, private AuditService $audit) {}

    /** Live recipient count, cost and sample messages for the builder. */
    public function preview(Request $request): JsonResponse
    {
        $this->authorize('send_sms');
        [$spec, $message] = $this->validated($request, messageRequired: false);
        $built = $this->build($spec, (string) $message);

        return response()->json($this->summary($built, $spec, (string) $message));
    }

    /** Send the message, filled in for the first recipient, to my own phone. */
    public function test(Request $request, SmsService $sms): JsonResponse
    {
        $this->authorize('send_sms');
        [$spec, $message] = $this->validated($request);

        $user = $request->user();
        $phone = PhoneNumber::normalizeGhana((string) ($user->phone ?: Staff::where('user_id', $user->id)->value('phone_number')));
        if (! $phone) {
            return response()->json(['ok' => false, 'message' => 'Your account has no valid phone number. Add one to your profile first.'], 422);
        }

        $built = $this->build($spec, $message);
        $text = $built['messages']->first()['message'] ?? SmsAudienceService::render($message, $this->sampleVars($spec));
        $ok = $sms->send($phone, '[TEST] '.$text, current_school(), bypassQuietHours: true);

        return response()->json(['ok' => $ok, 'message' => $ok
            ? 'Test sent to '.substr($phone, 0, 7).'•••'.substr($phone, -3).'.'
            : 'The SMS provider did not accept the test. Check SMS settings and balance.']);
    }

    /** Create the campaign and hand it to the queue. */
    public function store(Request $request, SmsService $sms): JsonResponse
    {
        $this->authorize('send_sms');
        [$spec, $message] = $this->validated($request);
        $built = $this->build($spec, $message);
        $summary = $this->summary($built, $spec, $message);

        $error = match (true) {
            (bool) $summary['unknown_placeholders'] => 'This audience can’t fill '.implode(', ', $summary['unknown_placeholders']).'. Remove it or pick another audience.',
            $summary['count'] === 0                 => 'Nobody matches this audience.',
            $summary['max_segments'] > SmsText::MAX_SEGMENTS => 'The message is too long ('.$summary['max_segments'].' SMS). Keep it within '.SmsText::MAX_SEGMENTS.' SMS.',
            default => null,
        };
        if ($error) {
            return response()->json(['message' => $error], 422);
        }

        $school = current_school();
        $until = $sms->quietHoursEnd($school);

        $campaign = DB::transaction(function () use ($school, $request, $built, $spec, $message, $summary, $until) {
            $campaign = SmsCampaign::create([
                'school_id'        => $school->id,
                'created_by'       => $request->user()->id,
                'audience_label'   => mb_substr($built['label'], 0, 255),
                'audience'         => $spec,
                'message'          => $message,
                'personalised'     => $summary['personalised'],
                'status'           => $until ? 'waiting' : 'queued',
                'send_after'       => $until,
                'recipients_count' => $summary['count'],
                'skipped_count'    => $summary['skipped_count'],
                'credits'          => $summary['credits'],
            ]);
            foreach ($built['messages']->chunk(500) as $rows) {
                SmsCampaignRecipient::insert($rows->map(fn ($r) => [
                    'sms_campaign_id' => $campaign->id, 'phone' => $r['phone'], 'name' => mb_substr($r['name'], 0, 255),
                    'message' => $r['message'], 'segments' => $r['segments'], 'status' => 'pending',
                ])->all());
            }

            return $campaign;
        });

        SmsCampaignRecipient::where('sms_campaign_id', $campaign->id)->orderBy('id')->pluck('id')
            ->chunk(self::CHUNK)->each(function ($ids) use ($campaign, $until) {
                $job = SendSmsCampaignChunkJob::dispatch($campaign->id, $ids->values()->all());
                if ($until) {
                    $job->delay($until);
                }
            });

        $this->audit->log('sms.campaign.created', $campaign, null, null,
            "Bulk SMS to {$campaign->recipients_count} recipient(s): {$campaign->audience_label}");

        return response()->json(['redirect' => route('admin.communication.sms.campaigns.show', $campaign)]);
    }

    public function show(SmsCampaign $campaign)
    {
        $this->authorize('send_sms');

        $recipients = $campaign->recipients()
            ->when(request('status'), fn ($q, $s) => $q->where('status', $s))
            ->orderByRaw("CASE status WHEN 'failed' THEN 0 WHEN 'pending' THEN 1 ELSE 2 END")->orderBy('id')
            ->paginate(50)->withQueryString();

        return view('admin.communication.campaign', [
            'campaign'   => $campaign->load('creator:id,name'),
            'recipients' => $recipients,
        ]);
    }

    /** Polled by the campaign page while it sends. */
    public function status(SmsCampaign $campaign): JsonResponse
    {
        $this->authorize('send_sms');

        return response()->json([
            'status'       => $campaign->status,
            'status_label' => $campaign->statusLabel(),
            'sent'         => $campaign->sent_count,
            'failed'       => $campaign->failed_count,
            'pending'      => $campaign->pendingCount(),
            'percent'      => $campaign->progressPercent(),
            'send_after'   => $campaign->send_after?->format('j M, g:i a'),
        ]);
    }

    // ── Helpers ─────────────────────────────────────────────────────────────

    private function validated(Request $request, bool $messageRequired = true): array
    {
        $data = $request->validate([
            'audience'                => 'required|array',
            'audience.group'          => 'required|in:'.implode(',', SmsAudienceService::GROUPS),
            'audience.primary_only'   => 'nullable|boolean',
            'audience.class_ids'      => 'nullable|array',
            'audience.class_ids.*'    => 'integer',
            'audience.levels'         => 'nullable|array',
            'audience.levels.*'       => 'integer|min:1|max:6',
            'audience.program_ids'    => 'nullable|array',
            'audience.program_ids.*'  => 'integer',
            'audience.house_ids'      => 'nullable|array',
            'audience.house_ids.*'    => 'integer',
            'audience.residence'      => 'nullable|in:Day,Boarding',
            'audience.gender'         => 'nullable|in:male,female',
            'audience.owing_min'      => 'nullable|numeric|min:0',
            'audience.absent_today'   => 'nullable|boolean',
            'audience.departments'    => 'nullable|array',
            'audience.departments.*'  => 'string|max:100',
            'audience.phones'         => 'nullable|string|max:20000',
            'message'                 => ($messageRequired ? 'required' : 'nullable').'|string|max:2000',
        ]);

        $spec = $data['audience'];
        $spec['primary_only'] = (bool) ($spec['primary_only'] ?? true);
        $spec['absent_today'] = (bool) ($spec['absent_today'] ?? false);

        return [$spec, trim((string) ($data['message'] ?? ''))];
    }

    /** Resolve the audience and fill in every recipient's message. */
    private function build(array $spec, string $message): array
    {
        $resolved = $this->audiences->resolve($spec, current_school());
        $messages = $resolved['recipients']->map(function ($r) use ($message) {
            $text = SmsAudienceService::render($message, $r['vars']);

            return ['phone' => $r['phone'], 'name' => $r['name'], 'message' => $text, 'segments' => SmsText::analyse($text)['segments']];
        });

        return ['messages' => $messages, 'skipped' => $resolved['skipped'], 'label' => $resolved['label']];
    }

    private function summary(array $built, array $spec, string $message): array
    {
        $messages = $built['messages'];
        $unicode = $message !== '' ? $messages->filter(fn ($m) => SmsText::analyse($m['message'])['encoding'] === 'unicode')->count() : 0;

        return [
            'label'                => $built['label'],
            'count'                => $messages->count(),
            'skipped_count'        => $built['skipped']->count(),
            'skipped'              => $built['skipped']->take(100)->values(),
            'credits'              => $message !== '' ? (int) $messages->sum('segments') : 0,
            'max_segments'         => (int) $messages->max('segments'),
            'unicode_recipients'   => $unicode,
            'personalised'         => (bool) preg_match('/\{\w+\}/', $message),
            'unknown_placeholders' => SmsAudienceService::unknownPlaceholders($message, $spec['group']),
            'placeholders'         => SmsAudienceService::placeholdersFor($spec['group']),
            'samples'              => $messages->take(5)->map(fn ($m) => [
                'name' => $m['name'], 'phone' => $m['phone'], 'message' => $m['message'], 'segments' => $m['segments'],
            ])->values(),
        ];
    }

    private function sampleVars(array $spec): array
    {
        return collect(SmsAudienceService::placeholdersFor($spec['group']))->map(fn ($d, $k) => '['.$k.']')->all();
    }
}

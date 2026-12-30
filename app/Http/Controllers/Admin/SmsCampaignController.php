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
use App\Services\WhatsAppService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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
    public function preview(Request $request, SmsService $sms): JsonResponse
    {
        $this->authorize('send_sms');
        [$spec, $message] = $this->validated($request, messageRequired: false);
        $built = $this->build($spec, (string) $message);
        $summary = $this->summary($built, $spec, (string) $message);
        $threshold = self::approvalThreshold();

        return response()->json($summary + [
            'balance'        => $sms->balance(current_school()),
            'needs_approval' => $threshold > 0 && $summary['credits'] >= $threshold && ! self::canApprove($request->user()),
        ]);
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

    /** Create the campaign and hand it to the queue (or hold it for approval / a set time). */
    public function store(Request $request, SmsService $sms): JsonResponse
    {
        $this->authorize('send_sms');
        [$spec, $message] = $this->validated($request);
        $extra = $request->validate([
            'scheduled_for' => 'nullable|date|after:now|before:+90 days',
            'channel'       => 'nullable|in:'.implode(',', array_keys(self::channels())),
        ], ['scheduled_for.after' => 'Pick a send time in the future.']);
        $built = $this->build($spec, $message);
        $summary = $this->summary($built, $spec, $message);

        $error = match (true) {
            (bool) $summary['unknown_placeholders'] => 'This audience can’t fill '.implode(', ', $summary['unknown_placeholders']).'. Remove it or pick another audience.',
            $summary['count'] === 0                 => 'Nobody matches this audience.',
            $summary['max_segments'] > SmsText::MAX_SEGMENTS => 'The message is too long ('.$summary['max_segments'].' SMS). Keep it within '.SmsText::MAX_SEGMENTS.' SMS.',
            default => $this->balanceError($sms, $summary['credits']),
        };
        if ($error) {
            return response()->json(['message' => $error], 422);
        }

        $campaign = $this->launch($request, $sms, $built['messages'], [
            'audience_label' => $built['label'],
            'audience'       => $spec,
            'message'        => $message,
            'personalised'   => $summary['personalised'],
            'skipped_count'  => $summary['skipped_count'],
            'channel'        => $extra['channel'] ?? 'sms',
            'scheduled_for'  => isset($extra['scheduled_for']) ? Carbon::parse($extra['scheduled_for']) : null,
        ]);

        return response()->json(['redirect' => route('admin.communication.sms.campaigns.show', $campaign)]);
    }

    /** Send again to everyone the last attempt didn't reach (failed or undelivered). */
    public function resend(Request $request, SmsCampaign $campaign, SmsService $sms): RedirectResponse
    {
        $this->authorize('send_sms');
        if (! in_array($campaign->status, ['completed', 'cancelled'], true)) {
            return back()->with('error', 'Wait for this broadcast to finish before resending.');
        }

        $school = current_school();
        $rows = $campaign->recipients()->needsResend()->orderBy('id')->get(['phone', 'name', 'message', 'segments']);
        $optedOut = SmsAudienceService::optedOut($school, $rows->pluck('phone')->all());
        $rows = $rows->reject(fn ($r) => isset($optedOut[$r->phone]))
            ->map(fn ($r) => ['phone' => $r->phone, 'name' => (string) $r->name, 'message' => $r->message, 'segments' => $r->segments])->values();
        if ($rows->isEmpty()) {
            return back()->with('error', 'There is nobody to resend to: everyone was reached, or the rest are on the do-not-text list.');
        }
        if ($error = $this->balanceError($sms, (int) $rows->sum('segments'))) {
            return back()->with('error', $error);
        }

        $retry = $this->launch($request, $sms, $rows, [
            'parent_campaign_id' => $campaign->id,
            'audience_label'     => 'Resend: '.$campaign->audience_label,
            'audience'           => $campaign->audience,
            'message'            => $campaign->message,
            'personalised'       => $campaign->personalised,
            'skipped_count'      => 0,
            'channel'            => 'sms',
        ]);

        return redirect()->route('admin.communication.sms.campaigns.show', $retry)
            ->with('success', 'Resending to '.$rows->count().' recipient(s).');
    }

    public function approve(Request $request, SmsCampaign $campaign, SmsService $sms): RedirectResponse
    {
        $this->authorize('send_sms');
        abort_unless(self::canApprove($request->user()), 403);
        if ($campaign->status !== 'pending_approval') {
            return back()->with('error', 'This broadcast is not waiting for approval.');
        }
        if ($error = $this->balanceError($sms, $campaign->credits)) {
            return back()->with('error', $error);
        }

        $campaign->update(['approved_by' => $request->user()->id, 'approved_at' => now()]);
        $this->queueSend($campaign, $sms);
        $this->audit->log('sms.campaign.approved', $campaign, null, null, "Approved bulk SMS #{$campaign->id}");

        return back()->with('success', 'Approved. '.($campaign->status === 'scheduled' ? 'It will go out at the scheduled time.' : 'Sending has started.'));
    }

    public function reject(Request $request, SmsCampaign $campaign): RedirectResponse
    {
        $this->authorize('send_sms');
        abort_unless(self::canApprove($request->user()), 403);
        $data = $request->validate(['note' => 'nullable|string|max:255']);
        if ($campaign->status !== 'pending_approval') {
            return back()->with('error', 'This broadcast is not waiting for approval.');
        }

        $campaign->update([
            'status' => 'rejected', 'review_note' => $data['note'] ?? null,
            'approved_by' => $request->user()->id, 'approved_at' => now(), 'completed_at' => now(),
        ]);
        $campaign->recipients()->where('status', 'pending')->update(['status' => 'cancelled']);
        $this->audit->log('sms.campaign.rejected', $campaign, null, null, "Rejected bulk SMS #{$campaign->id}");

        return back()->with('success', 'Not approved. Nothing was sent.');
    }

    /** Stop a scheduled, waiting or sending broadcast; whatever already went stays sent. */
    public function cancel(Request $request, SmsCampaign $campaign): RedirectResponse
    {
        $this->authorize('send_sms');
        $user = $request->user();
        abort_unless($campaign->created_by === $user->id || self::canApprove($user), 403);
        if (! $campaign->isCancellable()) {
            return back()->with('error', 'This broadcast can no longer be cancelled.');
        }

        $campaign->update(['status' => 'cancelled', 'cancelled_by' => $user->id, 'cancelled_at' => now(), 'completed_at' => now()]);
        $stopped = $campaign->recipients()->where('status', 'pending')->update(['status' => 'cancelled']);
        $this->audit->log('sms.campaign.cancelled', $campaign, null, null, "Cancelled bulk SMS #{$campaign->id} ({$stopped} not sent)");

        return back()->with('success', $stopped ? "Cancelled. {$stopped} message(s) will not be sent." : 'Cancelled.');
    }

    public function show(SmsCampaign $campaign)
    {
        $this->authorize('send_sms');

        $recipients = $campaign->recipients()
            ->when(request('status'), fn ($q, $s) => match ($s) {
                'delivered'   => $q->where('status', 'sent')->where('channel', 'sms')->whereIn('delivery_status', SmsCampaignRecipient::DELIVERED),
                'undelivered' => $q->where('status', 'sent')->whereIn('delivery_status', SmsCampaignRecipient::UNDELIVERED),
                'whatsapp'    => $q->where('status', 'sent')->where('channel', 'whatsapp'),
                default       => $q->where('status', $s),
            })
            ->orderByRaw("CASE status WHEN 'failed' THEN 0 WHEN 'pending' THEN 1 ELSE 2 END")->orderBy('id')
            ->paginate(50)->withQueryString();

        $user = request()->user();

        return view('admin.communication.campaign', [
            'campaign'   => $campaign->load('creator:id,name', 'approver:id,name', 'canceller:id,name', 'parent:id,audience_label'),
            'recipients' => $recipients,
            'canApprove' => self::canApprove($user),
            'canCancel'  => $campaign->isCancellable() && ($campaign->created_by === $user->id || self::canApprove($user)),
            'resendable' => in_array($campaign->status, ['completed', 'cancelled'], true) ? $campaign->recipients()->needsResend()->count() : 0,
            'statusCounts' => $campaign->recipients()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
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
            'delivered'    => $campaign->delivered_count,
            'undelivered'  => $campaign->undelivered_count,
            'awaiting'     => $campaign->awaitingReportCount(),
            'whatsapp'     => $campaign->whatsapp_count,
            'delivered_percent' => $campaign->deliveredPercent(),
        ]);
    }

    // ── Helpers ─────────────────────────────────────────────────────────────

    /** Roles that can approve big broadcasts (and whose own sends never need approval). */
    public const APPROVER_ROLES = ['super_admin', 'school_admin', 'headmaster'];

    public static function canApprove($user): bool
    {
        return $user && $user->hasAnyRole(self::APPROVER_ROLES);
    }

    /** Credits at or above which a non-approver's broadcast waits for approval; 0 = never. */
    public static function approvalThreshold(): int
    {
        return max(0, (int) current_school()->getSetting('sms_approval_threshold', 0));
    }

    /** @return array<string, string> channel => label, only those this school can use */
    public static function channels(): array
    {
        $school = current_school();
        $channels = ['sms' => 'SMS only'];
        if (trim((string) $school->getSetting('whatsapp_broadcast_template', '')) !== '' && app(WhatsAppService::class)->isEnabled($school)) {
            $channels['whatsapp_sms'] = 'WhatsApp first, SMS if not on WhatsApp';
        }

        return $channels;
    }

    /** "Not enough credits" when the provider's balance can't cover this send; null when fine or unknown. */
    private function balanceError(SmsService $sms, int $credits): ?string
    {
        $balance = $sms->balance(current_school(), fresh: true);
        if ($balance === null || $credits <= $balance['credits']) {
            return null;
        }

        return 'Not enough SMS credits: this needs '.number_format($credits).' and the account has '
            .number_format($balance['credits']).'. Top up with your SMS provider, or send to fewer people.';
    }

    /**
     * Save the campaign and its recipients, then queue it, or hold it for
     * approval when it is over the school's threshold.
     *
     * @param  \Illuminate\Support\Collection<int, array{phone: string, name: string, message: string, segments: int}>  $rows
     */
    private function launch(Request $request, SmsService $sms, $rows, array $attributes): SmsCampaign
    {
        $school = current_school();
        $user = $request->user();
        $credits = (int) $rows->sum('segments');
        $threshold = self::approvalThreshold();
        $needsApproval = $threshold > 0 && $credits >= $threshold && ! self::canApprove($user);

        $campaign = DB::transaction(function () use ($school, $user, $rows, $attributes, $credits, $needsApproval) {
            $campaign = SmsCampaign::create([
                ...$attributes,
                'school_id'        => $school->id,
                'created_by'       => $user->id,
                'audience_label'   => mb_substr($attributes['audience_label'], 0, 255),
                'status'           => $needsApproval ? 'pending_approval' : 'queued',
                'recipients_count' => $rows->count(),
                'credits'          => $credits,
            ]);
            foreach ($rows->chunk(500) as $chunk) {
                SmsCampaignRecipient::insert($chunk->map(fn ($r) => [
                    'sms_campaign_id' => $campaign->id, 'phone' => $r['phone'], 'name' => mb_substr((string) $r['name'], 0, 255),
                    'message' => $r['message'], 'segments' => $r['segments'], 'status' => 'pending', 'channel' => 'sms',
                ])->all());
            }

            return $campaign;
        });

        if (! $needsApproval) {
            $this->queueSend($campaign, $sms);
        }

        $what = $campaign->parent_campaign_id ? 'Resend of bulk SMS' : 'Bulk SMS';
        $this->audit->log('sms.campaign.created', $campaign, null, null,
            "{$what} to {$campaign->recipients_count} recipient(s): {$campaign->audience_label}".($needsApproval ? ' (awaiting approval)' : ''));

        return $campaign;
    }

    /** Queue the send jobs, delayed to the scheduled time and/or the end of quiet hours. */
    private function queueSend(SmsCampaign $campaign, SmsService $sms): void
    {
        $school = current_school();
        $scheduled = $campaign->scheduled_for?->isFuture() ? $campaign->scheduled_for : null;
        $quietUntil = $scheduled ? null : $sms->quietHoursEnd($school);
        $until = $scheduled ?? $quietUntil;

        $campaign->update([
            'status'     => $scheduled ? 'scheduled' : ($quietUntil ? 'waiting' : 'queued'),
            'send_after' => $quietUntil,
        ]);

        SmsCampaignRecipient::where('sms_campaign_id', $campaign->id)->where('status', 'pending')->orderBy('id')->pluck('id')
            ->chunk(self::CHUNK)->each(function ($ids) use ($campaign, $until) {
                $job = SendSmsCampaignChunkJob::dispatch($campaign->id, $ids->values()->all());
                if ($until) {
                    $job->delay($until);
                }
            });
    }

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
            'audience.all_numbers'    => 'nullable|boolean',
            'audience.departments'    => 'nullable|array',
            'audience.departments.*'  => 'string|max:100',
            'audience.phones'         => 'nullable|string|max:20000',
            'message'                 => ($messageRequired ? 'required' : 'nullable').'|string|max:2000',
        ]);

        $spec = $data['audience'];
        $spec['primary_only'] = (bool) ($spec['primary_only'] ?? true);
        $spec['absent_today'] = (bool) ($spec['absent_today'] ?? false);
        $spec['all_numbers'] = (bool) ($spec['all_numbers'] ?? false);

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

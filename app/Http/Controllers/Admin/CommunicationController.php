<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\EmailTemplate;
use App\Models\Guardian;
use App\Models\SchoolClass;
use App\Models\SmsLog;
use App\Models\SmsTemplate;
use App\Models\Staff;
use App\Models\Student;
use App\Models\WhatsAppLog;
use App\Services\CsvExportService;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class CommunicationController extends Controller
{
    public function index()
    {
        $this->authorize('send_announcements');

        $now = now();

        // Recent announcements — urgent first, then newest
        $recentAnnouncements = Announcement::with('createdBy')
            ->orderByDesc('is_urgent')
            ->orderByDesc('published_at')
            ->limit(5)
            ->get();

        // Announcement stats
        $annStats = [
            'total' => Announcement::count(),
            'active' => Announcement::where('published_at', '<=', $now)
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', $now))->count(),
            'urgent' => Announcement::where('is_urgent', true)->count(),
            'scheduled' => Announcement::where(fn ($q) => $q->where('published_at', '>', $now)->orWhereNull('published_at'))->count(),
        ];

        // SMS stats
        $smsToday = SmsLog::whereDate('sent_at', today())->count();
        $smsMonth = SmsLog::whereMonth('sent_at', $now->month)->whereYear('sent_at', $now->year)->count();
        $smsSentMonth = SmsLog::whereMonth('sent_at', $now->month)->whereYear('sent_at', $now->year)->where('status', 'sent')->count();
        $smsFailMonth = SmsLog::whereMonth('sent_at', $now->month)->whereYear('sent_at', $now->year)->where('status', 'failed')->count();
        $smsDelivRate = $smsMonth > 0 ? round($smsSentMonth / $smsMonth * 100) : null;

        // Bulk SMS audience builder options
        $classes = SchoolClass::where('is_active', true)->orderBy('level_number')->orderBy('name')->get(['id', 'name', 'level_number']);
        $smsOptions = [
            'classes'      => $classes->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values(),
            'levels'       => $classes->pluck('level_number')->filter()->unique()->sort()->values(),
            'programs'     => \App\Models\Program::orderBy('name')->get(['id', 'name']),
            'houses'       => \App\Models\House::orderBy('name')->get(['id', 'name']),
            'departments'  => Staff::where('status', 'active')->whereNotNull('department')->where('department', '!=', '')
                ->distinct()->orderBy('department')->pluck('department'),
            'placeholders' => collect(\App\Services\SmsAudienceService::GROUPS)
                ->mapWithKeys(fn ($g) => [$g => \App\Services\SmsAudienceService::placeholdersFor($g)]),
            'replacements' => \App\Support\SmsText::REPLACEMENTS,
            'max_segments' => \App\Support\SmsText::MAX_SEGMENTS,
            'gsm'          => [\App\Support\SmsText::GSM_BASIC, \App\Support\SmsText::GSM_EXTENDED],
            'currency'     => current_school()->currency(),
            'sender'       => current_school()->sms_sender_id ?? current_school()->short_name,
            'quiet_until'  => app(\App\Services\SmsService::class)->quietHoursEnd(current_school())?->format('g:i a'),
            'channels'     => SmsCampaignController::channels(),
            'saved'        => \App\Models\SmsSavedAudience::orderBy('name')->get(['id', 'name', 'audience']),
            'approval_threshold' => SmsCampaignController::approvalThreshold(),
            'can_approve'  => SmsCampaignController::canApprove(request()->user()),
            'opt_outs'     => \App\Models\SmsOptOut::count(),
            'numbers_to_fix' => array_sum(array_intersect_key(app(\App\Services\PhoneFixService::class)->counts(), array_flip(['fix', 'missing']))),
            'ai'           => \App\Services\SmsWriterService::enabled() ? \App\Services\SmsWriterService::ACTIONS : null,
            'languages'    => \App\Services\SmsWriterService::LANGUAGES,
        ];
        $recentCampaigns = \App\Models\SmsCampaign::with('creator:id,name')->latest()->limit(8)->get();

        // SMS Templates
        $templates = SmsTemplate::where('is_active', true)->orderBy('category')->orderBy('name')->get();

        // WhatsApp stats
        $waEnabled = current_school()->getSetting('whatsapp_enabled', 'false') === 'true';
        $waToday = $waEnabled ? WhatsAppLog::whereDate('sent_at', today())->count() : 0;
        $waMonthlyCounts = $waEnabled
            ? WhatsAppLog::whereMonth('sent_at', $now->month)->whereYear('sent_at', $now->year)
                ->selectRaw('COUNT(*) as total, SUM(status = "sent") as sent')
                ->first()
            : null;
        $waMonth = (int) ($waMonthlyCounts->total ?? 0);
        $waSentMonth = (int) ($waMonthlyCounts->sent ?? 0);

        return view('admin.communication.index', compact(
            'recentAnnouncements', 'annStats',
            'smsToday', 'smsMonth', 'smsSentMonth', 'smsFailMonth', 'smsDelivRate',
            'classes', 'templates', 'smsOptions', 'recentCampaigns',
            'waEnabled', 'waToday', 'waMonth', 'waSentMonth'
        ));
    }

    public function smsLog(Request $request)
    {
        $this->authorize('send_sms');

        $logs = SmsLog::latest('sent_at')->paginate(50);

        return view('admin.communication.sms-log', compact('logs'));
    }

    public function exportSmsLog()
    {
        $this->authorize('send_sms');

        $logs = SmsLog::orderByDesc('sent_at')->limit(5000)->get();

        $rows = $logs->map(fn ($l) => [
            $l->phone, Str::limit($l->message, 100), $l->provider ?? '', $l->status,
            $l->sent_at?->format('d/m/Y H:i') ?? '', $l->notes ?? '',
        ]);

        return CsvExportService::download($rows,
            ['Phone', 'Message', 'Provider', 'Status', 'Sent At', 'Notes'],
            'sms-log-'.date('Y-m-d').'.csv');
    }

    // ── SMS Templates ──────────────────────────────────────────────

    public function templates()
    {
        $this->authorize('send_sms');

        $templates = SmsTemplate::orderBy('category')->orderBy('name')->get();
        $categories = SmsTemplate::CATEGORIES;
        $placeholders = SmsTemplate::PLACEHOLDERS;

        return view('admin.communication.templates', compact('templates', 'categories', 'placeholders'));
    }

    public function storeTemplate(Request $request)
    {
        $this->authorize('send_sms');

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'category' => 'required|in:'.implode(',', array_keys(SmsTemplate::CATEGORIES)),
            'body' => 'required|string|max:500',
        ]);

        $data['school_id'] = auth()->user()->school_id;
        $data['created_by'] = auth()->id();

        preg_match_all('/\{(\w+)\}/', $data['body'], $matches);
        $data['placeholders'] = $matches[1] ?? [];

        SmsTemplate::create($data);

        return back()->with('success', 'Template created.');
    }

    public function updateTemplate(Request $request, SmsTemplate $template)
    {
        $this->authorize('send_sms');

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'category' => 'required|in:'.implode(',', array_keys(SmsTemplate::CATEGORIES)),
            'body' => 'required|string|max:500',
            'is_active' => 'nullable|boolean',
        ]);

        preg_match_all('/\{(\w+)\}/', $data['body'], $matches);
        $data['placeholders'] = $matches[1] ?? [];
        $data['is_active'] = $request->boolean('is_active', true);

        $template->update($data);

        return back()->with('success', 'Template updated.');
    }

    public function destroyTemplate(SmsTemplate $template)
    {
        $this->authorize('send_sms');
        $template->delete();

        return back()->with('success', 'Template deleted.');
    }

    // ── Email Templates ────────────────────────────────────────────

    public function emailTemplates()
    {
        $this->authorize('send_announcements');
        $templates = EmailTemplate::orderBy('category')->orderBy('name')->get();

        return view('admin.communication.email-templates', [
            'templates' => $templates,
            'categories' => EmailTemplate::CATEGORIES,
            'placeholders' => EmailTemplate::PLACEHOLDERS,
        ]);
    }

    public function storeEmailTemplate(Request $request)
    {
        $this->authorize('send_announcements');
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'category' => 'required|in:'.implode(',', array_keys(EmailTemplate::CATEGORIES)),
            'subject' => 'required|string|max:255',
            'body' => 'required|string|max:10000',
        ]);
        $data['school_id'] = auth()->user()->school_id;
        $data['created_by'] = auth()->id();
        preg_match_all('/\{(\w+)\}/', $data['body'].' '.$data['subject'], $matches);
        $data['placeholders'] = array_unique($matches[1] ?? []);
        EmailTemplate::create($data);

        return back()->with('success', 'Email template created.');
    }

    public function updateEmailTemplate(Request $request, EmailTemplate $template)
    {
        $this->authorize('send_announcements');
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'category' => 'required|in:'.implode(',', array_keys(EmailTemplate::CATEGORIES)),
            'subject' => 'required|string|max:255',
            'body' => 'required|string|max:10000',
            'is_active' => 'nullable|boolean',
        ]);
        preg_match_all('/\{(\w+)\}/', $data['body'].' '.$data['subject'], $matches);
        $data['placeholders'] = array_unique($matches[1] ?? []);
        $data['is_active'] = $request->boolean('is_active', true);
        $template->update($data);

        return back()->with('success', 'Email template updated.');
    }

    public function destroyEmailTemplate(EmailTemplate $template)
    {
        $this->authorize('send_announcements');
        $template->delete();

        return back()->with('success', 'Email template deleted.');
    }

    public function sendBulkEmail(Request $request)
    {
        $this->authorize('send_announcements');
        $data = $request->validate([
            'template_id' => 'nullable|exists:email_templates,id',
            'audience' => 'required|in:all_parents,all_staff,class_parents,custom',
            'class_id' => 'nullable|exists:classes,id',
            'custom_emails' => 'nullable|string',
            'subject' => 'required|string|max:255',
            'body' => 'required|string|max:10000',
        ]);

        $emails = collect();
        $school = current_school();

        switch ($data['audience']) {
            case 'all_parents':
                $emails = Guardian::whereHas('student', fn ($q) => $q->where('is_active', true))
                    ->whereNotNull('email')->where('email', '!=', '')->pluck('email');
                break;
            case 'all_staff':
                $emails = Staff::where('status', 'active')->whereNotNull('email')->where('email', '!=', '')->pluck('email');
                break;
            case 'class_parents':
                if ($data['class_id']) {
                    $studentIds = Student::where('class_id', $data['class_id'])->where('is_active', true)->pluck('id');
                    $emails = Guardian::whereIn('student_id', $studentIds)->whereNotNull('email')->where('email', '!=', '')->pluck('email');
                }
                break;
            case 'custom':
                $emails = collect(preg_split('/[\n,;]+/', $data['custom_emails'] ?? ''))->map(fn ($e) => trim($e))->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL));
                break;
        }

        $emails = $emails->unique();
        $sent = 0;
        foreach ($emails as $email) {
            try {
                Mail::raw($data['body'], function ($msg) use ($email, $data, $school) {
                    $msg->to($email)->subject($data['subject']);
                    if ($school?->email) {
                        $msg->replyTo($school->email);
                    }
                });
                $sent++;
            } catch (\Throwable $e) {
                Log::warning("Bulk email failed to {$email}: ".$e->getMessage());
            }
        }

        if ($data['template_id'] ?? null) {
            EmailTemplate::where('id', $data['template_id'])->increment('usage_count');
        }

        return back()->with('success', "{$sent} email(s) sent out of {$emails->count()}.");
    }

    // ── WhatsApp ───────────────────────────────────────────────────────────

    public function sendBulkWhatsapp(Request $request)
    {
        $this->authorize('send_sms');

        $data = $request->validate([
            'audience' => 'required|in:all_parents,all_staff,class,custom',
            'class_id' => 'nullable|exists:classes,id',
            'phones' => 'nullable|string',
            'mode' => 'required|in:template,text',
            'template_name' => 'required_if:mode,template|nullable|string|max:100',
            'message' => 'required_if:mode,text|nullable|string|max:1024',
        ]);

        $school = current_school();
        $wa = new WhatsAppService;

        if (! $wa->isEnabled($school)) {
            return back()->withErrors(['audience' => 'WhatsApp is not configured for this school. Add credentials in Settings → Integrations.']);
        }

        $numbers = match ($data['audience']) {
            'all_parents' => Guardian::whereHas('student', fn ($q) => $q->where('is_active', true))
                ->whereNotNull('phone_number')->pluck('phone_number'),
            'all_staff' => Staff::where('status', 'active')->whereNotNull('phone_number')->pluck('phone_number'),
            'class' => Student::where('class_id', $data['class_id'] ?? 0)->where('is_active', true)
                ->with('guardians')->get()
                ->flatMap(fn ($s) => $s->guardians->pluck('phone_number')),
            'custom' => collect(array_map('trim', explode(',', $data['phones'] ?? ''))),
        };

        $sent = 0;
        foreach ($numbers->filter()->unique() as $phone) {
            try {
                $ok = $data['mode'] === 'template'
                    ? $wa->sendTemplate($phone, $data['template_name'], [], 'en', $school, 'bulk')
                    : $wa->sendText($phone, $data['message'], $school, 'bulk');
                if ($ok) {
                    $sent++;
                }
            } catch (\Throwable $e) {
                Log::warning("Bulk WhatsApp failed [{$phone}]: ".$e->getMessage());
            }
        }

        return back()->with('success', "WhatsApp sent to {$sent} recipient(s).");
    }

    public function whatsappLog(Request $request)
    {
        $this->authorize('send_sms');

        $logs = WhatsAppLog::latest('sent_at')
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->context, fn ($q) => $q->where('context', $request->context))
            ->paginate(50)
            ->withQueryString();

        return view('admin.communication.whatsapp-log', compact('logs'));
    }
}

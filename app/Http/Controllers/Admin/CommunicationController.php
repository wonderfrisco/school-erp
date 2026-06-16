<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Announcement, Guardian, SchoolClass, SmsLog, Staff, Student};
use App\Services\SmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Log, Mail};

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
            'total'     => Announcement::count(),
            'active'    => Announcement::where('published_at', '<=', $now)
                            ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', $now))->count(),
            'urgent'    => Announcement::where('is_urgent', true)->count(),
            'scheduled' => Announcement::where(fn($q) => $q->where('published_at', '>', $now)->orWhereNull('published_at'))->count(),
        ];

        // SMS stats
        $smsToday     = SmsLog::whereDate('sent_at', today())->count();
        $smsMonth     = SmsLog::whereMonth('sent_at', $now->month)->whereYear('sent_at', $now->year)->count();
        $smsSentMonth = SmsLog::whereMonth('sent_at', $now->month)->whereYear('sent_at', $now->year)->where('status', 'sent')->count();
        $smsFailMonth = SmsLog::whereMonth('sent_at', $now->month)->whereYear('sent_at', $now->year)->where('status', 'failed')->count();
        $smsDelivRate = $smsMonth > 0 ? round($smsSentMonth / $smsMonth * 100) : null;

        // Classes for bulk SMS targeting
        $classes = SchoolClass::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('admin.communication.index', compact(
            'recentAnnouncements', 'annStats',
            'smsToday', 'smsMonth', 'smsSentMonth', 'smsFailMonth', 'smsDelivRate',
            'classes'
        ));
    }

    public function sendBulkSms(Request $request)
    {
        $this->authorize('send_sms');

        $data = $request->validate([
            'audience' => 'required|in:all_students,all_parents,all_staff,class,custom',
            'class_id' => 'nullable|exists:classes,id',
            'phones'   => 'nullable|string',
            'message'  => 'required|string|max:320',
        ]);

        $school = current_school();
        $sms    = new SmsService();
        $sent   = 0;

        $numbers = match ($data['audience']) {
            'all_students' => Student::where('is_active', true)->whereNotNull('contact')->pluck('contact'),
            'all_parents'  => Guardian::whereHas('student', fn($q) => $q->where('is_active', true))
                                      ->whereNotNull('phone_number')->pluck('phone_number'),
            'all_staff'    => Staff::where('status', 'active')->whereNotNull('phone')->pluck('phone'),
            'class'        => Student::query()
                                     ->forClassYear((int) $data['class_id'], \App\Models\AcademicYear::current()?->id, \App\Models\AcademicYear::current()?->id)
                                     ->whereNotNull('contact')->pluck('contact'),
            'custom'       => collect(array_map('trim', explode(',', $data['phones'] ?? ''))),
        };

        foreach ($numbers->filter()->unique() as $number) {
            try {
                $sms->send($number, $data['message'], $school);
                $sent++;
            } catch (\Throwable $e) {
                Log::warning("Bulk SMS failed [{$number}]: " . $e->getMessage());
            }
        }

        return back()->with('success', "Bulk SMS sent to {$sent} recipient(s).");
    }

    public function smsLog(Request $request)
    {
        $this->authorize('send_sms');

        $logs = SmsLog::latest('sent_at')->paginate(50);

        return view('admin.communication.sms-log', compact('logs'));
    }
}

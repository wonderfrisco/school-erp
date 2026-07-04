<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Letter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LetterAnalyticsController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('view_letters');

        $months = (int) ($request->months ?? 6);

        // Monthly volume
        $monthly = Letter::selectRaw('
                DATE_FORMAT(received_date, "%Y-%m") as month,
                letter_type,
                COUNT(*) as count
            ')
            ->where('received_date', '>=', now()->subMonths($months)->startOfMonth())
            ->groupBy('month', 'letter_type')
            ->orderBy('month')
            ->get();

        // By category
        $byCategory = Letter::selectRaw('letter_category, COUNT(*) as count')
            ->groupBy('letter_category')
            ->orderByDesc('count')
            ->get();

        // By sender type
        $bySenderType = Letter::selectRaw('sender_type, COUNT(*) as count')
            ->groupBy('sender_type')
            ->orderByDesc('count')
            ->get();

        // By priority
        $byPriority = Letter::selectRaw('priority, COUNT(*) as count')
            ->groupBy('priority')
            ->get();

        // Response time (avg days from received_date to responded_at) per priority
        $responseTime = Letter::selectRaw('
                priority,
                AVG(DATEDIFF(responded_at, received_date)) as avg_days,
                MIN(DATEDIFF(responded_at, received_date)) as min_days,
                MAX(DATEDIFF(responded_at, received_date)) as max_days,
                COUNT(*) as count
            ')
            ->whereNotNull('responded_at')
            ->groupBy('priority')
            ->get();

        // SLA compliance
        $slaCompliance = Letter::selectRaw('
                priority,
                COUNT(*) as total,
                SUM(sla_breached = 0) as on_time,
                SUM(sla_breached = 1) as breached
            ')
            ->whereNotNull('sla_deadline')
            ->groupBy('priority')
            ->get();

        // Staff leaderboard (letters responded per user)
        $leaderboard = Letter::selectRaw('responded_by, COUNT(*) as closed')
            ->whereNotNull('responded_by')
            ->whereNotIn('status', ['received', 'under_review'])
            ->groupBy('responded_by')
            ->orderByDesc('closed')
            ->with('respondedBy:id,name')
            ->limit(10)
            ->get();

        // Open / overdue summary
        $summary = Letter::selectRaw('
                COUNT(*) as total,
                SUM(status IN ("received","under_review")) as open,
                SUM(sla_breached = 1 AND status NOT IN ("responded","approved","rejected","archived")) as overdue,
                SUM(status = "responded" OR status = "approved") as resolved,
                SUM(priority = "urgent" AND status IN ("received","under_review")) as urgent_open
            ')->first();

        return view('admin.letters.analytics', compact(
            'monthly', 'byCategory', 'bySenderType', 'byPriority',
            'responseTime', 'slaCompliance', 'leaderboard', 'summary', 'months'
        ));
    }
}

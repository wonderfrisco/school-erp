<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Student, Staff, User, SchoolClass, FinancePayment, Book, BookBorrowing,
    InventoryItem, ExeatRequest, DisciplineRecord, LmsCourse, Event};
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function search(Request $request)
    {
        $this->authorize('use_global_search');

        $q = trim($request->input('q', ''));
        if (strlen($q) < 2) {
            return response()->json(['results' => [], 'sections' => []]);
        }

        $user = auth()->user();
        $staff = Staff::where('user_id', $user->id)->first();
        $isAdmin = $user->canAny(['manage_settings', 'manage_users']);
        $likeQ = "%{$q}%";
        $sections = [];

        // ── Students ──
        if ($user->can('view_students')) {
            $query = Student::where('is_active', true)
                ->where(function ($sq) use ($likeQ) {
                    $sq->where('full_name', 'like', $likeQ)
                       ->orWhere('index_number', 'like', $likeQ)
                       ->orWhere('student_id_number', 'like', $likeQ)
                       ->orWhere('contact', 'like', $likeQ)
                       ->orWhere('enrollment_code', 'like', $likeQ);
                })
                ->with(['class:id,name', 'house:id,name', 'program:id,name']);

            if (!$isAdmin && $staff?->class_id) {
                $query->where('class_id', $staff->class_id);
            }
            if (!$isAdmin && $staff?->house_id && !$staff->class_id) {
                $query->where('house_id', $staff->house_id);
            }

            $students = $query->orderByRaw("CASE WHEN full_name LIKE ? THEN 0 ELSE 1 END", [$q . '%'])
                ->limit(6)->get();

            if ($students->isNotEmpty()) {
                $items = $students->map(fn($s) => [
                    'label' => $s->full_name,
                    'sub' => collect([$s->class?->name, $s->index_number, $s->house?->name])->filter()->implode(' · '),
                    'url' => route('admin.admission.show', $s),
                    'type' => 'student',
                    'icon' => 'student',
                    'meta' => $s->admission_status,
                ]);
                $sections[] = ['title' => 'Students', 'icon' => 'student', 'items' => $items];
            }
        }

        // ── Staff ──
        if ($user->can('view_staff')) {
            $staffResults = Staff::where('status', 'active')
                ->where(function ($sq) use ($likeQ) {
                    $sq->where('full_name', 'like', $likeQ)
                       ->orWhere('staff_number', 'like', $likeQ)
                       ->orWhere('phone_number', 'like', $likeQ)
                       ->orWhere('email', 'like', $likeQ);
                })
                ->with('department:id,name')
                ->orderByRaw("CASE WHEN full_name LIKE ? THEN 0 ELSE 1 END", [$q . '%'])
                ->limit(5)->get();

            if ($staffResults->isNotEmpty()) {
                $items = $staffResults->map(fn($s) => [
                    'label' => $s->full_name,
                    'sub' => collect([$s->staff_number, $s->department?->name, $s->specialization])->filter()->implode(' · '),
                    'url' => route('admin.staff.show', $s),
                    'type' => 'staff',
                    'icon' => 'staff',
                ]);
                $sections[] = ['title' => 'Staff', 'icon' => 'staff', 'items' => $items];
            }
        }

        // ── Users ──
        if ($user->can('view_users')) {
            $users = User::where('is_active', true)
                ->where(function ($sq) use ($likeQ) {
                    $sq->where('name', 'like', $likeQ)
                       ->orWhere('email', 'like', $likeQ)
                       ->orWhere('username', 'like', $likeQ);
                })
                ->with('roles:name')
                ->limit(4)->get();

            if ($users->isNotEmpty()) {
                $items = $users->map(fn($u) => [
                    'label' => $u->name,
                    'sub' => collect([$u->email, $u->roles->pluck('name')->implode(', ')])->filter()->implode(' · '),
                    'url' => route('admin.users.show', $u),
                    'type' => 'user',
                    'icon' => 'user',
                ]);
                $sections[] = ['title' => 'Users', 'icon' => 'user', 'items' => $items];
            }
        }

        // ── Finance / Receipts ──
        if ($user->canAny(['view_finance', 'manage_finance'])) {
            $payments = FinancePayment::whereNull('voided_at')
                ->where(function ($sq) use ($likeQ) {
                    $sq->where('receipt_number', 'like', $likeQ)
                       ->orWhere('payer_name', 'like', $likeQ);
                })
                ->with('category:id,name')
                ->orderByDesc('payment_date')
                ->limit(4)->get();

            if ($payments->isNotEmpty()) {
                $items = $payments->map(fn($p) => [
                    'label' => $p->receipt_number,
                    'sub' => $p->payer_name . ' · ' . number_format($p->amount, 2) . ' · ' . $p->payment_date?->format('d M Y'),
                    'url' => route('admin.finance.index'),
                    'type' => 'payment',
                    'icon' => 'payment',
                ]);
                $sections[] = ['title' => 'Payments', 'icon' => 'payment', 'items' => $items];
            }
        }

        // ── Library ──
        if ($user->canAny(['view_library', 'manage_library', 'issue_books'])) {
            $books = Book::where(function ($sq) use ($likeQ) {
                    $sq->where('title', 'like', $likeQ)
                       ->orWhere('author', 'like', $likeQ)
                       ->orWhere('isbn', 'like', $likeQ);
                })
                ->limit(4)->get();

            if ($books->isNotEmpty()) {
                $items = $books->map(fn($b) => [
                    'label' => $b->title,
                    'sub' => collect([$b->author, $b->category, $b->available_copies . ' available'])->filter()->implode(' · '),
                    'url' => route('admin.library.index'),
                    'type' => 'book',
                    'icon' => 'book',
                ]);
                $sections[] = ['title' => 'Library', 'icon' => 'book', 'items' => $items];
            }
        }

        // ── Inventory ──
        if ($user->canAny(['view_inventory', 'manage_inventory'])) {
            $items_inv = InventoryItem::where('name', 'like', $likeQ)
                ->limit(4)->get();

            if ($items_inv->isNotEmpty()) {
                $items = $items_inv->map(fn($i) => [
                    'label' => $i->name,
                    'sub' => $i->category?->name ?? 'Uncategorized',
                    'url' => route('admin.inventory.index'),
                    'type' => 'inventory',
                    'icon' => 'inventory',
                ]);
                $sections[] = ['title' => 'Inventory', 'icon' => 'inventory', 'items' => $items];
            }
        }

        // ── Exeat ──
        if ($user->canAny(['view_exeat', 'manage_exeat', 'approve_exeat'])) {
            $exeats = ExeatRequest::whereHas('student', fn($sq) => $sq->where('full_name', 'like', $likeQ))
                ->orWhere('destination', 'like', $likeQ)
                ->orWhere('qr_code', 'like', $likeQ)
                ->with('student:id,full_name')
                ->whereIn('status', ['pending', 'approved', 'out', 'overdue'])
                ->orderByDesc('created_at')
                ->limit(4)->get();

            if ($exeats->isNotEmpty()) {
                $items = $exeats->map(fn($e) => [
                    'label' => $e->student?->full_name ?? 'Unknown',
                    'sub' => ucfirst($e->status) . ' · ' . $e->destination . ' · ' . $e->depart_date?->format('d M'),
                    'url' => route('admin.exeat.show', $e),
                    'type' => 'exeat',
                    'icon' => 'exeat',
                    'meta' => $e->status,
                ]);
                $sections[] = ['title' => 'Exeat', 'icon' => 'exeat', 'items' => $items];
            }
        }

        // ── Discipline ──
        if ($user->canAny(['view_discipline', 'manage_discipline'])) {
            $discipline = DisciplineRecord::whereHas('student', fn($sq) => $sq->where('full_name', 'like', $likeQ))
                ->with(['student:id,full_name', 'offense:id,name'])
                ->orderByDesc('incident_date')
                ->limit(4)->get();

            if ($discipline->isNotEmpty()) {
                $items = $discipline->map(fn($d) => [
                    'label' => $d->student?->full_name ?? 'Unknown',
                    'sub' => ($d->offense?->name ?? 'Offense') . ' · ' . ucfirst($d->severity) . ' · ' . $d->incident_date?->format('d M Y'),
                    'url' => route('admin.discipline.index'),
                    'type' => 'discipline',
                    'icon' => 'discipline',
                    'meta' => $d->severity,
                ]);
                $sections[] = ['title' => 'Discipline', 'icon' => 'discipline', 'items' => $items];
            }
        }

        // ── LMS Courses ──
        if ($user->canAny(['view_lms', 'manage_lms', 'create_courses'])) {
            $courses = LmsCourse::where('title', 'like', $likeQ)
                ->with(['teacher:id,name', 'subject:id,name'])
                ->limit(4)->get();

            if ($courses->isNotEmpty()) {
                $items = $courses->map(fn($c) => [
                    'label' => $c->title,
                    'sub' => collect([$c->subject?->name, $c->teacher?->name])->filter()->implode(' · '),
                    'url' => route('admin.lms.course', $c),
                    'type' => 'course',
                    'icon' => 'course',
                ]);
                $sections[] = ['title' => 'LMS Courses', 'icon' => 'course', 'items' => $items];
            }
        }

        // ── Events ──
        if ($user->can('view_events')) {
            $events = Event::where('title', 'like', $likeQ)
                ->where('event_date', '>=', now()->subMonth())
                ->orderBy('event_date')
                ->limit(3)->get();

            if ($events->isNotEmpty()) {
                $items = $events->map(fn($e) => [
                    'label' => $e->title,
                    'sub' => $e->event_date?->format('d M Y') . ($e->venue ? ' · ' . $e->venue : ''),
                    'url' => route('admin.events.index'),
                    'type' => 'event',
                    'icon' => 'event',
                ]);
                $sections[] = ['title' => 'Events', 'icon' => 'event', 'items' => $items];
            }
        }

        // ── Classes ──
        if ($user->canAny(['manage_classes', 'view_timetable', 'manage_timetable'])) {
            $classes = SchoolClass::where('is_active', true)
                ->where('name', 'like', $likeQ)
                ->withCount(['students' => fn($sq) => $sq->where('is_active', true)])
                ->limit(3)->get();

            if ($classes->isNotEmpty()) {
                $items = $classes->map(fn($c) => [
                    'label' => $c->name,
                    'sub' => $c->bandLabel() . ' · ' . $c->students_count . ' students',
                    'url' => route('admin.academic.classes.show', $c),
                    'type' => 'class',
                    'icon' => 'class',
                ]);
                $sections[] = ['title' => 'Classes', 'icon' => 'class', 'items' => $items];
            }
        }

        // Flatten for backward compat
        $flat = collect($sections)->flatMap(fn($s) => $s['items'])->take(15)->values()->toArray();

        return response()->json([
            'results' => $flat,
            'sections' => $sections,
            'query' => $q,
            'total' => count($flat),
        ]);
    }
}

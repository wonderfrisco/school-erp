<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Book,BookBorrowing,Student,Staff};
use App\Services\AuditService;
use Illuminate\Http\Request;
use Carbon\Carbon;

class LibraryController extends Controller {
    public function __construct(private AuditService $audit) {}

    public function index() { 
        $this->authorize('view_library');
        $stats = [
            'total_books' => Book::sum('quantity'),
            'borrowed' => BookBorrowing::whereNull('returned_date')->count(),
            'overdue' => BookBorrowing::whereNull('returned_date')->where('due_date','<',today())->count(),
        ];
        $recentBorrowings = BookBorrowing::with(['book','student'])->orderByDesc('borrowed_date')->take(10)->get();
        return view('admin.library.index', compact('stats','recentBorrowings'));
    }

    public function books(Request $request) {
        $this->authorize('view_library');
        $books = Book::when($request->search, fn($q) => $q->where('title','like',"%{$request->search}%")->orWhere('author','like',"%{$request->search}%")->orWhere('isbn','like',"%{$request->search}%"))
            ->paginate(config('school-erp.pagination', 20))->withQueryString();
        return view('admin.library.books', compact('books'));
    }

    public function storeBook(Request $request) {
        $this->authorize('manage_library');
        $data = $request->validate([
            'isbn'=>'nullable|string|max:20',
            'title'=>'required|string|max:255',
            'author'=>'required|string|max:255',
            'category'=>'nullable|string|max:100',
            'quantity'=>'required|integer|min:1',
            'shelf_location'=>'nullable|string|max:50',
            'publisher'=>'nullable|string|max:255',
            'year_published'=>'nullable|integer|min:1800|max:'.date('Y'),
        ]);
        Book::create(array_merge($data, ['school_id' => auth()->user()->school_id]));
        return back()->with('success','Book added to catalog.');
    }

    public function borrow(Request $request) {
        $this->authorize('manage_library');
        $data = $request->validate([
            'book_id'       => 'required|exists:books,id',
            'borrower_type' => 'required|in:student,staff',
            'borrower_id'   => 'required|integer',
            'due_date'      => 'required|date|after:today',
        ]);

        $school = current_school();
        $maxDays = $school->library_max_borrow_days;
        $maxDue  = now()->addDays($maxDays)->toDateString();

        if ($data['due_date'] > $maxDue) {
            return back()->withErrors(['due_date' => "Maximum borrow period is {$maxDays} days."]);
        }

        BookBorrowing::create([
            'school_id'     => $school->id,
            'book_id'       => $data['book_id'],
            'borrower_type' => $data['borrower_type'],
            $data['borrower_type'].'_id' => $data['borrower_id'],
            'borrowed_date' => today(),
            'due_date'      => $data['due_date'],
            'issued_by'     => auth()->id(),
        ]);

        return back()->with('success','Book borrowing recorded.');
    }

    public function returnBook(Request $request, BookBorrowing $borrowing) {
        $this->authorize('manage_library');
        $school = current_school();
        $daysOverdue = max(0, now()->diffInDays($borrowing->due_date, false) * -1);
        $fine = $daysOverdue * $school->library_fine_rate;

        $borrowing->update([
            'returned_date' => today(),
            'fine_amount'   => $fine,
            'returned_to'   => auth()->id(),
        ]);

        return back()->with('success', $fine > 0 ? 'Book returned. Fine: '.school_currency()." {$fine}" : 'Book returned successfully.');
    }

    public function overdueList() {
        $this->authorize('view_library');
        $overdue = BookBorrowing::with(['book','student','staff'])
            ->whereNull('returned_date')
            ->where('due_date','<',today())
            ->orderBy('due_date')
            ->get()
            ->map(function($b) use (&$school) {
                $school = $school ?? current_school();
                $days = now()->diffInDays($b->due_date);
                $b->days_overdue = $days;
                $b->current_fine = $days * ($school->library_fine_rate ?? 1);
                return $b;
            });
        return view('admin.library.overdue', compact('overdue'));
    }
}


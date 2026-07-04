<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\{Book, BookBorrowing, Student};
use Illuminate\Http\Request;
use Illuminate\View\View;

class LibraryController extends Controller
{
    private function getStudent(): Student
    {
        return Student::where('user_id', auth('student_portal')->id())->firstOrFail();
    }

    public function index(): View
    {
        $student = $this->getStudent();

        $currentBooks = BookBorrowing::where('student_id', $student->id)
            ->whereNull('returned_date')
            ->with('book')
            ->orderBy('due_date')
            ->get();

        $unpaidFines = BookBorrowing::where('student_id', $student->id)
            ->where('fine_amount', '>', 0)->where('fine_paid', false)->where('fine_waived', false)
            ->sum('fine_amount');

        $totalBorrowed = BookBorrowing::where('student_id', $student->id)->count();

        return view('student.library.index', compact('student', 'currentBooks', 'unpaidFines', 'totalBorrowed'));
    }

    public function history(): View
    {
        $student = $this->getStudent();

        $borrows = BookBorrowing::where('student_id', $student->id)
            ->with('book')
            ->orderByDesc('borrowed_date')
            ->paginate(20);

        return view('student.library.history', compact('student', 'borrows'));
    }

    public function catalogue(Request $request): View
    {
        $student = $this->getStudent();

        $books = Book::where('school_id', $student->school_id)
            ->when($request->search, fn($q) => $q->where('title', 'like', "%{$request->search}%")->orWhere('author', 'like', "%{$request->search}%")->orWhere('category', 'like', "%{$request->search}%"))
            ->when($request->category, fn($q) => $q->where('category', $request->category))
            ->withCount('activeBorrowings')
            ->orderBy('title')
            ->paginate(20)->withQueryString();

        $categories = Book::where('school_id', $student->school_id)
            ->whereNotNull('category')->select('category')->distinct()->orderBy('category')->pluck('category');

        return view('student.library.catalogue', compact('student', 'books', 'categories'));
    }
}

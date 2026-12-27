<?php
namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\{Student, AdmissionPayment};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::guard('student_portal')->check()) {
            return $this->redirectByStatus();
        }
        $announcement = null;
        try {
            $school = \App\Models\School::first();
            $announcement = $school?->getSetting('portal_announcement', '') ?: null;
        } catch (\Throwable) {}
        return view('student.auth.login', compact('announcement'));
    }

    public function login(Request $request)
    {
        $request->validate([
            'index_number'  => 'required|string',
            'date_of_birth' => 'required|date_format:Y-m-d',
        ], [
            'index_number.required'     => 'Please enter your index number.',
            'date_of_birth.required'    => 'Please enter your date of birth.',
            'date_of_birth.date_format' => 'Date must be in YYYY-MM-DD format.',
        ]);

        $indexNumber = strtoupper(trim($request->index_number));
        $dob         = $request->date_of_birth;

        // Find student by index number AND date of birth
        $student = Student::where('index_number', $indexNumber)
            ->whereDate('date_of_birth', $dob)
            ->with('user')
            ->first();

        if (!$student) {
            return back()
                ->withInput(['index_number' => $request->index_number])
                ->withErrors(['index_number' => 'No student found with that index number and date of birth. Please check and try again.']);
        }

        // Check if student has a user account; if not, create one automatically
        $user = $student->user;
        if (!$user) {
            $user = \App\Models\User::create([
                'name'      => $student->full_name,
                'email'     => strtolower(str_replace(['/', ' '], ['_', '_'], $indexNumber)) . '@student.portal',
                'password'  => bcrypt($dob), // DOB is their "password"
                'school_id' => $student->school_id,
                'is_active' => true,
                'role'      => 'student',
            ]);
            $student->update(['user_id' => $user->id]);
            $student->refresh();
            $user = $student->user;
        }

        // Graduates' accounts have become alumni accounts.
        if ($user->role === 'alumni') {
            $slug = $student->school?->slug;

            return back()
                ->withInput(['index_number' => $request->index_number])
                ->withErrors(['index_number' => 'You have graduated. Please log in to the Alumni Portal'.($slug ? ' at '.route('alumni.login', $slug) : '').'.']);
        }

        if (!$user->is_active) {
            return back()
                ->withInput(['index_number' => $request->index_number])
                ->withErrors(['index_number' => 'Your account has been deactivated. Contact the admissions office.']);
        }

        // Log them in
        Auth::guard('student_portal')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        // Redirect based on admission status
        return $this->redirectStudentByStatus($student);
    }

    /**
     * Redirect already-logged-in student to the right page.
     */
    public function redirectByStatus()
    {
        $user    = Auth::guard('student_portal')->user();
        $student = Student::where('user_id', $user->id)->first();
        if (!$student) return redirect()->route('student.dashboard');
        return $this->redirectStudentByStatus($student);
    }

    private function redirectStudentByStatus(Student $student)
    {
        // Check payment
        $paid = AdmissionPayment::where('student_id', $student->id)
            ->where('status', 'success')
            ->exists();

        if (!$paid) {
            // Not paid → payment page
            return redirect()->route('student.payment');
        }

        // Paid — check form submission status
        if (in_array($student->admission_status, ['imported', 'form_pending'])) {
            // Paid but form not yet submitted
            return redirect()->route('student.admission-form');
        }

        // Paid + form submitted → full portal
        return redirect()->route('student.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::guard('student_portal')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('student.login');
    }
}

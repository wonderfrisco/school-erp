<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\WelcomeUser;
use App\Models\{Staff, User};
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Hash, Log, Mail};
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class UserManagementController extends Controller
{
    // Role descriptions shown on the create/edit form
    private const ROLE_DESCRIPTIONS = [
        'super_admin'           => 'Full system access across all schools.',
        'school_admin'          => 'Full access to all school features and settings.',
        'headmaster'            => 'Approve grades, unlock records, publish report cards.',
        'assistant_headmaster'  => 'View-only access across most school modules.',
        'hod'                   => 'Enter grades, view staff, department results and analytics.',
        'class_teacher'         => 'Enter grades, mark attendance, manage class discipline.',
        'subject_teacher'       => 'Enter and import subject grades only.',
        'librarian'             => 'Manage library, books and borrowings.',
        'storekeeper'           => 'Manage inventory and stock levels.',
        'parent_guardian'       => "View child's grades, attendance and documents.",
        'student'               => 'View own grades, attendance and vote in elections.',
        'alumni'                => 'View school events and alumni content.',
        'house_master'          => 'View house assignments and student info.',
        'house_mistress'        => 'View house assignments and student info.',
        'senior_house_master'   => 'Manage, reassign and oversee all houses.',
        'senior_house_mistress' => 'Manage, reassign and oversee all houses.',
    ];

    public function __construct(private AuditService $audit) {}

    // ── INDEX ──────────────────────────────────────────────────────────────
    public function index(Request $request)
    {
        $this->authorize('view_users');

        $isSuperAdmin = auth()->user()->hasRole('super_admin');

        $users = User::with('roles')
            ->when(!$isSuperAdmin, fn($q) => $q->where('school_id', auth()->user()->school_id))
            ->when($request->search, fn($q) => $q
                ->where('name', 'like', "%{$request->search}%")
                ->orWhere('email', 'like', "%{$request->search}%")
                ->orWhere('username', 'like', "%{$request->search}%"))
            ->when($request->role,   fn($q) => $q->whereHas('roles', fn($r) => $r->where('name', $request->role)))
            ->when($request->status === 'active',   fn($q) => $q->where('is_active', true))
            ->when($request->status === 'inactive', fn($q) => $q->where('is_active', false))
            ->when($request->status === 'locked',   fn($q) => $q->whereNotNull('locked_until')->where('locked_until', '>', now()))
            ->orderBy('name')->paginate(25)->withQueryString();

        $roles = Role::orderBy('name')->get();

        $statsRow = User::when(!$isSuperAdmin, fn($q) => $q->where('school_id', auth()->user()->school_id))
            ->selectRaw('COUNT(*) as total, SUM(is_active=1) as active_count, SUM(is_active=0) as inactive_count, SUM(locked_until IS NOT NULL AND locked_until > NOW()) as locked_count')
            ->first();

        $stats = [
            'total'    => (int)($statsRow->total          ?? 0),
            'active'   => (int)($statsRow->active_count   ?? 0),
            'inactive' => (int)($statsRow->inactive_count ?? 0),
            'locked'   => (int)($statsRow->locked_count   ?? 0),
        ];

        return view('admin.users.index', compact('users', 'roles', 'stats'));
    }

    // ── AVAILABILITY CHECK (AJAX) ─────────────────────────────────────────
    public function checkAvailability(Request $request)
    {
        $field = $request->input('field');
        $value = trim($request->input('value', ''));
        $excludeId = $request->input('exclude');

        if (!in_array($field, ['email', 'username']) || $value === '') {
            return response()->json(['available' => null]);
        }

        $exists = User::where($field, $value)
            ->when($excludeId, fn($q) => $q->where('id', '!=', $excludeId))
            ->exists();

        return response()->json([
            'available' => !$exists,
            'message'   => $exists
                ? ucfirst($field) . ' is already taken'
                : ucfirst($field) . ' is available',
        ]);
    }

    // ── CREATE ─────────────────────────────────────────────────────────────
    public function create()
    {
        $this->authorize('manage_users');

        $roles = Role::orderBy('name')->get();

        $staff = Staff::where('status', 'active')
            ->whereNull('user_id')
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'email', 'phone_number', 'staff_number']);

        return view('admin.users.create', [
            // ?role= pre-ticks a role (e.g. from a house page's "Create login" link)
            'presetRoles'      => $roles->pluck('name')->intersect([request('role')])->values()->all(),
            'roles'            => $roles,
            'staff'            => $staff,
            'roleDescriptions' => self::ROLE_DESCRIPTIONS,
        ]);
    }

    // ── STORE ──────────────────────────────────────────────────────────────
    public function store(Request $request)
    {
        $this->authorize('manage_users');

        $data = $request->validate([
            'name'               => 'required|string|max:200',
            'email'              => 'required|email|unique:users,email',
            'phone'              => 'nullable|string|max:20',
            'username'           => 'required|string|max:50|unique:users,username',
            'roles'              => 'required|array',
            'staff_id'           => 'nullable|exists:staff,id',
            'send_welcome_email' => 'nullable|boolean',
        ]);

        $user = User::create([
            'name'                  => $data['name'],
            'email'                 => $data['email'],
            'phone'                 => $data['phone'] ?? null,
            'username'              => $data['username'],
            'school_id'             => auth()->user()->hasRole('super_admin')
                                        ? $request->school_id
                                        : auth()->user()->school_id,
            'password'              => Hash::make('password@123'),
            'is_active'             => true,
            'force_password_change' => true,
        ]);

        $user->syncRoles($data['roles']);

        // Link to staff profile
        if (!empty($data['staff_id'])) {
            Staff::where('id', $data['staff_id'])->update(['user_id' => $user->id]);
        }

        // Send welcome email
        if ($request->boolean('send_welcome_email')) {
            try {
                Mail::to($user->email)->send(new WelcomeUser(
                    $user,
                    'password@123',
                    route('admin.dashboard'),
                ));
            } catch (\Throwable $e) {
                Log::warning("Welcome email failed [{$user->email}]: " . $e->getMessage());
            }
        }

        $this->audit->log('user.created', $user);

        \App\Services\NotificationService::sendToSchoolAdmins('user_created', 'New User Created',
            "User '{$user->name}' ({$user->email}) was created by " . auth()->user()->name . '.',
            ['priority' => 'info', 'module' => 'system', 'icon' => 'info']);

        return redirect()->route('admin.users.index')->with('success', "User {$user->name} created successfully.");
    }

    // ── SHOW / EDIT / UPDATE ───────────────────────────────────────────────
    public function show(User $user)
    {
        $this->authorize('view_users');
        $user->load('roles.permissions');
        return view('admin.users.show', compact('user'));
    }

    public function edit(User $user)
    {
        $this->authorize('manage_users');
        $roles = Role::orderBy('name')->get();
        return view('admin.users.edit', compact('user', 'roles'));
    }

    public function update(Request $request, User $user)
    {
        $this->authorize('manage_users');
        $data = $request->validate([
            'name'  => 'required|string',
            'phone' => 'nullable|string|max:20',
            'roles' => 'required|array',
        ]);
        $user->update(['name' => $data['name'], 'phone' => $data['phone'] ?? null]);
        $user->syncRoles($data['roles']);
        $this->audit->log('user.updated', $user);
        return redirect()->route('admin.users.show', $user)->with('success', 'User updated.');
    }

    // ── FORCED PASSWORD CHANGE ─────────────────────────────────────────────
    public function changePassword()
    {
        return view('admin.users.change-password');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'password' => 'required|string|min:' . (school_setting('password_min_length', 8)) . '|confirmed',
        ]);

        auth()->user()->update([
            'password'              => Hash::make($request->password),
            'force_password_change' => false,
        ]);

        return redirect()->route('admin.dashboard')->with('success', 'Password changed successfully. Welcome!');
    }

    // ── MISC ───────────────────────────────────────────────────────────────
    public function toggleActive(User $user)
    {
        $this->authorize('manage_users');
        $user->update(['is_active' => !$user->is_active]);
        $this->audit->log($user->is_active ? 'user.activated' : 'user.deactivated', $user);
        return back()->with('success', 'User ' . ($user->is_active ? 'activated' : 'deactivated') . '.');
    }

    public function resetPassword(Request $request, User $user)
    {
        $this->authorize('manage_users');
        $password = $request->password ?? Str::random(10);
        $user->update(['password' => Hash::make($password), 'failed_login_attempts' => 0, 'locked_at' => null]);
        $this->audit->log('user.password_reset', $user);
        return back()->with('success', "Password reset. New password: {$password}");
    }

    public function assignRoles(Request $request, User $user)
    {
        $this->authorize('assign_roles');
        $user->syncRoles($request->validate(['roles' => 'required|array'])['roles']);
        return back()->with('success', 'Roles updated.');
    }

    public function destroy(User $user)
    {
        $this->authorize('manage_users');
        abort_if($user->id === auth()->id(), 403, 'Cannot delete your own account.');
        $user->delete();
        $this->audit->log('user.deleted', $user);
        return redirect()->route('admin.users.index')->with('success', 'User deleted.');
    }

    public function exportCsv()
    {
        $this->authorize('view_users');

        $users = User::with('roles')
            ->when(!auth()->user()->hasRole('super_admin'), fn($q) => $q->where('school_id', auth()->user()->school_id))
            ->orderBy('name')->get();

        $rows = $users->map(fn($u) => [
            $u->name, $u->email, $u->username, $u->phone ?? '',
            $u->roles->pluck('name')->implode(', '),
            $u->is_active ? 'Active' : 'Inactive',
            $u->created_at?->format('d/m/Y'),
            $u->last_login_at?->format('d/m/Y H:i') ?? '',
        ]);

        return \App\Services\CsvExportService::download($rows,
            ['Name', 'Email', 'Username', 'Phone', 'Roles', 'Status', 'Created', 'Last Login'],
            'users-' . date('Y-m-d') . '.csv');
    }
}

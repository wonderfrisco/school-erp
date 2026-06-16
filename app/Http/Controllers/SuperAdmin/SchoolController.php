<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SchoolController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless(auth()->user()?->hasRole('super_admin'), 403, 'Super admin access only.');
            return $next($request);
        });
    }

    // ── LIST ──────────────────────────────────────────────────────────────
    public function index()
    {
        $schools = School::withCount(['users', 'students', 'staff'])
            ->withoutGlobalScopes()
            ->orderBy('name')
            ->paginate(config('school-erp.pagination', 20));

        $totalSchools  = School::withoutGlobalScopes()->count();
        $activeSchools = School::withoutGlobalScopes()->where('is_active', true)->count();

        return view('super_admin.schools.index', compact('schools', 'totalSchools', 'activeSchools'));
    }

    // ── CREATE ────────────────────────────────────────────────────────────
    public function create()
    {
        $regions = \App\Models\GhanaRegion::orderBy('name')->get();
        return view('super_admin.schools.form', compact('regions'));
    }

    // ── STORE ─────────────────────────────────────────────────────────────
    public function store(Request $request)
    {
        $data = $request->validate([
            'name'              => 'required|string|max:200',
            'slug'              => 'required|string|max:100|unique:schools,slug|regex:/^[a-z0-9\-]+$/',
            'emis_code'         => 'nullable|string|max:20|unique:schools,emis_code',
            'ges_region'        => 'nullable|string|max:100',
            'ges_district'      => 'nullable|string|max:100',
            'ges_circuit'       => 'nullable|string|max:100',
            'address'           => 'nullable|string|max:300',
            'phone'             => 'nullable|string|max:20',
            'email'             => 'nullable|email|max:150',
            'website'           => 'nullable|url|max:150',
            'school_gender'     => 'nullable|in:mixed,male,female',
            'motto'             => 'nullable|string|max:200',
            'headmaster_name'   => 'nullable|string|max:150',
            // Admin account
            'admin_name'        => 'required|string|max:150',
            'admin_email'       => 'required|email|max:150|unique:users,email',
        ]);

        $generatedPassword = null;

        DB::transaction(function () use ($data, &$generatedPassword) {
            // Create school
            $school = School::create([
                'name'           => $data['name'],
                'slug'           => $data['slug'],
                'emis_code'      => $data['emis_code'] ?? null,
                'ges_region'     => $data['ges_region'] ?? null,
                'ges_district'   => $data['ges_district'] ?? null,
                'ges_circuit'    => $data['ges_circuit'] ?? null,
                'address'        => $data['address'] ?? null,
                'phone'          => $data['phone'] ?? null,
                'email'          => $data['email'] ?? null,
                'website'        => $data['website'] ?? null,
                'school_gender'  => $data['school_gender'] ?? 'mixed',
                'motto'          => $data['motto'] ?? null,
                'headmaster_name'=> $data['headmaster_name'] ?? null,
                'is_active'      => true,
            ]);

            // Create the school_admin user
            $generatedPassword = 'password@123';
            $user = User::create([
                'name'                  => $data['admin_name'],
                'email'                 => $data['admin_email'],
                'username'              => Str::slug($data['admin_name']) . '_admin',
                'school_id'             => $school->id,
                'password'              => Hash::make($generatedPassword),
                'is_active'             => true,
                'force_password_change' => true,
            ]);
            $user->assignRole('school_admin');
        });

        $slug = $data['slug'];
        $school = School::withoutGlobalScopes()->where('slug', $slug)->first();

        return redirect()
            ->route('super_admin.schools.index')
            ->with('success', "School \"{$data['name']}\" created. Admin login: {$data['admin_email']} / {$generatedPassword}");
    }

    // ── EDIT ──────────────────────────────────────────────────────────────
    public function edit(School $school)
    {
        $regions = \App\Models\GhanaRegion::orderBy('name')->get();
        return view('super_admin.schools.form', compact('school', 'regions'));
    }

    // ── UPDATE ────────────────────────────────────────────────────────────
    public function update(Request $request, School $school)
    {
        $data = $request->validate([
            'name'            => 'required|string|max:200',
            'slug'            => 'required|string|max:100|regex:/^[a-z0-9\-]+$/|unique:schools,slug,' . $school->id,
            'emis_code'       => 'nullable|string|max:20|unique:schools,emis_code,' . $school->id,
            'ges_region'      => 'nullable|string|max:100',
            'ges_district'    => 'nullable|string|max:100',
            'ges_circuit'     => 'nullable|string|max:100',
            'address'         => 'nullable|string|max:300',
            'phone'           => 'nullable|string|max:20',
            'email'           => 'nullable|email|max:150',
            'website'         => 'nullable|url|max:150',
            'school_gender'   => 'nullable|in:mixed,male,female',
            'motto'           => 'nullable|string|max:200',
            'headmaster_name' => 'nullable|string|max:150',
        ]);

        $school->update($data);

        return redirect()
            ->route('super_admin.schools.index')
            ->with('success', "School \"{$school->name}\" updated.");
    }

    // ── TOGGLE ACTIVE ─────────────────────────────────────────────────────
    public function toggleActive(School $school)
    {
        $school->update(['is_active' => !$school->is_active]);
        $state = $school->is_active ? 'activated' : 'deactivated';
        return back()->with('success', "\"{$school->name}\" {$state}.");
    }

    // ── IMPERSONATE ───────────────────────────────────────────────────────
    public function impersonate(School $school)
    {
        // Find the school_admin for this school
        $admin = User::where('school_id', $school->id)
            ->whereHas('roles', fn($q) => $q->where('name', 'school_admin'))
            ->first();

        abort_unless($admin, 404, 'No school_admin account found for this school.');

        // Store original super_admin ID so we can return later
        session(['impersonating_school_id' => $school->id, 'original_super_admin_id' => auth()->id()]);

        auth()->login($admin);

        return redirect()->route('admin.dashboard')
            ->with('info', "You are now viewing as {$school->name}. Use the banner to return.");
    }

    // ── STOP IMPERSONATE ──────────────────────────────────────────────────
    public function stopImpersonate()
    {
        $originalId = session('original_super_admin_id');
        abort_unless($originalId, 403, 'No impersonation session found.');

        $superAdmin = User::findOrFail($originalId);
        session()->forget(['impersonating_school_id', 'original_super_admin_id']);

        auth()->login($superAdmin);

        return redirect()->route('super_admin.schools.index')
            ->with('success', 'Returned to super admin session.');
    }
}

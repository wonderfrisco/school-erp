<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Spatie\Permission\Models\{Role,Permission};

class RoleManagementController extends Controller {
    public function __construct(private AuditService $audit) {}

    public function index() {
        $this->authorize('manage_roles');
        $roles = Role::withCount('users')->with('permissions')->orderBy('name')->get();
        return view('admin.roles.index', compact('roles'));
    }
    public function create() { $this->authorize('manage_roles'); $permissions = Permission::orderBy('name')->get()->groupBy(fn($p) => explode('_',str_replace(['view_','manage_','enter_'],'',$p->name))[0]); return view('admin.roles.create', compact('permissions')); }
    public function store(Request $request) {
        $this->authorize('manage_roles');
        $data = $request->validate(['name'=>'required|string|max:100|unique:roles,name','permissions'=>'required|array']);
        $role = Role::create(['name'=>$data['name'],'guard_name'=>'web']);
        $role->syncPermissions($data['permissions']);
        $this->audit->log('role.created', null, null, ['role'=>$data['name']]);
        return redirect()->route('admin.roles.index')->with('success','Role created.');
    }
    public function show(Role $role) { $this->authorize('manage_roles'); $role->load(['permissions','users']); $permissions = Permission::orderBy('name')->get(); return view('admin.roles.show', compact('role','permissions')); }
    public function updatePermissions(Request $request, Role $role) {
        $this->authorize('manage_roles');
        $role->syncPermissions($request->validate(['permissions'=>'required|array'])['permissions']);
        $this->audit->log('role.permissions_updated', null, null, ['role'=>$role->name]);
        return back()->with('success','Permissions updated.');
    }
    public function destroy(Role $role) {
        $this->authorize('manage_roles');
        abort_if(in_array($role->name,['super_admin','school_admin','student']), 403, 'System role cannot be deleted.');
        $role->delete();
        return redirect()->route('admin.roles.index')->with('success','Role deleted.');
    }
}

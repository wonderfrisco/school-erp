<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\TransportRoute;
use Illuminate\Http\Request;

class TransportRouteController extends Controller {
    public function create() { $this->authorize('manage_transport'); return view('admin.transport.route-form', ['route' => null]); }
    public function store(Request $request) {
        $this->authorize('manage_transport');
        $data = $request->validate(['route_name'=>'required|string|max:150','assigned_driver_name'=>'nullable|string','vehicle_registration_number'=>'nullable|string','vehicle_capacity'=>'nullable|integer|min:1','contact_phone'=>'nullable|string','stops'=>'nullable|string']);
        $stops = $data['stops'] ? array_map('trim', explode(',', $data['stops'])) : null;
        TransportRoute::create(array_merge($data, ['stops'=>$stops,'is_active'=>true]));
        return redirect()->route('admin.transport.index')->with('success','Route created.');
    }
    public function edit(TransportRoute $route) { $this->authorize('manage_transport'); return view('admin.transport.route-form', compact('route')); }
    public function update(Request $request, TransportRoute $route) {
        $this->authorize('manage_transport');
        $data = $request->validate(['route_name'=>'required|string','assigned_driver_name'=>'nullable|string','vehicle_registration_number'=>'nullable|string','vehicle_capacity'=>'nullable|integer','contact_phone'=>'nullable|string','stops'=>'nullable|string']);
        $stops = $data['stops'] ? array_map('trim', explode(',', $data['stops'])) : null;
        $route->update(array_merge($data, ['stops'=>$stops]));
        return redirect()->route('admin.transport.index')->with('success','Route updated.');
    }
    public function destroy(TransportRoute $route) { $this->authorize('manage_transport'); $route->delete(); return redirect()->route('admin.transport.index')->with('success','Route deleted.'); }
    public function index() { return redirect()->route('admin.transport.index'); }
}

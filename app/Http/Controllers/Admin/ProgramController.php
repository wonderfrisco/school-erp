<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Program;
use Illuminate\Http\Request;

class ProgramController extends Controller
{
    public function index()
    {
        $this->authorize('manage_programs');
        $programs = Program::orderBy('sort_order')->orderBy('name')->withCount('students')->get();
        return view('admin.programs.index', compact('programs'));
    }

    public function store(Request $request)
    {
        $this->authorize('manage_programs');
        $validated = $request->validate([
            'name'        => 'required|string|max:100',
            'code'        => 'nullable|string|max:20',
            'description' => 'nullable|string|max:255',
            'level'       => 'required|in:primary,jhs,shs,all',
            'sort_order'  => 'nullable|integer|min:0',
        ]);

        Program::create(array_merge($validated, ['is_active' => true]));

        return back()->with('success', 'Programme "' . $validated['name'] . '" added successfully.');
    }

    public function update(Request $request, Program $program)
    {
        $this->authorize('manage_programs');
        $validated = $request->validate([
            'name'        => 'required|string|max:100',
            'code'        => 'nullable|string|max:20',
            'description' => 'nullable|string|max:255',
            'level'       => 'required|in:primary,jhs,shs,all',
            'sort_order'  => 'nullable|integer|min:0',
            'is_active'   => 'boolean',
        ]);

        $program->update($validated);
        return back()->with('success', 'Programme updated.');
    }

    public function destroy(Program $program)
    {
        $this->authorize('manage_programs');
        if ($program->students()->count() > 0) {
            return back()->withErrors(['delete' => 'Cannot delete — ' . $program->students_count . ' students are assigned to this programme.']);
        }
        $program->delete();
        return back()->with('success', 'Programme deleted.');
    }

    public function toggleActive(Program $program)
    {
        $this->authorize('manage_programs');
        $program->update(['is_active' => !$program->is_active]);
        return back()->with('success', 'Programme ' . ($program->is_active ? 'activated' : 'deactivated') . '.');
    }
}

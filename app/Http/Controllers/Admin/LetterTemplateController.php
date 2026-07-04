<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Letter;
use App\Models\LetterTemplate;
use Illuminate\Http\Request;

class LetterTemplateController extends Controller
{
    public function index()
    {
        $this->authorize('manage_letters');
        $templates = LetterTemplate::with('createdBy')->latest()->paginate(20);
        return view('admin.letters.templates', compact('templates'));
    }

    public function store(Request $request)
    {
        $this->authorize('manage_letters');
        $data = $request->validate([
            'name'           => 'required|string|max:100',
            'letter_category'=> 'nullable|in:' . implode(',', array_keys(Letter::categories())),
            'letter_type'    => 'nullable|in:incoming,outgoing,internal',
            'body'           => 'required|string|max:10000',
            'is_active'      => 'boolean',
        ]);

        LetterTemplate::create(array_merge($data, ['created_by' => auth()->id()]));
        return back()->with('success', 'Template created.');
    }

    public function update(Request $request, LetterTemplate $template)
    {
        $this->authorize('manage_letters');
        $data = $request->validate([
            'name'           => 'required|string|max:100',
            'letter_category'=> 'nullable|in:' . implode(',', array_keys(Letter::categories())),
            'letter_type'    => 'nullable|in:incoming,outgoing,internal',
            'body'           => 'required|string|max:10000',
            'is_active'      => 'boolean',
        ]);

        $template->update($data);
        return back()->with('success', 'Template updated.');
    }

    public function destroy(LetterTemplate $template)
    {
        $this->authorize('manage_letters');
        $template->delete();
        return back()->with('success', 'Template deleted.');
    }

    /** AJAX: render a template for a specific letter */
    public function render(Request $request, LetterTemplate $template)
    {
        $this->authorize('view_letters');
        $request->validate(['letter_id' => 'required|exists:letters,id']);
        $letter = Letter::findOrFail($request->letter_id);
        return response()->json(['body' => $template->render($letter)]);
    }

    /** AJAX: list templates for a given category/type */
    public function suggestions(Request $request)
    {
        $this->authorize('view_letters');
        $templates = LetterTemplate::where('is_active', true)
            ->where(fn($q) => $q->whereNull('letter_category')
                ->orWhere('letter_category', $request->category))
            ->where(fn($q) => $q->whereNull('letter_type')
                ->orWhere('letter_type', $request->type))
            ->orderBy('name')
            ->get(['id', 'name', 'letter_category']);

        return response()->json($templates);
    }
}

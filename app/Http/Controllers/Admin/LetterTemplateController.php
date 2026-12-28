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

        $categories = Letter::categories();
        $templates  = LetterTemplate::with('createdBy:id,name')->orderByDesc('updated_at')->limit(500)->get();

        $templatesJson = $templates->map(fn (LetterTemplate $t) => [
            'id'         => $t->id,
            'name'       => $t->name,
            'category'   => $t->letter_category ?? '',
            'type'       => $t->letter_type ?? '',
            'body'       => (string) $t->body,
            'active'     => (bool) $t->is_active,
            'by'         => $t->createdBy?->name,
            'updated'    => $t->updated_at?->diffForHumans(),
            'updatedTs'  => $t->updated_at?->timestamp ?? 0,
            'updateUrl'  => route('admin.letters.templates.update', $t),
            'destroyUrl' => route('admin.letters.templates.destroy', $t),
        ])->values();

        // Preview data: the latest non-confidential letter, so previews read like a real reply.
        $school = current_school();
        $latest = Letter::where('confidential', false)->latest()->first(['id', 'sender_name', 'reference_number', 'subject', 'received_date']);
        $sample = [
            'sender_name'    => $latest?->sender_name ?: 'Mr. Kwame Mensah',
            'reference'      => $latest?->reference_number ?: 'LTR-' . now()->year . '-0042',
            'subject'        => $latest?->subject ?: 'Request for transfer of ward',
            'date'           => $latest?->received_date?->format('d/m/Y') ?: now()->subDays(3)->format('d/m/Y'),
            'today'          => now()->format('d/m/Y'),
            'school_name'    => $school?->name ?: 'Your School',
            'school_address' => $school?->address ?: 'P.O. Box 1, Accra',
            'school_phone'   => $school?->phone ?: '030 000 0000',
        ];
        $sampleFrom = $latest ? $latest->reference_number : null;

        $placeholders = LetterTemplate::placeholders();

        return view('admin.letters.templates', compact('templatesJson', 'categories', 'sample', 'sampleFrom', 'placeholders'));
    }

    private function rules(): array
    {
        return [
            'name'           => 'required|string|max:100',
            'letter_category'=> 'nullable|in:' . implode(',', array_keys(Letter::categories())),
            'letter_type'    => 'nullable|in:incoming,outgoing,internal',
            'body'           => 'required|string|max:10000',
            'is_active'      => 'boolean',
        ];
    }

    public function store(Request $request)
    {
        $this->authorize('manage_letters');
        $data = $request->validate($this->rules());

        $template = LetterTemplate::create(array_merge($data, ['created_by' => auth()->id()]));
        return redirect()->route('admin.letters.templates.index', ['open' => $template->id])
            ->with('success', "Template \"{$template->name}\" created.");
    }

    public function update(Request $request, LetterTemplate $template)
    {
        $this->authorize('manage_letters');
        $data = $request->validate($this->rules());

        $template->update($data);
        $msg = $request->boolean('_toggle')
            ? "\"{$template->name}\" " . ($template->is_active ? 'is now active.' : 'was deactivated.')
            : "Template \"{$template->name}\" saved.";

        return redirect()->route('admin.letters.templates.index', ['open' => $template->id])->with('success', $msg);
    }

    public function destroy(LetterTemplate $template)
    {
        $this->authorize('manage_letters');
        $name = $template->name;
        $template->delete();
        return redirect()->route('admin.letters.templates.index')->with('success', "Template \"{$name}\" deleted.");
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

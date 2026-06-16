<?php
namespace App\Http\Controllers\Admin;
use App\Enums\AdmissionStatus;
use App\Http\Controllers\Controller;
use App\Models\{DocumentType,SchoolSetting,AdmissionLetterTemplate,RemarkTemplate};
use App\Services\{AuditService,AdmissionLetterService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller {
    public function __construct(private AuditService $audit) {}

    public function index() {
        $this->authorize('manage_settings');
        $school      = current_school();
        $settings    = SchoolSetting::where('school_id', $school->id)->first();
        $admissionFee = (float) ($school->admission_fee ?? 0);
        $docTypes    = DocumentType::where('school_id', $school->id)
                            ->withCount('documents')
                            ->orderByDesc('is_mandatory')->orderBy('name')->get();
        $prospectus = \App\Models\SchoolProspectus::withoutGlobalScope('school')
            ->where('school_id', $school->id)
            ->with('gender')
            ->orderBy('boarding_type')->orderBy('gender_id')->get()
            ->keyBy(fn($p) => $p->boarding_type . '_' . ($p->gender?->name ?? $p->gender ?? 'unknown'));

        $letterTpl = AdmissionLetterTemplate::where('school_id', $school->id)->first();
        $letterDefaults = AdmissionLetterService::resolveTemplate($school->id);
        $letterPlaceholders = AdmissionLetterService::placeholders();

        return view('admin.settings.index', compact(
            'school','settings','docTypes','prospectus','admissionFee',
            'letterTpl','letterDefaults','letterPlaceholders'
        ));
    }

    public function updateSchool(Request $request) {
        $this->authorize('manage_settings');
        $school = current_school();
        $data = $request->validate([
            'name'            => 'required|string|max:255',
            'address'         => 'nullable|string',
            'phone'           => 'nullable|string|max:20',
            'email'           => 'nullable|email|max:255',
            'website'         => 'nullable|url|max:255',
            'motto'           => 'nullable|string|max:255',
            'headmaster_name' => 'nullable|string|max:200',
            'ges_region'      => 'nullable|string|max:100',
            'ges_district'    => 'nullable|string|max:150',
            'ges_circuit'     => 'nullable|string|max:150',
            'school_gender'   => 'nullable|in:mixed,male,female',
            'school_status'   => 'nullable|in:mixed,day,boarding',
            'logo'            => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'head_signature'  => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        if ($request->hasFile('logo')) {
            if ($school->logo) Storage::disk('public')->delete($school->logo);
            $data['logo'] = $request->file('logo')->store('school-logos','public');
        }

        if ($request->hasFile('head_signature')) {
            if ($school->head_signature) Storage::disk('public')->delete($school->head_signature);
            $data['head_signature'] = $request->file('head_signature')->store('signatures','public');
        }

        $school->update($data);
        $this->audit->log('school.settings_updated', $school);
        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'School information updated.']);
        }
        return back()->with('success', 'School information updated.');
    }

    public function saveLetterTemplate(Request $request)
    {
        $this->authorize('manage_settings');
        $data = $request->validate([
            'salutation' => 'nullable|string|max:255',
            'body'       => 'required|string',
            'closing'    => 'nullable|string|max:255',
        ]);

        $school  = current_school();
        $existing = AdmissionLetterTemplate::where('school_id', $school->id)->first();

        // Push current version to history (max 5)
        $versions = $existing ? ($existing->versions ?? []) : [];
        if ($existing && $existing->body) {
            array_unshift($versions, [
                'salutation' => $existing->salutation,
                'body'       => $existing->body,
                'closing'    => $existing->closing,
                'saved_at'   => $existing->updated_at?->toIso8601String() ?? now()->toIso8601String(),
            ]);
            $versions = array_slice($versions, 0, 5);
        }

        AdmissionLetterTemplate::updateOrCreate(
            ['school_id' => $school->id],
            [
                'salutation'  => $data['salutation'] ?? 'Dear Parent/Guardian,',
                'body'        => $data['body'],
                'closing'     => $data['closing'] ?? 'Congratulations!',
                'show_border' => $request->boolean('show_border'),
                'versions'    => $versions,
            ]
        );

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Admission letter template saved.']);
        }
        return back()->with('success', 'Admission letter template saved.');
    }

    public function previewLetter(Request $request, ?\App\Models\Student $student = null)
    {
        $this->authorize('manage_settings');
        $school = current_school();

        if (!$student || $student->school_id !== $school->id) {
            $student = \App\Models\Student::where('school_id', $school->id)
                ->whereIn('admission_status', AdmissionStatus::reviewable())
                ->with(['class', 'house', 'program', 'academicYear'])
                ->first();
        }

        if (!$student) {
            abort(404, 'No students found for preview.');
        }

        $student->loadMissing(['class', 'house', 'program', 'academicYear', 'school']);
        $academicYear = $student->academicYear?->name ?? date('Y') . '/' . (date('Y') + 1);
        $admittedAt   = $student->admitted_at ?? now();
        $abbr         = \App\Services\StudentIdService::schoolAbbreviation($school->name ?? '');
        $ref          = $abbr . '/AD' . $student->id . '/' . $admittedAt->format('m') . '/' . $admittedAt->format('y');

        $tpl          = AdmissionLetterService::resolveTemplate($school->id);
        $renderedBody = AdmissionLetterService::render($tpl['body'], $student, $school, $academicYear, $ref);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView(
            'admin.admission.admission-letter-pdf',
            compact('student', 'school', 'academicYear', 'ref') + [
                'salutation'   => $tpl['salutation'],
                'renderedBody' => $renderedBody,
                'closing'      => $tpl['closing'],
                'showBorder'   => $tpl['show_border'] ?? true,
            ]
        )->setPaper('A4', 'portrait')->stream('letter_preview.pdf');
    }

    public function updateAdmissionFee(Request $request)
    {
        $this->authorize('manage_settings');
        $data = $request->validate(['admission_fee' => 'required|numeric|min:0|max:9999']);
        current_school()->update(['admission_fee' => $data['admission_fee']]);
        return back()->with('success', 'Admission fee updated.');
    }

    public function updateSms(Request $request) {
        $this->authorize('manage_settings');
        $school = current_school();

        $data = $request->validate([
            'sms_provider'  => 'nullable|in:arkesel,hubtel,mnotify',
            'sms_api_key'   => 'nullable|string|max:255',
            'sms_sender_id' => 'nullable|string|max:20',
        ]);

        // Store as sms_gateway on school (the column name)
        $school->update([
            'sms_gateway'   => $data['sms_provider'] ?? $school->sms_gateway,
            'sms_api_key'   => $data['sms_api_key'] ?? null,
            'sms_sender_id' => $data['sms_sender_id'] ?? null,
        ]);

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'SMS settings saved.']);
        }
        return back()->with('success', 'SMS settings saved successfully.');
    }

    public function updateDocumentTypes(Request $request)
    {
        $this->authorize('manage_settings');
        $schoolId = current_school()->id;

        $request->validate([
            'doc_types'                => 'nullable|array',
            'doc_types.*.name'         => 'required|string|max:100',
            'doc_types.*.description'  => 'nullable|string|max:255',
            'doc_types.*.is_mandatory' => 'nullable',
            'doc_types.*.is_active'    => 'nullable',
        ]);

        $types = $request->input('doc_types', []);

        foreach ($types as $i => $type) {
            if (empty($type['name'])) continue;

            $data = [
                'school_id'    => $schoolId,
                'name'         => trim($type['name']),
                'description'  => trim($type['description'] ?? '') ?: null,
                'is_mandatory' => isset($type['is_mandatory']),
                'is_active'    => isset($type['is_active']),
                'sort_order'   => $i,
            ];

            $id = $type['id'] ?? null;

            if ($id) {
                \App\Models\DocumentType::where('id', $id)
                    ->where('school_id', $schoolId)
                    ->update($data);
            } else {
                \App\Models\DocumentType::create($data);
            }
        }

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Document type saved.']);
        }
        return back()->with('success', 'Document types saved successfully.');
    }

    public function deleteDocumentType(\App\Models\DocumentType $documentType)
    {
        $this->authorize('manage_settings');

        if ($documentType->school_id !== current_school()->id) {
            abort(403);
        }

        $inUse = $documentType->documents()->count();
        if ($inUse > 0) {
            return response()->json([
                'success' => false,
                'message' => "Cannot delete — {$inUse} document(s) are using this type. Remove those documents first.",
            ]);
        }

        $documentType->delete();

        return response()->json(['success' => true]);
    }

    /** Serve a prospectus PDF for admin preview/download. */
    public function serveProspectus(\App\Models\SchoolProspectus $prospectus)
    {
        $this->authorize('manage_settings');
        abort_unless($prospectus->school_id === current_school()->id, 403);
        abort_unless(\Illuminate\Support\Facades\Storage::disk('private')->exists($prospectus->file_path), 404);

        return response()->file(
            \Illuminate\Support\Facades\Storage::disk('private')->path($prospectus->file_path),
            ['Content-Type' => 'application/pdf']
        );
    }

    // ── DOCUMENT LABELS ──────────────────────────────────────────────────────

    public function updateDocumentLabels(Request $request)
    {
        $this->authorize('manage_settings');
        $school = current_school();
        $d = $request->validate([
            'currency'          => 'required|string|max:10',
            'pdf_system_name'   => 'nullable|string|max:100',
            'report_card_title' => 'nullable|string|max:150',
            'transcript_title'  => 'nullable|string|max:150',
            'certificate_title' => 'nullable|string|max:150',
        ]);
        foreach ($d as $k => $v) if ($v !== null) $school->setSetting($k, $v);
        $this->audit->log('settings.document_labels_updated', $school);
        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Document labels saved.']);
        }
        return back()->with('success', 'Document labels saved.');
    }

    // ── ADMISSION SETTINGS ────────────────────────────────────────────────────

    public function admissionSettings()
    {
        $this->authorize('manage_settings');
        $school = current_school();
        $admissionFee = (float) ($school->admission_fee ?? 0);
        $docTypes = \App\Models\DocumentType::where('school_id', $school->id)
            ->withCount('documents')
            ->orderByDesc('is_mandatory')->orderBy('name')->get();
        $prospectus = \App\Models\SchoolProspectus::withoutGlobalScope('school')
            ->where('school_id', $school->id)
            ->with('gender')
            ->orderBy('boarding_type')->orderBy('gender_id')->get()
            ->keyBy(fn($p) => $p->boarding_type . '_' . ($p->gender?->name ?? $p->gender ?? 'unknown'));
        $letterTpl          = AdmissionLetterTemplate::where('school_id', $school->id)->first();
        $letterDefaults     = AdmissionLetterService::resolveTemplate($school->id);
        $letterPlaceholders = AdmissionLetterService::placeholders();

        return view('admin.settings.admission', compact(
            'school', 'admissionFee', 'docTypes', 'prospectus',
            'letterTpl', 'letterDefaults', 'letterPlaceholders'
        ));
    }

    public function updateAdmissionConfig(Request $request)
    {
        $this->authorize('manage_settings');
        $data = $request->validate([
            'admission_fee'         => 'nullable|numeric|min:0|max:9999',
            'house_assignment_mode' => 'nullable|in:automatic,manual',
        ]);
        $school = current_school();
        $school->update($data);
        $this->audit->log('settings.admission_config_updated', $school);
        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Admission configuration saved.']);
        }
        return back()->with('success', 'Admission configuration saved.');
    }

    // ── INTEGRATIONS ──────────────────────────────────────────────────────────

    public function integrationsSettings()
    {
        $this->authorize('manage_settings');
        $school = current_school();
        return view('admin.settings.integrations', compact('school'));
    }

    // ── GRADING SETTINGS ──────────────────────────────────────────────────────

    public function gradingSettings()
    {
        $this->authorize('manage_settings');
        $school = current_school();

        $ctTemplates = RemarkTemplate::where('school_id', $school->id)
            ->where('type', 'class_teacher')->orderBy('sort_order')->orderBy('id')->get();
        $hmTemplates = RemarkTemplate::where('school_id', $school->id)
            ->where('type', 'headmaster')->orderBy('sort_order')->orderBy('id')->get();

        return view('admin.settings.grading', compact(
            'school', 'ctTemplates', 'hmTemplates'
        ));
    }

    public function updateGradingSettings(Request $request)
    {
        $this->authorize('manage_settings');
        $school  = current_school();
        $section = $request->input('section', 'all');

        if (in_array($section, ['all', 'scoring'])) {
            $d = $request->validate([
                'pass_mark'  => 'required|integer|min:1|max:100',
                'ca_weight'  => 'required|integer|min:0|max:100',
                'exam_weight'=> 'required|integer|min:0|max:100',
            ]);
            if (($d['ca_weight'] + $d['exam_weight']) !== 100) {
                return redirect()->route('admin.settings.grading', ['tab' => 'scoring'])
                    ->withErrors(['ca_weight' => 'CA weight and Exam weight must add up to 100.'])
                    ->withInput();
            }
            foreach (['pass_mark','ca_weight','exam_weight'] as $k) $school->setSetting($k, $d[$k]);
        }

        if (in_array($section, ['all', 'documents'])) {
            $d = $request->validate([
                'currency'          => 'required|string|max:10',
                'pdf_system_name'   => 'nullable|string|max:100',
                'report_card_title' => 'nullable|string|max:150',
                'transcript_title'  => 'nullable|string|max:150',
            ]);
            foreach ($d as $k => $v) if ($v !== null) $school->setSetting($k, $v);
        }

        if (in_array($section, ['all', 'tiers'])) {
            $d = $request->validate([
                'performance_tiers'         => 'nullable|array',
                'performance_tiers.*.min'   => 'required|integer|min:0|max:100',
                'performance_tiers.*.label' => 'required|string|max:30',
                'performance_tiers.*.bg'    => 'required|string|max:20',
                'performance_tiers.*.color' => 'required|string|max:20',
            ]);
            if (!empty($d['performance_tiers'])) {
                $tiers = collect($d['performance_tiers'])->sortByDesc('min')->values()->toArray();
                $school->setSetting('performance_tiers', json_encode($tiers));
            }
        }

        if (in_array($section, ['all', 'scale'])) {
            $d = $request->validate([
                'grade_scale'         => 'nullable|array',
                'grade_scale.*.min'   => 'required|integer|min:0|max:100',
                'grade_scale.*.max'   => 'required|integer|min:0|max:100',
                'grade_scale.*.grade' => 'required|string|max:5',
                'grade_scale.*.label' => 'required|string|max:30',
            ]);
            if (!empty($d['grade_scale'])) {
                // Auto-derive pass flag from school's current pass mark — no manual toggle needed
                $passMark = $school->passMark();
                $scale = collect($d['grade_scale'])->sortByDesc('min')->values()
                    ->map(fn($b) => [
                        'min'   => (int)$b['min'],
                        'max'   => (int)$b['max'],
                        'grade' => $b['grade'],
                        'label' => $b['label'],
                        'pass'  => (int)$b['min'] >= $passMark,
                    ])
                    ->toArray();
                $school->setSetting('grade_scale', json_encode($scale));
            }
        }

        $this->audit->log('settings.grading_updated', $school, null, ['section' => $section]);

        $msg = match($section) {
            'scoring'   => 'Scoring settings saved.',
            'documents' => 'Document labels saved.',
            'tiers'     => 'Performance tiers saved.',
            'scale'     => 'Grade scale saved.',
            default     => 'Grading settings saved.',
        };

        return redirect()->route('admin.settings.grading', ['tab' => $section])
            ->with('success', $msg);
    }

    public function storeRemarkTemplate(Request $request)
    {
        $this->authorize('manage_settings');
        $data = $request->validate([
            'type'       => 'required|in:class_teacher,headmaster',
            'body'       => 'required|string|max:500',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $data['school_id'] = current_school()->id;
        RemarkTemplate::create($data);
        return back()->with('success', 'Remark template added.');
    }

    public function destroyRemarkTemplate(RemarkTemplate $remarkTemplate)
    {
        $this->authorize('manage_settings');
        $remarkTemplate->delete();
        return back()->with('success', 'Template removed.');
    }
}

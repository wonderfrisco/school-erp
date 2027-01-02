<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdmissionStatus;
use App\Http\Controllers\Controller;
use App\Models\AdmissionLetterTemplate;
use App\Models\DocumentType;
use App\Models\RemarkTemplate;
use App\Models\SchoolProspectus;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Services\AdmissionLetterService;
use App\Services\AuditService;
use App\Services\NotificationService;
use App\Services\StudentIdService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function index()
    {
        $this->authorize('manage_settings');
        $school = current_school();
        $settings = SchoolSetting::where('school_id', $school->id)->first();
        $admissionFee = (float) ($school->admission_fee ?? 0);
        $docTypes = DocumentType::where('school_id', $school->id)
            ->withCount('documents')
            ->orderByDesc('is_mandatory')->orderBy('name')->get();
        $prospectus = SchoolProspectus::withoutGlobalScope('school')
            ->where('school_id', $school->id)
            ->with('gender')
            ->orderBy('boarding_type')->orderBy('gender_id')->get()
            ->keyBy(fn ($p) => $p->boarding_type.'_'.($p->gender?->name ?? $p->gender ?? 'unknown'));

        $letterTpl = AdmissionLetterTemplate::where('school_id', $school->id)->first();
        $letterDefaults = AdmissionLetterService::resolveTemplate($school->id);
        $letterPlaceholders = AdmissionLetterService::placeholders();

        return view('admin.settings.index', compact(
            'school', 'settings', 'docTypes', 'prospectus', 'admissionFee',
            'letterTpl', 'letterDefaults', 'letterPlaceholders'
        ));
    }

    public function updateSchool(Request $request)
    {
        $this->authorize('manage_settings');
        $school = current_school();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'website' => 'nullable|url|max:255',
            'motto' => 'nullable|string|max:255',
            'headmaster_name' => 'nullable|string|max:200',
            'ges_region' => 'nullable|string|max:100',
            'ges_district' => 'nullable|string|max:150',
            'ges_circuit' => 'nullable|string|max:150',
            'school_gender' => 'nullable|in:mixed,male,female',
            'school_status' => 'nullable|in:mixed,day,boarding',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'head_signature' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        if ($request->hasFile('logo')) {
            if ($school->logo) {
                Storage::disk('public')->delete($school->logo);
            }
            $data['logo'] = $request->file('logo')->store('school-logos', 'public');
        }

        if ($request->hasFile('head_signature')) {
            if ($school->head_signature) {
                Storage::disk('public')->delete($school->head_signature);
            }
            $data['head_signature'] = $request->file('head_signature')->store('signatures', 'public');
        }

        $school->update($data);
        $this->audit->log('school.settings_updated', $school);

        NotificationService::sendToSchoolAdmins('setting_changed', 'School Settings Updated',
            'School settings were updated by '.auth()->user()->name.'.',
            ['priority' => 'info', 'module' => 'settings', 'icon' => 'cog']);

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
            'body' => 'required|string',
            'closing' => 'nullable|string|max:255',
        ]);

        $school = current_school();
        $existing = AdmissionLetterTemplate::where('school_id', $school->id)->first();

        // Push current version to history (max 5)
        $versions = $existing ? ($existing->versions ?? []) : [];
        if ($existing && $existing->body) {
            array_unshift($versions, [
                'salutation' => $existing->salutation,
                'body' => $existing->body,
                'closing' => $existing->closing,
                'saved_at' => $existing->updated_at?->toIso8601String() ?? now()->toIso8601String(),
            ]);
            $versions = array_slice($versions, 0, 5);
        }

        AdmissionLetterTemplate::updateOrCreate(
            ['school_id' => $school->id],
            [
                'salutation' => $data['salutation'] ?? 'Dear Parent/Guardian,',
                'body' => $data['body'],
                'closing' => $data['closing'] ?? 'Congratulations!',
                'show_border' => $request->boolean('show_border'),
                'versions' => $versions,
            ]
        );

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Admission letter template saved.']);
        }

        return back()->with('success', 'Admission letter template saved.');
    }

    public function previewLetter(Request $request, ?Student $student = null)
    {
        $this->authorize('manage_settings');
        $school = current_school();

        if (! $student || $student->school_id !== $school->id) {
            $student = Student::where('school_id', $school->id)
                ->whereIn('admission_status', AdmissionStatus::reviewable())
                ->with(['class', 'house', 'program', 'academicYear'])
                ->first();
        }

        if (! $student) {
            abort(404, 'No students found for preview.');
        }

        $student->loadMissing(['class', 'house', 'program', 'academicYear', 'school']);
        $academicYear = $student->academicYear?->name ?? date('Y').'/'.(date('Y') + 1);
        $admittedAt = $student->admitted_at ?? now();
        $abbr = StudentIdService::schoolAbbreviation($school->name ?? '');
        $ref = $abbr.'/AD'.$student->id.'/'.$admittedAt->format('m').'/'.$admittedAt->format('y');

        $tpl = AdmissionLetterService::resolveTemplate($school->id);
        $renderedBody = AdmissionLetterService::render($tpl['body'], $student, $school, $academicYear, $ref);

        return Pdf::loadView(
            'admin.admission.admission-letter-pdf',
            compact('student', 'school', 'academicYear', 'ref') + [
                'salutation' => $tpl['salutation'],
                'renderedBody' => $renderedBody,
                'closing' => $tpl['closing'],
                'showBorder' => $tpl['show_border'] ?? true,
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

    public function updateSms(Request $request)
    {
        $this->authorize('manage_settings');
        $school = current_school();

        $data = $request->validate([
            'sms_provider' => 'nullable|in:arkesel,hubtel,mnotify',
            // Arkesel
            'sms_arkesel_api_key' => 'nullable|string|max:255',
            'sms_arkesel_sender_id' => 'nullable|string|max:11',
            // Hubtel SMS
            'sms_hubtel_client_id' => 'nullable|string|max:255',
            'sms_hubtel_client_secret' => 'nullable|string|max:255',
            'sms_hubtel_sender_id' => 'nullable|string|max:11',
            // mNotify
            'sms_mnotify_api_key' => 'nullable|string|max:255',
            'sms_mnotify_sender_id' => 'nullable|string|max:11',
        ]);

        $provider = $data['sms_provider'] ?? $school->getSetting('sms_provider', $school->sms_gateway ?? 'arkesel');

        // Save all per-provider credentials in school_settings
        $settingsKeys = [
            'sms_provider', 'sms_arkesel_api_key', 'sms_arkesel_sender_id',
            'sms_hubtel_client_id', 'sms_hubtel_client_secret', 'sms_hubtel_sender_id',
            'sms_mnotify_api_key', 'sms_mnotify_sender_id',
        ];
        foreach ($settingsKeys as $key) {
            if (array_key_exists($key, $data)) {
                $school->setSetting($key, $data[$key] ?? '');
            }
        }

        // Keep school model columns in sync for the active provider (backward compat)
        $activeKey = match ($provider) {
            'hubtel' => $data['sms_hubtel_client_id'] ?? '',
            'mnotify' => $data['sms_mnotify_api_key'] ?? '',
            default => $data['sms_arkesel_api_key'] ?? '',
        };
        $activeSender = match ($provider) {
            'hubtel' => $data['sms_hubtel_sender_id'] ?? '',
            'mnotify' => $data['sms_mnotify_sender_id'] ?? '',
            default => $data['sms_arkesel_sender_id'] ?? '',
        };
        $school->update([
            'sms_gateway' => $provider,
            'sms_api_key' => $activeKey ?: $school->sms_api_key,
            'sms_sender_id' => $activeSender ?: $school->sms_sender_id,
        ]);

        $this->audit->log('settings.sms_updated', $school);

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
            'doc_types' => 'nullable|array',
            'doc_types.*.name' => 'required|string|max:100',
            'doc_types.*.description' => 'nullable|string|max:255',
            'doc_types.*.is_mandatory' => 'nullable',
            'doc_types.*.is_active' => 'nullable',
        ]);

        $types = $request->input('doc_types', []);

        foreach ($types as $i => $type) {
            if (empty($type['name'])) {
                continue;
            }

            $data = [
                'school_id' => $schoolId,
                'name' => trim($type['name']),
                'description' => trim($type['description'] ?? '') ?: null,
                'is_mandatory' => isset($type['is_mandatory']),
                'is_active' => isset($type['is_active']),
                'sort_order' => $i,
            ];

            $id = $type['id'] ?? null;

            if ($id) {
                DocumentType::where('id', $id)
                    ->where('school_id', $schoolId)
                    ->update($data);
            } else {
                DocumentType::create($data);
            }
        }

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Document type saved.']);
        }

        return back()->with('success', 'Document types saved successfully.');
    }

    public function deleteDocumentType(DocumentType $documentType)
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
    public function serveProspectus(SchoolProspectus $prospectus)
    {
        $this->authorize('manage_settings');
        abort_unless($prospectus->school_id === current_school()->id, 403);
        abort_unless(Storage::disk('private')->exists($prospectus->file_path), 404);

        return response()->file(
            Storage::disk('private')->path($prospectus->file_path),
            ['Content-Type' => 'application/pdf']
        );
    }

    // ── DOCUMENT LABELS ──────────────────────────────────────────────────────

    public function updateDocumentLabels(Request $request)
    {
        $this->authorize('manage_settings');
        $school = current_school();
        $d = $request->validate([
            'currency' => 'required|string|max:10',
            'pdf_system_name' => 'nullable|string|max:100',
            'report_card_title' => 'nullable|string|max:150',
            'transcript_title' => 'nullable|string|max:150',
            'certificate_title' => 'nullable|string|max:150',
        ]);
        foreach ($d as $k => $v) {
            if ($v !== null) {
                $school->setSetting($k, $v);
            }
        }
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
        $docTypes = DocumentType::where('school_id', $school->id)
            ->withCount('documents')
            ->orderByDesc('is_mandatory')->orderBy('name')->get();
        $prospectus = SchoolProspectus::withoutGlobalScope('school')
            ->where('school_id', $school->id)
            ->with('gender')
            ->orderBy('boarding_type')->orderBy('gender_id')->get()
            ->keyBy(fn ($p) => $p->boarding_type.'_'.($p->gender?->name ?? $p->gender ?? 'unknown'));
        $letterTpl = AdmissionLetterTemplate::where('school_id', $school->id)->first();
        $letterDefaults = AdmissionLetterService::resolveTemplate($school->id);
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
            'admission_fee' => 'nullable|numeric|min:0|max:9999',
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

        // Payment gateway
        $pgGateway = $school->getSetting('default_payment_gateway', 'paystack');
        $pgPaystackPublic = $school->getSetting('paystack_public_key', config('services.paystack.public_key', ''));
        $pgPaystackSecret = $school->getSetting('paystack_secret_key', config('services.paystack.secret_key', ''));
        $pgFlutterwavePublic = $school->getSetting('flutterwave_public_key', '');
        $pgFlutterwaveSecret = $school->getSetting('flutterwave_secret_key', '');
        $pgFlutterwaveEncKey = $school->getSetting('flutterwave_encryption_key', '');
        $pgHubtelClientId = $school->getSetting('hubtel_client_id', '');
        $pgHubtelClientSecret = $school->getSetting('hubtel_client_secret', '');
        $pgHubtelMerchant = $school->getSetting('hubtel_merchant_account', '');

        // SMS gateway — per-provider credentials stored in school_settings
        $smsProvider = $school->getSetting('sms_provider', $school->sms_gateway ?? 'arkesel');
        $smsArkeselKey = $school->getSetting('sms_arkesel_api_key', '');
        $smsArkeselSender = $school->getSetting('sms_arkesel_sender_id', '');
        $smsHubtelClientId = $school->getSetting('sms_hubtel_client_id', '');
        $smsHubtelClientSecret = $school->getSetting('sms_hubtel_client_secret', '');
        $smsHubtelSender = $school->getSetting('sms_hubtel_sender_id', '');
        $smsMnotifyKey = $school->getSetting('sms_mnotify_api_key', '');
        $smsMnotifySender = $school->getSetting('sms_mnotify_sender_id', '');

        // WhatsApp Cloud API credentials
        $waEnabled = $school->getSetting('whatsapp_enabled', 'false') === 'true';
        $waPhoneNumberId = $school->getSetting('whatsapp_phone_number_id', '');
        $waAccessToken = $school->getSetting('whatsapp_access_token', '');
        $waBusinessId = $school->getSetting('whatsapp_business_account_id', '');

        return view('admin.settings.integrations', compact(
            'school',
            'pgGateway',
            'pgPaystackPublic', 'pgPaystackSecret',
            'pgFlutterwavePublic', 'pgFlutterwaveSecret', 'pgFlutterwaveEncKey',
            'pgHubtelClientId', 'pgHubtelClientSecret', 'pgHubtelMerchant',
            'smsProvider',
            'smsArkeselKey', 'smsArkeselSender',
            'smsHubtelClientId', 'smsHubtelClientSecret', 'smsHubtelSender',
            'smsMnotifyKey', 'smsMnotifySender',
            'waEnabled', 'waPhoneNumberId', 'waAccessToken', 'waBusinessId'
        ));
    }

    public function updatePaymentGateway(Request $request)
    {
        $this->authorize('manage_settings');
        $school = current_school();

        $data = $request->validate([
            'default_payment_gateway' => 'required|in:paystack,flutterwave,hubtel',
            'paystack_public_key' => 'nullable|string|max:255',
            'paystack_secret_key' => 'nullable|string|max:255',
            'flutterwave_public_key' => 'nullable|string|max:255',
            'flutterwave_secret_key' => 'nullable|string|max:255',
            'flutterwave_encryption_key' => 'nullable|string|max:255',
            'hubtel_client_id' => 'nullable|string|max:255',
            'hubtel_client_secret' => 'nullable|string|max:255',
            'hubtel_merchant_account' => 'nullable|string|max:50',
        ]);

        foreach ($data as $key => $value) {
            $school->setSetting($key, $value ?? '');
        }

        $this->audit->log('settings.payment_gateway_updated', $school);

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Payment gateway settings saved.']);
        }

        return back()->with('success', 'Payment gateway settings saved.');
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
        $school = current_school();
        $section = $request->input('section', 'all');

        if (in_array($section, ['all', 'scoring'])) {
            $d = $request->validate([
                'pass_mark' => 'required|integer|min:1|max:100',
                'ca_weight' => 'required|integer|min:0|max:100',
                'exam_weight' => 'required|integer|min:0|max:100',
            ]);
            if (($d['ca_weight'] + $d['exam_weight']) !== 100) {
                return redirect()->route('admin.settings.grading', ['tab' => 'scoring'])
                    ->withErrors(['ca_weight' => 'CA weight and Exam weight must add up to 100.'])
                    ->withInput();
            }
            // With parts switched on, the parts decide the CA / exam split.
            $keys = $school->usesAssessmentComponents() ? ['pass_mark'] : ['pass_mark', 'ca_weight', 'exam_weight'];
            foreach ($keys as $k) {
                $school->setSetting($k, $d[$k]);
            }
        }

        if ($section === 'components') {
            $request->validate([
                'components_json'    => 'required|string|max:20000',
                'components_enabled' => 'required|boolean',
            ]);
            $enabled = $request->boolean('components_enabled');
            $rows    = json_decode($request->input('components_json'), true);
            $error   = null;
            $clean   = [];
            $used    = [];

            if (!is_array($rows) || !$rows || count($rows) > 12) {
                $error = 'Add between 1 and 12 parts.';
            } else {
                foreach ($rows as $r) {
                    $label = trim((string) ($r['label'] ?? ''));
                    $outOf = (float) ($r['out_of'] ?? 0);
                    $wt    = (float) ($r['weight'] ?? -1);
                    if ($label === '' || mb_strlen($label) > 120) { $error = 'Every part needs a name (up to 120 characters).'; break; }
                    if ($outOf <= 0 || $outOf > 1000) { $error = "\"{$label}\": 'Marked out of' must be between 1 and 1000."; break; }
                    if ($wt < 0 || $wt > 100) { $error = "\"{$label}\": points must be between 0 and 100."; break; }
                    // Keep existing keys so marks already saved stay attached.
                    $key = preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($r['key'] ?? '')));
                    if ($key === '') $key = trim(preg_replace('/[^a-z0-9]+/', '_', strtolower($label)), '_') ?: 'part';
                    $base = substr($key, 0, 30); $key = $base; $n = 2;
                    while (isset($used[$key])) $key = $base . '_' . $n++;
                    $used[$key] = true;
                    $clean[] = [
                        'key'    => $key,
                        'label'  => $label,
                        'short'  => mb_substr(trim((string) ($r['short'] ?? '')) ?: $label, 0, 20),
                        'part'   => ($r['part'] ?? 'ca') === 'exam' ? 'exam' : 'ca',
                        'out_of' => round($outOf, 2),
                        'weight' => round($wt, 2),
                    ];
                }
            }

            if (!$error) {
                $ca   = array_sum(array_map(fn ($c) => $c['part'] === 'ca' ? $c['weight'] : 0, $clean));
                $exam = array_sum(array_map(fn ($c) => $c['part'] === 'exam' ? $c['weight'] : 0, $clean));
                if (abs($ca + $exam - 100) > 0.001) {
                    $error = 'The points of all parts must add up to 100 (now ' . round($ca + $exam, 2) . ').';
                } elseif (abs($ca - round($ca)) > 0.001 || abs($exam - round($exam)) > 0.001) {
                    $error = 'CA points and exam points must each add up to a whole number.';
                }
            }

            if ($error) {
                return redirect()->route('admin.settings.grading', ['tab' => 'scoring'])
                    ->withErrors(['components' => $error]);
            }

            $school->setSetting('assessment_components', json_encode($clean));
            $school->setSetting('assessment_components_enabled', $enabled ? '1' : '0');
            if ($enabled) {
                $school->setSetting('ca_weight', (int) round($ca));
                $school->setSetting('exam_weight', (int) round($exam));
            }

            return redirect()->route('admin.settings.grading', ['tab' => 'scoring'])
                ->with('success', $enabled ? 'Assessment parts saved. Teachers now enter each part.' : 'Assessment parts switched off. Teachers enter one CA mark and one exam mark.');
        }

        if (in_array($section, ['all', 'documents'])) {
            $d = $request->validate([
                'currency' => 'required|string|max:10',
                'pdf_system_name' => 'nullable|string|max:100',
                'report_card_title' => 'nullable|string|max:150',
                'transcript_title' => 'nullable|string|max:150',
            ]);
            foreach ($d as $k => $v) {
                if ($v !== null) {
                    $school->setSetting($k, $v);
                }
            }
        }

        if (in_array($section, ['all', 'tiers'])) {
            $d = $request->validate([
                'performance_tiers' => 'nullable|array',
                'performance_tiers.*.min' => 'required|integer|min:0|max:100',
                'performance_tiers.*.label' => 'required|string|max:30',
                'performance_tiers.*.bg' => 'required|string|max:20',
                'performance_tiers.*.color' => 'required|string|max:20',
            ]);
            if (! empty($d['performance_tiers'])) {
                $tiers = collect($d['performance_tiers'])->sortByDesc('min')->values()->toArray();
                $school->setSetting('performance_tiers', json_encode($tiers));
            }
        }

        if (in_array($section, ['all', 'scale'])) {
            $d = $request->validate([
                'grade_scale' => 'nullable|array',
                'grade_scale.*.min' => 'required|integer|min:0|max:100',
                'grade_scale.*.max' => 'required|integer|min:0|max:100',
                'grade_scale.*.grade' => 'required|string|max:5',
                'grade_scale.*.label' => 'required|string|max:30',
            ]);
            if (! empty($d['grade_scale'])) {
                // Auto-derive pass flag from school's current pass mark — no manual toggle needed
                $passMark = $school->passMark();
                $scale = collect($d['grade_scale'])->sortByDesc('min')->values()
                    ->map(fn ($b) => [
                        'min' => (int) $b['min'],
                        'max' => (int) $b['max'],
                        'grade' => $b['grade'],
                        'label' => $b['label'],
                        'pass' => (int) $b['min'] >= $passMark,
                    ])
                    ->toArray();
                $school->setSetting('grade_scale', json_encode($scale));
            }
        }

        $this->audit->log('settings.grading_updated', $school, null, ['section' => $section]);

        $msg = match ($section) {
            'scoring' => 'Scoring settings saved.',
            'documents' => 'Document labels saved.',
            'tiers' => 'Performance tiers saved.',
            'scale' => 'Grade scale saved.',
            default => 'Grading settings saved.',
        };

        return redirect()->route('admin.settings.grading', ['tab' => $section])
            ->with('success', $msg);
    }

    public function storeRemarkTemplate(Request $request)
    {
        $this->authorize('manage_settings');
        $data = $request->validate([
            'type' => 'required|in:class_teacher,headmaster',
            'body' => 'required|string|max:500',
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

    // ── GENERAL CONFIG ───────────────────────────────────────────────────

    public function generalConfig()
    {
        $this->authorize('manage_settings');
        $school = current_school();

        $config = [
            // Email
            'mail_from_name' => $school->getSetting('mail_from_name', $school->name ?? config('mail.from.name', 'School ERP')),
            'mail_from_address' => $school->getSetting('mail_from_address', config('mail.from.address', '')),
            'mail_reply_to' => $school->getSetting('mail_reply_to', ''),

            // School hours
            'school_start_time' => $school->getSetting('school_start_time', '07:30'),
            'school_end_time' => $school->getSetting('school_end_time', '14:30'),
            'late_cutoff_time' => $school->getSetting('late_cutoff_time', '08:00'),
            'academic_terms_per_year' => $school->getSetting('academic_terms_per_year', '3'),
            'timetable_days' => $school->getSetting('timetable_days', config('school-erp.timetable.days')),
            'max_teacher_periods_per_class_per_day' => $school->getSetting('max_teacher_periods_per_class_per_day', config('school-erp.timetable.max_teacher_periods_per_class_per_day', 2)),
            'max_consecutive_periods' => $school->getSetting('max_consecutive_periods', config('school-erp.timetable.max_consecutive_periods', 4)),

            // Document branding
            'report_card_header' => $school->getSetting('report_card_header', ''),
            'report_card_subheader' => $school->getSetting('report_card_subheader', ''),
            'pdf_watermark_enabled' => $school->getSetting('pdf_watermark_enabled', 'false') === 'true',
            'pdf_watermark_text' => $school->getSetting('pdf_watermark_text', $school->name ?? 'CONFIDENTIAL'),

            // Student portal
            'student_self_registration' => $school->getSetting('student_self_registration', 'false') === 'true',
            'portal_announcement' => $school->getSetting('portal_announcement', ''),
            'admission_fields_config' => json_decode($school->getSetting('admission_fields_config', '{}'), true) ?: [],

            // Security
            'session_timeout_minutes' => (int) $school->getSetting('session_timeout_minutes', 30),
            'password_min_length' => (int) $school->getSetting('password_min_length', 8),
            'password_require_uppercase' => $school->getSetting('password_require_uppercase', 'false') === 'true',
            'password_require_numbers' => $school->getSetting('password_require_numbers', 'false') === 'true',

            // Data management
            'audit_log_retention_days' => (int) $school->getSetting('audit_log_retention_days', 365),
            'sms_log_retention_days' => (int) $school->getSetting('sms_log_retention_days', 180),

            // Academic
            'promotion_criteria' => $school->getSetting('promotion_criteria', 'manual'),
            'promotion_pass_average' => (int) $school->getSetting('promotion_pass_average', 50),
            'report_card_teacher_remarks' => $school->getSetting('report_card_teacher_remarks', 'true') === 'true',
            'report_card_head_remarks' => $school->getSetting('report_card_head_remarks', 'true') === 'true',
            'report_card_character_traits' => $school->getSetting('report_card_character_traits', 'false') === 'true',
            'report_card_verify_qr' => $school->getSetting('report_card_verify_qr', 'true') === 'true',
            'report_card_progress' => $school->getSetting('report_card_progress', 'true') === 'true',
            'report_card_withhold_library' => $school->getSetting('report_card_withhold_library', 'false') === 'true',
            'library_fines_school_days_only' => \App\Services\AcademicCalendarService::libraryUsesSchoolDays(),

            // Finance
            'receipt_prefix' => $school->getSetting('receipt_prefix', 'RCP'),
            'fee_payment_deadline_days' => (int) $school->getSetting('fee_payment_deadline_days', 30),
            'partial_payment_minimum' => (float) $school->getSetting('partial_payment_minimum', 1),
            'currency_decimals' => (int) $school->getSetting('currency_decimals', 2),

            // Communication
            'sms_quiet_hours_enabled' => $school->getSetting('sms_quiet_hours_enabled', 'false') === 'true',
            'sms_quiet_start' => $school->getSetting('sms_quiet_start', '21:00'),
            'sms_quiet_end' => $school->getSetting('sms_quiet_end', '06:00'),
            'sms_approval_threshold' => (int) $school->getSetting('sms_approval_threshold', 0),
            'whatsapp_broadcast_template' => $school->getSetting('whatsapp_broadcast_template', ''),
            'whatsapp_broadcast_language' => $school->getSetting('whatsapp_broadcast_language', 'en'),
            'whatsapp_webhook_url' => route('webhooks.sms.whatsapp', app(\App\Services\SmsService::class)->webhookToken($school)),
            'fee_reminder_days_before' => (int) $school->getSetting('fee_reminder_days_before', 0),
            'fee_reminder_days_after' => (int) $school->getSetting('fee_reminder_days_after', 0),

            // Admission
            'admission_form_instructions' => $school->getSetting('admission_form_instructions', ''),
            'photo_min_width' => (int) $school->getSetting('photo_min_width', 200),
            'photo_max_size_kb' => (int) $school->getSetting('photo_max_size_kb', 5120),
            'house_assignment_algorithm' => $school->getSetting('house_assignment_algorithm', 'round_robin'),

            // Appearance
            'primary_color' => $school->getSetting('primary_color', '#059669'),
            'login_background_style' => $school->getSetting('login_background_style', 'gradient'),

            // System
            'school_timezone' => $school->getSetting('school_timezone', config('app.timezone', 'Africa/Accra')),
            'date_format' => $school->getSetting('date_format', 'd/m/Y'),
            'academic_year_format' => $school->getSetting('academic_year_format', 'slash'),
            'maintenance_mode' => $school->getSetting('maintenance_mode', 'false') === 'true',
            'maintenance_message' => $school->getSetting('maintenance_message', 'The portal is currently undergoing maintenance. Please check back later.'),
        ];

        $timezones = \DateTimeZone::listIdentifiers(\DateTimeZone::AFRICA);

        return view('admin.settings.general-config', compact('school', 'config', 'timezones'));
    }

    public function updateGeneralConfig(Request $request)
    {
        $this->authorize('manage_settings');
        $school = current_school();

        $data = $request->validate([
            // Email
            'mail_from_name' => 'nullable|string|max:100',
            'mail_from_address' => 'nullable|email|max:150',
            'mail_reply_to' => 'nullable|email|max:150',
            // School hours
            'school_start_time' => 'required|date_format:H:i',
            'school_end_time' => 'required|date_format:H:i|after:school_start_time',
            'late_cutoff_time' => 'required|date_format:H:i',
            'academic_terms_per_year' => 'required|in:2,3',
            'timetable_days' => 'nullable|array|min:1',
            'timetable_days.*' => 'in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            // Document branding
            'report_card_header' => 'nullable|string|max:200',
            'report_card_subheader' => 'nullable|string|max:200',
            'pdf_watermark_enabled' => 'nullable',
            'pdf_watermark_text' => 'nullable|string|max:100',
            'school_stamp' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
            'asst_head_signature' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
            // Student portal
            'student_self_registration' => 'nullable',
            'portal_announcement' => 'nullable|string|max:500',
            // Security
            'session_timeout_minutes' => 'required|integer|min:5|max:480',
            'password_min_length' => 'required|integer|min:6|max:32',
            'password_require_uppercase' => 'nullable',
            'password_require_numbers' => 'nullable',
            // Data management
            'audit_log_retention_days' => 'required|integer|min:30|max:3650',
            'sms_log_retention_days' => 'required|integer|min:30|max:3650',
            // Academic
            'promotion_criteria' => 'required|in:manual,auto',
            'promotion_pass_average' => 'required|integer|min:30|max:100',
            'report_card_teacher_remarks' => 'nullable',
            'report_card_head_remarks' => 'nullable',
            'report_card_character_traits' => 'nullable',
            'report_card_verify_qr' => 'nullable',
            'report_card_progress' => 'nullable',
            'report_card_withhold_library' => 'nullable',
            'library_fines_school_days_only' => 'nullable',
            // Finance
            'receipt_prefix' => 'required|string|max:10',
            'fee_payment_deadline_days' => 'required|integer|min:0|max:365',
            'partial_payment_minimum' => 'required|numeric|min:0.01|max:9999',
            'currency_decimals' => 'required|integer|min:0|max:4',
            // Communication
            'sms_quiet_hours_enabled' => 'nullable',
            'sms_quiet_start' => 'nullable|date_format:H:i',
            'sms_quiet_end' => 'nullable|date_format:H:i',
            'sms_approval_threshold' => 'nullable|integer|min:0|max:1000000',
            'whatsapp_broadcast_template' => 'nullable|string|max:100|regex:/^[a-z0-9_]*$/',
            'whatsapp_broadcast_language' => 'nullable|string|max:10',
            'fee_reminder_days_before' => 'nullable|integer|min:0|max:60',
            'fee_reminder_days_after' => 'nullable|integer|min:0|max:60',
            // Admission
            'admission_form_instructions' => 'nullable|string|max:1000',
            'photo_min_width' => 'required|integer|min:100|max:2000',
            'photo_max_size_kb' => 'required|integer|min:512|max:20480',
            'house_assignment_algorithm' => 'required|in:round_robin,gender_balanced,capacity_based,manual',
            // Appearance
            'primary_color' => 'required|string|max:7',
            'login_background_style' => 'required|in:gradient,solid,image',
            'login_background_image' => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
            // System
            'school_timezone' => 'required|string|max:50',
            'date_format' => 'required|in:d/m/Y,m/d/Y,Y-m-d,d M Y',
            'academic_year_format' => 'required|in:slash,dash,single',
            'maintenance_mode' => 'nullable',
            'maintenance_message' => 'nullable|string|max:500',
        ]);

        // Handle file uploads
        if ($request->hasFile('school_stamp')) {
            if ($school->getSetting('school_stamp')) {
                Storage::disk('public')->delete($school->getSetting('school_stamp'));
            }
            $path = $request->file('school_stamp')->store('school-stamps', 'public');
            $school->setSetting('school_stamp', $path);
        }
        if ($request->hasFile('asst_head_signature')) {
            if ($school->getSetting('asst_head_signature')) {
                Storage::disk('public')->delete($school->getSetting('asst_head_signature'));
            }
            $path = $request->file('asst_head_signature')->store('signatures', 'public');
            $school->setSetting('asst_head_signature', $path);
        }

        // Handle login background image
        if ($request->hasFile('login_background_image')) {
            if ($school->getSetting('login_background_image')) {
                Storage::disk('public')->delete($school->getSetting('login_background_image'));
            }
            $path = $request->file('login_background_image')->store('branding', 'public');
            $school->setSetting('login_background_image', $path);
        }

        // Toggle fields
        $toggleKeys = [
            'pdf_watermark_enabled', 'student_self_registration', 'password_require_uppercase', 'password_require_numbers',
            'report_card_teacher_remarks', 'report_card_head_remarks', 'report_card_character_traits',
            'report_card_verify_qr', 'report_card_progress', 'report_card_withhold_library', 'library_fines_school_days_only',
            'sms_quiet_hours_enabled', 'maintenance_mode',
        ];
        foreach ($toggleKeys as $key) {
            $school->setSetting($key, isset($data[$key]) ? 'true' : 'false');
        }

        // Array fields (stored as JSON)
        if (! empty($data['timetable_days'])) {
            $school->setSetting('timetable_days', json_encode(array_values($data['timetable_days'])));
        }

        // String/numeric fields
        $directKeys = [
            'mail_from_name', 'mail_from_address', 'mail_reply_to',
            'school_start_time', 'school_end_time', 'late_cutoff_time', 'academic_terms_per_year',
            'report_card_header', 'report_card_subheader', 'pdf_watermark_text',
            'portal_announcement',
            'session_timeout_minutes', 'password_min_length',
            'audit_log_retention_days', 'sms_log_retention_days',
            'promotion_criteria', 'promotion_pass_average',
            'receipt_prefix', 'fee_payment_deadline_days', 'partial_payment_minimum', 'currency_decimals',
            'sms_quiet_start', 'sms_quiet_end', 'fee_reminder_days_before', 'fee_reminder_days_after',
            'sms_approval_threshold', 'whatsapp_broadcast_template', 'whatsapp_broadcast_language',
            'admission_form_instructions', 'photo_min_width', 'photo_max_size_kb', 'house_assignment_algorithm',
            'primary_color', 'login_background_style',
            'max_teacher_periods_per_class_per_day', 'max_consecutive_periods',
            'school_timezone', 'date_format', 'academic_year_format', 'maintenance_message',
        ];
        foreach ($directKeys as $key) {
            $school->setSetting($key, (string) ($data[$key] ?? ''));
        }

        $this->audit->log('settings.general_config_updated', $school);

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Configuration saved.']);
        }

        return back()->with('success', 'Configuration saved.');
    }

    // ── NOTIFICATION PREFERENCES ─────────────────────────────────────────

    public function notificationSettings()
    {
        $this->authorize('manage_settings');
        $school = current_school();

        $notifSettings = [
            'notify_discipline_sms' => $school->getSetting('notify_discipline_sms', 'true') === 'true',
            'notify_discipline_email' => $school->getSetting('notify_discipline_email', 'true') === 'true',
            'notify_fee_payment_sms' => $school->getSetting('notify_fee_payment_sms', 'false') === 'true',
            'notify_fee_payment_email' => $school->getSetting('notify_fee_payment_email', 'true') === 'true',
            'notify_attendance_sms' => $school->getSetting('notify_attendance_sms', 'false') === 'true',
            'notify_attendance_email' => $school->getSetting('notify_attendance_email', 'true') === 'true',
            'notify_health_admission_sms' => $school->getSetting('notify_health_admission_sms', 'true') === 'true',
            'notify_results_email' => $school->getSetting('notify_results_email', 'true') === 'true',
            'notify_results_sms' => $school->getSetting('notify_results_sms', 'false') === 'true',
            'absence_threshold' => (int) $school->getSetting('absence_threshold', 3),
            'low_attendance_pct' => (int) $school->getSetting('low_attendance_pct', 75),
            'sick_bay_capacity' => (int) $school->getSetting('sick_bay_capacity', 10),
            'library_max_borrow_days' => (int) $school->getSetting('library_max_borrow_days', 14),
            'library_fine_per_day' => (float) $school->getSetting('library_fine_per_day', 0.50),
        ];

        return view('admin.settings.notifications', compact('school', 'notifSettings'));
    }

    public function updateNotificationSettings(Request $request)
    {
        $this->authorize('manage_settings');
        $school = current_school();

        $data = $request->validate([
            'notify_discipline_sms' => 'nullable',
            'notify_discipline_email' => 'nullable',
            'notify_fee_payment_sms' => 'nullable',
            'notify_fee_payment_email' => 'nullable',
            'notify_attendance_sms' => 'nullable',
            'notify_attendance_email' => 'nullable',
            'notify_health_admission_sms' => 'nullable',
            'notify_results_email' => 'nullable',
            'notify_results_sms' => 'nullable',
            'absence_threshold' => 'required|integer|min:1|max:30',
            'low_attendance_pct' => 'required|integer|min:50|max:100',
            'sick_bay_capacity' => 'required|integer|min:1|max:100',
            'library_max_borrow_days' => 'required|integer|min:1|max:90',
            'library_fine_per_day' => 'required|numeric|min:0|max:100',
        ]);

        $toggleKeys = [
            'notify_discipline_sms', 'notify_discipline_email',
            'notify_fee_payment_sms', 'notify_fee_payment_email',
            'notify_attendance_sms', 'notify_attendance_email',
            'notify_health_admission_sms',
            'notify_results_email', 'notify_results_sms',
        ];

        foreach ($toggleKeys as $key) {
            $school->setSetting($key, isset($data[$key]) ? 'true' : 'false');
        }

        $numericKeys = ['absence_threshold', 'low_attendance_pct', 'sick_bay_capacity', 'library_max_borrow_days', 'library_fine_per_day'];
        foreach ($numericKeys as $key) {
            $school->setSetting($key, (string) $data[$key]);
        }

        $this->audit->log('settings.notifications_updated', $school);

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Notification settings saved.']);
        }

        return back()->with('success', 'Notification settings saved.');
    }

    // ── WHATSAPP SETTINGS ─────────────────────────────────────────────────────

    public function updateWhatsapp(Request $request)
    {
        $this->authorize('manage_settings');
        $school = current_school();

        $data = $request->validate([
            'whatsapp_enabled' => 'nullable',
            'whatsapp_phone_number_id' => 'nullable|string|max:50',
            'whatsapp_access_token' => 'nullable|string|max:500',
            'whatsapp_business_account_id' => 'nullable|string|max:50',
        ]);

        $school->setSetting('whatsapp_enabled', isset($data['whatsapp_enabled']) ? 'true' : 'false');
        $school->setSetting('whatsapp_phone_number_id', $data['whatsapp_phone_number_id'] ?? '');
        $school->setSetting('whatsapp_access_token', $data['whatsapp_access_token'] ?? '');
        $school->setSetting('whatsapp_business_account_id', $data['whatsapp_business_account_id'] ?? '');

        $this->audit->log('settings.whatsapp_updated', $school);

        return back()->with('success', 'WhatsApp settings saved.');
    }

    // ── BIRTHDAY MESSAGE SETTINGS ─────────────────────────────────────────────

    public function updateBirthdaySettings(Request $request)
    {
        $this->authorize('manage_settings');
        $school = current_school();

        $data = $request->validate([
            'birthday_sms_enabled' => 'nullable',
            'birthday_whatsapp_enabled' => 'nullable',
            'birthday_sms_template' => 'nullable|string|max:500',
            'birthday_whatsapp_template' => 'nullable|string|max:100',
        ]);

        $school->setSetting('birthday_sms_enabled', isset($data['birthday_sms_enabled']) ? 'true' : 'false');
        $school->setSetting('birthday_whatsapp_enabled', isset($data['birthday_whatsapp_enabled']) ? 'true' : 'false');
        $school->setSetting('birthday_sms_template', $data['birthday_sms_template'] ?? '');
        $school->setSetting('birthday_whatsapp_template', $data['birthday_whatsapp_template'] ?? '');

        $this->audit->log('settings.birthday_messages_updated', $school);

        return back()->with('success', 'Birthday message settings saved.');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class School extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'slug', 'emis_code', 'logo', 'motto',
        'headmaster_name', 'headmaster_signature',
        'ges_region', 'ges_district', 'ges_circuit',
        'address', 'phone', 'email', 'website',
        'primary_color', 'custom_css',
        'sms_gateway', 'sms_api_key', 'sms_sender_id',
        'house_assignment_mode', 'housing_mode', 'admission_fee',
        'school_gender', 'school_status', 'head_signature',
        'library_fine_rate', 'library_max_borrow_days',
        'inventory_expiry_alert_days_1', 'inventory_expiry_alert_days_2',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'admission_fee' => 'decimal:2',
        'library_fine_rate' => 'decimal:2',
        'library_max_borrow_days' => 'integer',
        'inventory_expiry_alert_days_1' => 'integer',
        'inventory_expiry_alert_days_2' => 'integer',
    ];

    protected $hidden = ['sms_api_key'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function staff(): HasMany
    {
        return $this->hasMany(Staff::class);
    }

    public function academicYears(): HasMany
    {
        return $this->hasMany(AcademicYear::class);
    }

    public function activeAcademicYear()
    {
        return $this->hasOne(AcademicYear::class)->where('is_active', true);
    }

    public function activeTerm()
    {
        return $this->hasManyThrough(Term::class, AcademicYear::class)
                    ->where('terms.is_active', true);
    }

    public function houses(): HasMany
    {
        return $this->hasMany(House::class);
    }

    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class, 'school_id');
    }

    public function settings(): HasMany
    {
        return $this->hasMany(SchoolSetting::class);
    }

    // ── Settings helpers ──────────────────────────────────────────────────────

    /** In-memory cache so a PDF that reads 8 settings fires only 1 query. */
    private array $_settingsCache = [];

    /** Get all settings as key→value, loaded once per request. */
    private function allSettings(): array
    {
        if (empty($this->_settingsCache)) {
            $this->_settingsCache = $this->settings()->pluck('value', 'key')->toArray();
        }
        return $this->_settingsCache;
    }

    public function getSetting(string $key, mixed $default = null): mixed
    {
        return $this->allSettings()[$key] ?? $default;
    }

    public function setSetting(string $key, mixed $value): void
    {
        SchoolSetting::updateOrCreate(
            ['school_id' => $this->id, 'key' => $key],
            ['value' => $value]
        );
        $this->_settingsCache[$key] = $value; // update in-memory cache
    }

    // ── Typed grading accessors (fall back to config defaults) ────────────────

    public function passMark(): int
    {
        return (int) $this->getSetting('pass_mark', config('school-erp.grading.pass_mark'));
    }

    public function caWeight(): int
    {
        if ($parts = $this->assessmentComponents()) {
            return (int) round(array_sum(array_map(fn ($c) => $c['part'] === 'ca' ? $c['weight'] : 0, $parts)));
        }
        return (int) $this->getSetting('ca_weight', config('school-erp.grading.ca_weight'));
    }

    public function examWeight(): int
    {
        if ($parts = $this->assessmentComponents()) {
            return (int) round(array_sum(array_map(fn ($c) => $c['part'] === 'exam' ? $c['weight'] : 0, $parts)));
        }
        return (int) $this->getSetting('exam_weight', config('school-erp.grading.exam_weight'));
    }

    /**
     * Assessment components teachers enter marks for, or [] when the school
     * enters one CA mark and one exam mark. Each item:
     *   key, label, short, part ('ca'|'exam'), out_of (raw max), weight (points).
     */
    public function assessmentComponents(): array
    {
        $enabled = $this->getSetting('assessment_components_enabled', null);
        $enabled = $enabled === null
            ? (bool) config('school-erp.grading.components_enabled', false)
            : filter_var($enabled, FILTER_VALIDATE_BOOLEAN);
        if (!$enabled) {
            return [];
        }

        $list = $this->getSetting('assessment_components', null);
        if (is_string($list)) {
            $list = json_decode($list, true);
        }
        if (!is_array($list) || !$list) {
            $list = config('school-erp.grading.components', []);
        }

        return array_values(array_filter(array_map(function ($c) {
            $key = preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($c['key'] ?? '')));
            if ($key === '') return null;
            return [
                'key'    => $key,
                'label'  => (string) ($c['label'] ?? $key),
                'short'  => (string) (($c['short'] ?? '') ?: ($c['label'] ?? $key)),
                'part'   => ($c['part'] ?? 'ca') === 'exam' ? 'exam' : 'ca',
                'out_of' => max(1, (float) ($c['out_of'] ?? 100)),
                'weight' => max(0, (float) ($c['weight'] ?? 0)),
            ];
        }, $list)));
    }

    /** The saved parts list whether or not parts are switched on (for the settings form). */
    public function assessmentComponentsRaw(): array
    {
        $list = $this->getSetting('assessment_components', null);
        if (is_string($list)) $list = json_decode($list, true);
        return is_array($list) && $list ? $list : config('school-erp.grading.components', []);
    }

    /** Whether the component breakdown is switched on (and has parts). */
    public function usesAssessmentComponents(): bool
    {
        return $this->assessmentComponents() !== [];
    }

    /** Share of members (%) a PTA meeting needs present for quorum. */
    public function ptaQuorumPercent(): int
    {
        return max(1, min(100, (int) $this->getSetting('pta_quorum_percent', config('school-erp.pta.quorum_percent', 50))));
    }

    /** What PTA quorum is counted from: 'general_all' or 'invited'. */
    public function ptaQuorumBase(): string
    {
        $v = $this->getSetting('pta_quorum_base', config('school-erp.pta.quorum_base', 'general_all'));

        return in_array($v, ['general_all', 'invited'], true) ? $v : 'general_all';
    }

    /** PTA invitation and reply options; see config school-erp.pta.options for the keys. */
    public const PTA_OPTIONS = ['show_agenda', 'allow_maybe', 'show_pass', 'portal_replies', 'show_forecast', 'text_added', 'online_dues', 'text_receipts'];

    /**
     * Meeting fines (PTA → Settings): amounts for absent and late parents
     * (0 = none), minutes after the start that count as late, the meeting
     * types that are fined and whether a "can't come" reply excuses a parent.
     */
    public function ptaFines(): array
    {
        $types = array_values(array_intersect(array_keys(PtaMeeting::TYPES), explode(',', (string) $this->getSetting('pta_fine_types', 'general'))));

        return [
            'absent' => max(0, (float) $this->getSetting('pta_fine_absent', 0)),
            'late' => max(0, (float) $this->getSetting('pta_fine_late', 0)),
            'late_after' => $this->ptaLateAfter(),
            'types' => $types,
            'excuse_apologies' => (bool) $this->getSetting('pta_fine_excuse', '0'),
            'notice' => (bool) $this->getSetting('pta_fine_notice', '1'),
        ];
    }

    /** Minutes after a PTA meeting starts when a parent counts as late. */
    public function ptaLateAfter(): int
    {
        return max(1, (int) $this->getSetting('pta_late_after', PtaMeeting::LATE_AFTER_MINUTES));
    }

    public function ptaOption(string $key): bool
    {
        return (bool) $this->getSetting('pta_'.$key, config('school-erp.pta.options.'.$key, true));
    }

    /** @return array<string, bool> every PTA invitation option, for views */
    public function ptaOptions(): array
    {
        return array_combine(self::PTA_OPTIONS, array_map(fn ($k) => $this->ptaOption($k), self::PTA_OPTIONS));
    }

    /** Whether new PTA meetings text reminders automatically. */
    public function ptaAutoReminders(): bool
    {
        return (bool) $this->getSetting('pta_auto_reminders', config('school-erp.pta.auto_reminders', true));
    }

    public function currency(): string
    {
        return $this->getSetting('currency', config('school-erp.documents.currency'));
    }

    public function pdfSystemName(): string
    {
        return $this->getSetting('pdf_system_name', config('school-erp.documents.pdf_system_name'));
    }

    public function reportCardTitle(): string
    {
        return $this->getSetting('report_card_title', config('school-erp.documents.report_card_title'));
    }

    public function transcriptTitle(): string
    {
        return $this->getSetting('transcript_title', config('school-erp.documents.transcript_title'));
    }

    public function certificateTitle(): string
    {
        return $this->getSetting('certificate_title', config('school-erp.documents.certificate_title'));
    }

    /** Performance tiers as array, ordered highest first. */
    public function performanceTiers(): array
    {
        $json = $this->getSetting('performance_tiers');
        return $json ? json_decode($json, true) : config('school-erp.grading.performance_tiers');
    }

    /** Resolve a single tier badge for a given average score. */
    public function performanceTier(float $avg): array
    {
        foreach ($this->performanceTiers() as $tier) {
            if ($avg >= $tier['min']) return $tier;
        }
        return ['label' => '—', 'bg' => '#6b7280', 'color' => '#fff'];
    }

    /** Grade scale as array, ordered highest first. */
    public function gradeScale(): array
    {
        $json = $this->getSetting('grade_scale');
        return $json ? json_decode($json, true) : config('school-erp.grading.grade_scale');
    }

    /**
     * Get logo URL.
     */
    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo ? asset('storage/' . $this->logo) : null;
    }

    /** Absolute filesystem path — for DomPDF which cannot resolve URLs */
    public function getLogoPathAttribute(): ?string
    {
        return $this->logo ? storage_path('app/public/' . $this->logo) : null;
    }

    /** Signature path for DomPDF */
    public function getSignaturePathAttribute(): ?string
    {
        $sig = $this->head_signature ?? $this->headmaster_signature;
        return $sig ? storage_path('app/public/' . $sig) : null;
    }

    /** Whether auto house assignment is enabled. Checks school_settings first, falls back to column. */
    public function getAutoAssignHousesAttribute(): bool
    {
        $mode = $this->getSetting('house_assignment_mode') ?? $this->house_assignment_mode ?? 'automatic';
        return $mode === 'automatic';
    }
}

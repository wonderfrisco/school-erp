<?php
namespace App\Services;

use App\Models\Letter;
use App\Models\School;
use Illuminate\Support\Str;

/**
 * Per-school configuration for the Letters (correspondence) module.
 * Values live in school_settings under "letters.*"; every getter falls back to DEFAULTS.
 */
class LetterSettings
{
    public const DEFAULTS = [
        'sla_hours'        => ['urgent' => 24, 'high' => 72, 'normal' => 120, 'low' => 240],
        'escalate_sms'     => true,
        'escalate_every'   => 24,
        'ref_prefix'       => 'LTR',
        'ref_digits'       => 5,
        'ref_reset'        => 'yearly',   // yearly | never
        'auto_notify'      => true,       // pick SMS/email from the sender's contact details
        'receipt_enabled'  => true,
        'receipt_sms'      => "{school}: We have received your letter '{subject}' (Ref: {ref}). We will notify you when there is an update.",
        'update_sms'       => "Letter Update from {school}: Your letter '{subject}' (Ref: {ref}) has been {status}. {note}",
        'default_assignee' => null,
        'signatory_name'   => '',
        'signatory_title'  => 'Authorised Signatory',
        'closing'          => 'Yours faithfully,',
    ];

    public const PLACEHOLDERS = [
        'school'  => 'School name',
        'sender'  => "Sender's name",
        'subject' => 'Letter subject (first 60 characters)',
        'ref'     => 'Reference number',
        'status'  => 'New status (updates only)',
        'note'    => 'Response note, if any (updates only)',
    ];

    public function __construct(private ?School $school = null) {}

    public static function for(?School $school = null): self
    {
        return new self($school ?? self::contextSchool());
    }

    /** The school of the current request, falling back to the signed-in user's school. */
    public static function contextSchool(): ?School
    {
        if ($s = current_school()) return $s;
        $id = auth()->user()?->school_id;
        if (! $id) return null;
        // Cached on the current request only, so long-running processes never reuse stale settings
        $attrs = request()->attributes;
        $s = $attrs->get('_letters_school');
        if (! $s || $s->id !== $id) {
            $s = School::find($id);
            $attrs->set('_letters_school', $s);
        }
        return $s;
    }

    public function school(): ?School { return $this->school; }

    private function raw(string $key): mixed
    {
        return $this->school?->getSetting('letters.' . $key);
    }

    private function str(string $key): string
    {
        $v = $this->raw($key);
        return ($v === null || $v === '') ? (string) self::DEFAULTS[$key] : (string) $v;
    }

    private function bool(string $key): bool
    {
        $v = $this->raw($key);
        return $v === null || $v === '' ? (bool) self::DEFAULTS[$key] : filter_var($v, FILTER_VALIDATE_BOOLEAN);
    }

    private function int(string $key, int $min, int $max): int
    {
        $v = $this->raw($key);
        return is_numeric($v) ? max($min, min($max, (int) $v)) : (int) self::DEFAULTS[$key];
    }

    // ── Deadlines ──
    public function slaHours(): array
    {
        $saved = json_decode((string) $this->raw('sla_hours'), true);
        $out   = self::DEFAULTS['sla_hours'];
        foreach ($out as $p => $h) {
            if (is_array($saved) && isset($saved[$p]) && is_numeric($saved[$p]) && (int) $saved[$p] >= 1) {
                $out[$p] = min(24 * 90, (int) $saved[$p]);
            }
        }
        return $out;
    }
    public function slaFor(string $priority): int { return $this->slaHours()[$priority] ?? $this->slaHours()['normal']; }
    public function escalateSms(): bool { return $this->bool('escalate_sms'); }
    public function escalateEvery(): int { return $this->int('escalate_every', 1, 24 * 14); }

    // ── Reference numbers ──
    public function refPrefix(): string
    {
        $p = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $this->str('ref_prefix')));
        return $p !== '' ? substr($p, 0, 10) : self::DEFAULTS['ref_prefix'];
    }
    public function refDigits(): int { return $this->int('ref_digits', 3, 7); }
    public function refReset(): string { return $this->str('ref_reset') === 'never' ? 'never' : 'yearly'; }

    /** LIKE pattern that matches this school's current numbering series. */
    public function refPattern(?int $year = null): string
    {
        return $this->refReset() === 'yearly'
            ? $this->refPrefix() . '-' . ($year ?? now()->year) . '-%'
            : $this->refPrefix() . '-%';
    }

    public function formatRef(int $seq, ?int $year = null): string
    {
        $num = str_pad((string) $seq, $this->refDigits(), '0', STR_PAD_LEFT);
        return $this->refReset() === 'yearly'
            ? $this->refPrefix() . '-' . ($year ?? now()->year) . '-' . $num
            : $this->refPrefix() . '-' . $num;
    }

    /** Next number in the series, given the last reference issued in it. */
    public function nextRef(?string $last, ?int $year = null): string
    {
        $seq = 1;
        if ($last) {
            $parts = explode('-', $last);
            $seq   = (int) end($parts) + 1;
        }
        return $this->formatRef($seq, $year);
    }

    // ── Sender notifications ──
    public function autoNotify(): bool { return $this->bool('auto_notify'); }
    public function receiptEnabled(): bool { return $this->bool('receipt_enabled'); }
    public function receiptTemplate(): string { return $this->str('receipt_sms'); }
    public function updateTemplate(): string { return $this->str('update_sms'); }

    public function receiptSms(Letter $letter): string
    {
        return self::fill($this->receiptTemplate(), $this->vars($letter));
    }

    public function updateSms(Letter $letter): string
    {
        return self::fill($this->updateTemplate(), $this->vars($letter) + [
            'status' => ucwords(str_replace('_', ' ', (string) $letter->status)),
            'note'   => $letter->response_note ? 'Note: ' . Str::limit(trim(strip_tags($letter->response_note)), 300) : '',
        ]);
    }

    private function vars(Letter $letter): array
    {
        return [
            'school'  => $this->school?->name ?? $letter->school?->name ?? '',
            'sender'  => (string) $letter->sender_name,
            'subject' => Str::limit((string) $letter->subject, 60),
            'ref'     => (string) $letter->reference_number,
        ];
    }

    public static function fill(string $template, array $vars): string
    {
        $out = preg_replace_callback('/\{([a-z]+)\}/', fn ($m) => array_key_exists($m[1], $vars) ? (string) $vars[$m[1]] : $m[0], $template);
        return trim(preg_replace('/[ \t]{2,}/', ' ', $out));
    }

    // ── Assignment ──
    public function defaultAssignee(): ?int
    {
        $v = $this->raw('default_assignee');
        return is_numeric($v) && (int) $v > 0 ? (int) $v : null;
    }

    // ── Reply PDF ──
    public function signatoryName(): string { return trim((string) $this->raw('signatory_name')); }
    public function signatoryTitle(): string { return $this->str('signatory_title'); }
    public function closing(): string { return $this->str('closing'); }

    /** Everything the settings page needs, in one array. */
    public function all(): array
    {
        return [
            'sla_hours'        => $this->slaHours(),
            'escalate_sms'     => $this->escalateSms(),
            'escalate_every'   => $this->escalateEvery(),
            'ref_prefix'       => $this->refPrefix(),
            'ref_digits'       => $this->refDigits(),
            'ref_reset'        => $this->refReset(),
            'auto_notify'      => $this->autoNotify(),
            'receipt_enabled'  => $this->receiptEnabled(),
            'receipt_sms'      => $this->receiptTemplate(),
            'update_sms'       => $this->updateTemplate(),
            'default_assignee' => $this->defaultAssignee(),
            'signatory_name'   => $this->signatoryName(),
            'signatory_title'  => $this->signatoryTitle(),
            'closing'          => $this->closing(),
        ];
    }
}

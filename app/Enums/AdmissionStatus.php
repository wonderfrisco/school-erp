<?php

namespace App\Enums;

/**
 * All valid values for the students.admission_status ENUM column.
 *
 * This is the single source of truth — the database migration defines the
 * same five values.  Import jobs, controllers, services, and repositories
 * must reference this enum rather than inline string literals.
 *
 * NOTE: The Student model does NOT cast this column to the enum; it remains a
 * plain string attribute so that every existing `===` comparison in Blade
 * views continues to work without change.  To compare against a known value
 * use the ->value property:  $student->admission_status === AdmissionStatus::Admitted->value
 */
enum AdmissionStatus: string
{
    case Imported          = 'imported';
    case FormPending       = 'form_pending';
    case FormCompleted     = 'form_completed';
    case DocumentsUploaded = 'documents_uploaded';
    case Admitted          = 'admitted';
    case Graduated         = 'graduated';
    case Withdrawn         = 'withdrawn';
    case Transferred       = 'transferred';

    // ── Display helpers ───────────────────────────────────────────────────

    /** Human-readable label for UI badges and dropdowns. */
    public function label(): string
    {
        return match($this) {
            self::Imported          => 'Imported',
            self::FormPending       => 'Form Pending',
            self::FormCompleted     => 'Form Submitted',
            self::DocumentsUploaded => 'Docs Uploaded',
            self::Admitted          => 'Admitted',
            self::Graduated         => 'Graduated',
            self::Withdrawn         => 'Withdrawn',
            self::Transferred       => 'Transferred',
        };
    }

    /**
     * Tailwind colour name (no prefix/suffix) for badge components.
     * Usage: "bg-{$status->color()}-100 text-{$status->color()}-700"
     */
    public function color(): string
    {
        return match($this) {
            self::Imported          => 'gray',
            self::FormPending       => 'amber',
            self::FormCompleted     => 'blue',
            self::DocumentsUploaded => 'violet',
            self::Admitted          => 'emerald',
            self::Graduated         => 'teal',
            self::Withdrawn         => 'orange',
            self::Transferred       => 'sky',
        };
    }

    // ── Validation helpers ────────────────────────────────────────────────

    /** All values as a plain string array.  Use with Rule::in() or whereIn(). */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Comma-separated value string for inline Laravel validation rules.
     * Usage:  'nullable|in:' . AdmissionStatus::rule()
     */
    public static function rule(): string
    {
        return implode(',', self::values());
    }

    /**
     * All values except 'admitted'.
     * Used in the bulk-status-change route where promoting to admitted is
     * handled by a separate admitStudent() flow.
     */
    /** Departure/terminal states — student is permanently deactivated. */
    public static function terminal(): array
    {
        return [self::Graduated->value, self::Withdrawn->value, self::Transferred->value];
    }

    public static function nonAdmitted(): array
    {
        return array_values(array_filter(
            self::values(),
            fn(string $v) => !in_array($v, [self::Admitted->value, ...self::terminal()], true),
        ));
    }

    /**
     * The subset shown in preview/settings queries: students who have
     * progressed past the initial import but are not yet admitted.
     */
    public static function reviewable(): array
    {
        return [
            self::Admitted->value,
            self::DocumentsUploaded->value,
            self::FormCompleted->value,
        ];
    }
}

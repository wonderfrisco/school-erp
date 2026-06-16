<?php

namespace Tests\Unit;

use App\Enums\AdmissionStatus;
use PHPUnit\Framework\TestCase;

/**
 * Pure unit tests for AdmissionStatus enum — no DB needed.
 * The terminal() bug we encountered (Admitted was wrongly included) is
 * regression-tested here so it can never silently reappear.
 */
class AdmissionStatusTest extends TestCase
{
    /** @test */
    public function admitted_is_not_a_terminal_departure_state(): void
    {
        $this->assertNotContains(
            AdmissionStatus::Admitted->value,
            AdmissionStatus::terminal(),
            'Admitted is an ACTIVE state, not a terminal/departure state. ' .
            'Including it in terminal() hides the Deactivate button for admitted students.'
        );
    }

    /** @test */
    public function all_three_departure_states_are_terminal(): void
    {
        $terminal = AdmissionStatus::terminal();

        $this->assertContains(AdmissionStatus::Graduated->value,   $terminal);
        $this->assertContains(AdmissionStatus::Withdrawn->value,   $terminal);
        $this->assertContains(AdmissionStatus::Transferred->value, $terminal);
    }

    /** @test */
    public function nonAdmitted_excludes_all_terminal_states(): void
    {
        $nonAdmitted = AdmissionStatus::nonAdmitted();

        foreach (AdmissionStatus::terminal() as $terminalValue) {
            $this->assertNotContains(
                $terminalValue,
                $nonAdmitted,
                "Terminal status '{$terminalValue}' must not appear in nonAdmitted() — " .
                'it should not be a valid target for bulk status-change.'
            );
        }
    }

    /** @test */
    public function nonAdmitted_excludes_admitted(): void
    {
        $this->assertNotContains(
            AdmissionStatus::Admitted->value,
            AdmissionStatus::nonAdmitted()
        );
    }

    /** @test */
    public function all_cases_have_a_label_and_color(): void
    {
        foreach (AdmissionStatus::cases() as $case) {
            $this->assertNotEmpty($case->label(), "Case {$case->name} has no label.");
            $this->assertNotEmpty($case->color(), "Case {$case->name} has no color.");
        }
    }

    /** @test */
    public function values_returns_all_cases(): void
    {
        $this->assertCount(count(AdmissionStatus::cases()), AdmissionStatus::values());
    }
}

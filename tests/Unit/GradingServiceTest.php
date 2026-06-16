<?php

namespace Tests\Unit;

use App\Services\GradingService;
use Tests\TestCase;

/**
 * Pure unit tests for grade calculation logic.
 * No DB — tests the pure functions in GradingService.
 */
class GradingServiceTest extends TestCase
{
    private GradingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new GradingService();
    }

    /** @test */
    public function getGradeScale_returns_array_with_required_keys(): void
    {
        $scale = GradingService::getGradeScale();

        $this->assertIsArray($scale);
        $this->assertNotEmpty($scale);

        foreach ($scale as $entry) {
            $this->assertArrayHasKey('grade', $entry);
            $this->assertArrayHasKey('min',   $entry);
            $this->assertArrayHasKey('max',   $entry);
        }
    }

    /** @test */
    public function grade_boundaries_cover_zero_to_one_hundred(): void
    {
        $scale  = GradingService::getGradeScale();
        $values = collect($scale)->flatMap(fn($e) => range((int)$e['min'], (int)$e['max']));

        $this->assertContains(0,   $values->all(), 'Grade scale must cover score 0');
        $this->assertContains(100, $values->all(), 'Grade scale must cover score 100');
    }

    /** @test */
    public function grade_ranges_do_not_overlap(): void
    {
        // Sort by min ascending so we can check each range's upper bound
        $scale = collect(GradingService::getGradeScale())
            ->sortBy(fn($e) => (int) $e['min'])
            ->values()
            ->all();

        for ($i = 0; $i < count($scale) - 1; $i++) {
            $current = $scale[$i];
            $next    = $scale[$i + 1];

            $this->assertLessThanOrEqual(
                (int) $next['min'],
                (int) $current['max'] + 1,
                "Grade ranges overlap: {$current['grade']} (max {$current['max']}) and {$next['grade']} (min {$next['min']}) share scores."
            );
        }
    }

    /** @test */
    public function getGradeColor_returns_string_for_all_grades(): void
    {
        foreach (GradingService::getGradeScale() as $entry) {
            $color = $this->service->getGradeColor($entry['grade']);
            $this->assertIsString($color, "getGradeColor('{$entry['grade']}') must return a string.");
            $this->assertNotEmpty($color);
        }
    }

    /** @test */
    public function getGradeColor_handles_unknown_grade_gracefully(): void
    {
        $color = $this->service->getGradeColor('UNKNOWN');
        $this->assertIsString($color);
    }
}

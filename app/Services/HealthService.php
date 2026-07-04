<?php

namespace App\Services;

use App\Models\{HealthVisit, HealthRecord, VaccinationRecord, Student, Staff};
use Illuminate\Support\Collection;

class HealthService
{
    public function buildStats(): array
    {
        $schoolId = current_school()?->id ?? 0;
        return cache()->remember("health_stats_{$schoolId}_" . today()->format('Ymd_H'), 120, fn() => [
            'today'    => HealthVisit::whereDate('visit_date', today())->count(),
            'admitted' => HealthVisit::where('admitted_to_sick_bay', true)->whereNull('discharge_date')->count(),
            'month'    => HealthVisit::whereDate('visit_date', '>=', today()->startOfMonth())->count(),
            'referred' => HealthVisit::where('referred_to_hospital', true)
                          ->whereDate('visit_date', '>=', today()->startOfMonth())->count(),
        ]);
    }

    public function admittedStudents(): Collection
    {
        return HealthVisit::where('admitted_to_sick_bay', true)
            ->whereNull('discharge_date')
            ->with(['student.class', 'student.healthRecord'])
            ->orderByDesc('visit_date')
            ->get();
    }

    public function repeatVisitors(int $days = 90, int $minVisits = 3): Collection
    {
        return HealthVisit::selectRaw('student_id, COUNT(*) as visit_count')
            ->whereDate('visit_date', '>=', today()->subDays($days))
            ->groupBy('student_id')
            ->having('visit_count', '>=', $minVisits)
            ->with('student:id,full_name,index_number,class_id')
            ->orderByDesc('visit_count')
            ->limit(20)
            ->get();
    }

    public function topConditions(int $limit = 10): Collection
    {
        return HealthVisit::whereNotNull('diagnosis')
            ->where('diagnosis', '!=', '')
            ->selectRaw('LOWER(TRIM(diagnosis)) as condition_name, COUNT(*) as total')
            ->groupBy('condition_name')
            ->orderByDesc('total')
            ->limit($limit)
            ->get();
    }

    public function vaccinationCoverage(): array
    {
        $totalStudents = Student::where('is_active', true)->count();
        $vaccinated    = VaccinationRecord::distinct('student_id')->count('student_id');
        $overdue       = VaccinationRecord::whereNotNull('next_due_date')
            ->where('next_due_date', '<', today())
            ->distinct('student_id')->count('student_id');

        return [
            'total'      => $totalStudents,
            'vaccinated' => $vaccinated,
            'coverage'   => $totalStudents > 0 ? round(($vaccinated / $totalStudents) * 100) : 0,
            'overdue'    => $overdue,
        ];
    }

    public function monthlyComparison(): array
    {
        $thisMonth = HealthVisit::whereDate('visit_date', '>=', today()->startOfMonth())->count();
        $lastMonth = HealthVisit::whereDate('visit_date', '>=', today()->subMonth()->startOfMonth())
            ->whereDate('visit_date', '<', today()->startOfMonth())->count();
        $change = $lastMonth > 0 ? round((($thisMonth - $lastMonth) / $lastMonth) * 100) : ($thisMonth > 0 ? 100 : 0);

        return [
            'this_month' => $thisMonth,
            'last_month' => $lastMonth,
            'change'     => $change,
        ];
    }

    public function sickBayOccupancy(): array
    {
        $admitted = HealthVisit::where('admitted_to_sick_bay', true)->whereNull('discharge_date')->count();
        $capacity = (int) (current_school()?->getSetting('sick_bay_capacity', 10) ?? 10);

        return [
            'admitted'   => $admitted,
            'capacity'   => $capacity,
            'percentage' => $capacity > 0 ? round(($admitted / $capacity) * 100) : 0,
        ];
    }

    public function dailyVisits(int $days = 30): array
    {
        $start = today()->subDays($days - 1);
        $counts = HealthVisit::whereDate('visit_date', '>=', $start)
            ->selectRaw('DATE(visit_date) as d, COUNT(*) as c')
            ->groupBy('d')
            ->pluck('c', 'd')
            ->toArray();

        $data = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = today()->subDays($i);
            $key = $d->format('Y-m-d');
            $data[] = [
                'date'  => $d->format('d M'),
                'count' => (int) ($counts[$key] ?? 0),
            ];
        }
        return $data;
    }

    public function visitsByType(): array
    {
        return HealthVisit::selectRaw('visit_type, count(*) as total')
            ->groupBy('visit_type')
            ->pluck('total', 'visit_type')
            ->toArray();
    }

    public function visitsByClass(int $days = 120, int $limit = 10): Collection
    {
        return HealthVisit::selectRaw('students.class_id, classes.name as class_name, count(*) as total')
            ->join('students', 'students.id', '=', 'sick_bay_visits.student_id')
            ->join('classes', 'classes.id', '=', 'students.class_id')
            ->whereDate('sick_bay_visits.visit_date', '>=', today()->subDays($days))
            ->groupBy('students.class_id', 'classes.name')
            ->orderByDesc('total')
            ->limit($limit)
            ->get();
    }

    public function avgSickBayStay(): ?float
    {
        return HealthVisit::where('admitted_to_sick_bay', true)
            ->whereNotNull('discharge_date')
            ->selectRaw('AVG(DATEDIFF(discharge_date, visit_date)) as avg_days')
            ->value('avg_days');
    }

    public function peakDay(int $days = 30): ?string
    {
        $result = HealthVisit::selectRaw('DAYNAME(visit_date) as day_name, COUNT(*) as total')
            ->whereDate('visit_date', '>=', today()->subDays($days))
            ->groupBy('day_name')
            ->orderByDesc('total')
            ->first();

        return $result?->day_name;
    }

    public function dueFollowUps(): Collection
    {
        return HealthVisit::whereNotNull('follow_up_date')
            ->where('follow_up_date', '<=', today()->addDays(3))
            ->with(['student.class'])
            ->orderBy('follow_up_date')
            ->limit(20)
            ->get();
    }

    public function staffList(): Collection
    {
        return Staff::orderBy('full_name')
            ->get(['id', 'full_name']);
    }
}

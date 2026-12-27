<?php

namespace App\Http\Controllers\Admin\Alumni;

use App\Http\Controllers\Controller;
use App\Models\Alumni;
use App\Services\AlumniService;
use Illuminate\View\View;

class OverviewController extends Controller
{
    public function __construct(private AlumniService $alumni) {}

    public function index(): View
    {
        $this->authorize('view_alumni');

        return view('admin.alumni.overview', [
            'stats'      => $this->alumni->stats(),
            'cohorts'    => $this->alumni->cohortSizes(10),
            'programmes' => $this->alumni->programmeBreakdown(8),
            'industries' => $this->alumni->industryBreakdown(8),
            'recent'     => Alumni::confirmed()->latest()->limit(6)->get(['id', 'full_name', 'graduation_year', 'program', 'created_at']),
        ]);
    }
}

<?php
namespace App\Console\Commands;

use App\Models\Student;
use App\Services\StudentIdService;
use Illuminate\Console\Command;

class AssignStudentIds extends Command
{
    protected $signature   = 'students:assign-ids {--school=}';
    protected $description = 'Generate and assign student ID numbers to all students missing one';

    public function handle(): void
    {
        $query = Student::with('school')->whereNull('student_id_number');
        if ($this->option('school')) {
            $query->where('school_id', $this->option('school'));
        }

        $students = $query->get();
        $this->info("Found {$students->count()} students without an ID.");

        $bar = $this->output->createProgressBar($students->count());
        $bar->start();

        foreach ($students as $student) {
            try {
                StudentIdService::generateFor($student);
            } catch (\Throwable $e) {
                $this->warn("\nFailed for {$student->index_number}: {$e->getMessage()}");
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info('Done!');
    }
}

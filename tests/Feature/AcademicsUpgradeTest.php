<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\BookBorrowing;
use App\Models\Event;
use App\Models\Grade;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolHoliday;
use App\Models\Staff;
use App\Models\StaffSubject;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use App\Services\AcademicCalendarService;
use App\Services\GradingService;
use App\Services\LibraryClearanceService;
use App\Services\ReportCardService;
use App\Services\StudentProgressService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Academics: score parts, report card QR check and progress, suggested
 * remarks, held-back results, at-risk letters, one academic calendar,
 * year-end checklist and the teacher's "my work" page.
 */
class AcademicsUpgradeTest extends TestCase
{
    use RefreshDatabase;

    private School $school;
    private User $admin;
    private SchoolClass $class;
    private AcademicYear $year;
    private Term $t1;
    private Term $t2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        $this->school = School::factory()->create(['is_active' => true, 'name' => 'Test SHS']);
        $this->admin = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $this->admin->assignRole('school_admin');
        $this->class = SchoolClass::factory()->create(['school_id' => $this->school->id, 'name' => '2 Sci A', 'level' => 'shs', 'level_number' => 2, 'is_active' => true]);
        $this->year = AcademicYear::factory()->create(['school_id' => $this->school->id, 'name' => '2026/2027', 'start_date' => '2026-09-01', 'end_date' => '2027-07-31', 'is_active' => true]);
        $this->t1 = Term::factory()->create(['school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'name' => 'Term 1', 'start_date' => '2026-09-07', 'end_date' => '2026-12-11', 'is_active' => false]);
        $this->t2 = Term::factory()->create(['school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'name' => 'Term 2', 'start_date' => '2027-01-11', 'end_date' => '2027-04-09', 'is_active' => true]);
        $this->actingAs($this->admin, 'web');
        // Services called directly (outside a request) read the school from here.
        request()->attributes->set('current_school', $this->school);
    }

    private function student(string $name, string $index): Student
    {
        return Student::factory()->create(['school_id' => $this->school->id, 'is_active' => true, 'class_id' => $this->class->id, 'full_name' => $name, 'index_number' => $index]);
    }

    private function subjects(int $n): array
    {
        return collect(range(1, $n))->map(fn ($i) => Subject::factory()->create(['school_id' => $this->school->id]))->all();
    }

    private function grade(Student $s, Subject $sub, Term $t, float $ca, float $exam): Grade
    {
        return Grade::create([
            'school_id' => $this->school->id, 'student_id' => $s->id, 'subject_id' => $sub->id, 'class_id' => $this->class->id,
            'term_id' => $t->id, 'academic_year_id' => $this->year->id, 'class_score' => $ca, 'exam_score' => $exam,
            'grade' => 'C6', 'remark' => 'Credit', 'entered_by' => $this->admin->id,
        ]);
    }

    public function test_score_parts_scale_into_class_and_exam_scores(): void
    {
        $school = current_school();
        $parts = $school->assessmentComponents();
        $this->assertCount(5, $parts, 'the five parts are on by default');
        $this->assertSame(30, $school->caWeight());
        $this->assertSame(70, $school->examWeight());

        // 80/100 → 6, 60/100 → 4.5, blank, 100/100 → 7.5 ; exam 50/100 → 35
        $calc = GradingService::scoresFromComponents($parts, ['class_assessment' => 80, 'mid_sem' => 60, 'practical' => '', 'group_project' => 100, 'termly_exam' => 50]);
        $this->assertSame(18.0, $calc['class_score']);
        $this->assertSame(35.0, $calc['exam_score']);
        $this->assertNull($calc['component_scores']['practical']);

        $stu = $this->student('Kofi Test', 'IDX100');
        [$sub] = $this->subjects(1);
        $g = app(GradingService::class)->saveGrade([
            'student_id' => $stu->id, 'subject_id' => $sub->id, 'class_id' => $this->class->id,
            'term_id' => $this->t2->id, 'academic_year_id' => $this->year->id,
            'components' => ['class_assessment' => 80, 'mid_sem' => 60, 'group_project' => 100, 'termly_exam' => 250], // 250 is clamped to 100
        ]);
        $this->assertSame(88.0, (float) $g->class_score + (float) $g->exam_score); // 18 + 70
        $this->assertEquals(100, $g->fresh()->component_scores['termly_exam']);

        // a total with a decimal (79.5) lands in the 70–79 band, not F9
        $this->assertSame('B2', app(GradingService::class)->computeGrade(79.5)['grade']);

        // the grade sheet shows one box per part
        $this->get(route('admin.grades.entry', ['class_id' => $this->class->id, 'subject_id' => $sub->id, 'term_id' => $this->t2->id, 'academic_year_id' => $this->year->id]))
            ->assertOk()->assertSee('Mid-Sem')->assertSee('Termly Exam')->assertSee('components][termly_exam]', false);

        // the Excel template has one column per part, and importing it fills the parts
        $stu->update(['class_id' => $this->class->id]);
        $resp = $this->get(route('admin.grades.download-template', ['class_id' => $this->class->id, 'subject_id' => $sub->id, 'term_id' => $this->t2->id, 'academic_year_id' => $this->year->id]));
        $resp->assertOk();
        $tmp = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
        file_put_contents($tmp, $resp->streamedContent());
        $book = \PhpOffice\PhpSpreadsheet\IOFactory::load($tmp);
        $sheet = $book->getSheet(0);
        $this->assertSame('Class Ass. (/100)', $sheet->getCell('D4')->getValue());
        $this->assertSame('Termly Exam (/100)', $sheet->getCell('H4')->getValue());
        $this->assertSame('Remark', $sheet->getCell('I4')->getValue());
        $result = app(GradingService::class)->importGrades(
            [[1, 'IDX100', 'Kofi Test', 100, 100, 100, 100, 40]], $this->class->id, $sub->id, $this->t2->id, $this->year->id
        );
        $this->assertSame(1, $result['saved']);
        $g->refresh();
        $this->assertSame(30.0, (float) $g->class_score);
        $this->assertSame(28.0, (float) $g->exam_score);
        @unlink($tmp);

        // settings: points must add up to 100
        $bad = array_map(fn ($c) => $c + ['weight' => 10], $parts);
        $this->post(route('admin.settings.grading.update'), ['section' => 'components', 'components_enabled' => 1, 'components_json' => json_encode(array_map(fn ($c) => array_merge($c, ['weight' => 10]), $parts))])
            ->assertSessionHasErrors('components');

        // change to 40/60: CA parts 10 each, exam 60 — then Recalculate rebuilds saved marks
        $new = array_map(fn ($c) => array_merge($c, ['weight' => $c['part'] === 'exam' ? 60 : 10]), $parts);
        $this->post(route('admin.settings.grading.update'), ['section' => 'components', 'components_enabled' => 1, 'components_json' => json_encode($new)])
            ->assertSessionHasNoErrors();
        $fresh = School::find($this->school->id);
        $this->assertSame(40, $fresh->caWeight());
        $this->assertSame(60, $fresh->examWeight());
        request()->attributes->set('current_school', $fresh);
        $this->assertSame(1, app(GradingService::class)->rebuildFromComponents($this->class->id, $this->t2->id, $this->year->id));
        $g->refresh();
        $this->assertSame(40.0, (float) $g->class_score); // imported 100s: 4 × 10
        $this->assertSame(24.0, (float) $g->exam_score);  // 40/100 × 60

        // switching parts off goes back to one CA mark and one exam mark
        $this->post(route('admin.settings.grading.update'), ['section' => 'components', 'components_enabled' => 0, 'components_json' => json_encode($new)])
            ->assertSessionHasNoErrors();
        $this->assertSame([], School::find($this->school->id)->assessmentComponents());
    }

    public function test_calendar_counts_school_days_and_drives_reopening_and_library_fines(): void
    {
        $term = Term::factory()->create(['school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'name' => 'Term 3', 'start_date' => '2027-05-03', 'end_date' => '2027-05-14']); // Mon–Fri ×2 = 10 weekdays
        SchoolHoliday::create(['school_id' => $this->school->id, 'term_id' => $term->id, 'date' => '2027-05-07', 'name' => 'Sports day off', 'created_by' => $this->admin->id]);
        Event::create(['school_id' => $this->school->id, 'title' => 'Public holiday', 'event_type' => 'public_holiday', 'event_date' => '2027-05-10', 'audience' => 'all', 'created_by' => $this->admin->id]);

        $cal = app(AcademicCalendarService::class);
        $cal->flush();
        $this->assertSame(8, $cal->termSchoolDays($term));
        $this->assertSame(8, $term->fresh()->total_school_days);
        $this->assertSame('Weekend', $cal->closureReason(Carbon::parse('2027-05-08')));
        $this->assertSame('Vacation', $cal->closureReason(Carbon::parse('2027-06-01')));
        // Saturday → Monday is a public holiday → Tuesday
        $this->assertSame('2027-05-11', $cal->nextSchoolDay(Carbon::parse('2027-05-08'))->toDateString());
        // reopening date falls back to the next term's start
        $this->assertSame('2027-01-11', $cal->reopeningDate($this->t1)->toDateString());

        // a book due Thu 6 May, checked on Tue 11 May: Fri holiday, weekend, Mon holiday → 1 school day late
        $this->travelTo(Carbon::parse('2027-05-11 10:00'));
        $stu = $this->student('Esi Test', 'IDX200');
        $book = \App\Models\Book::create(['school_id' => $this->school->id, 'title' => 'Reader', 'author' => 'A. Writer', 'quantity' => 1, 'available_copies' => 0]);
        $b = BookBorrowing::create(['school_id' => $this->school->id, 'book_id' => $book->id, 'borrower_type' => 'student', 'student_id' => $stu->id, 'borrowed_date' => '2027-05-03', 'due_date' => '2027-05-06', 'issued_by' => $this->admin->id]);
        $cal->flush();
        $this->assertSame(1, $b->fresh()->days_overdue);
        $this->school->setSetting('library_fines_school_days_only', 'false');
        $this->assertSame(5, $b->fresh()->days_overdue);

        // the calendar page lists school days and closures
        $this->travelBack();
        $this->get(route('admin.calendar.index'))->assertOk()->assertSee('school days');
    }

    public function test_report_card_has_verify_qr_progress_and_public_check(): void
    {
        Storage::fake();
        Storage::fake('local');
        $stu = $this->student('Yaw Test', 'IDX300');
        $other = $this->student('Abena Test', 'IDX301');
        [$a, $b] = $this->subjects(2);
        $this->grade($stu, $a, $this->t1, 20, 50); $this->grade($stu, $b, $this->t1, 20, 40);   // avg 65
        $this->grade($stu, $a, $this->t2, 25, 55); $this->grade($stu, $b, $this->t2, 22, 50);   // avg 76
        $this->grade($other, $a, $this->t2, 10, 20); $this->grade($other, $b, $this->t2, 10, 20);

        $history = app(StudentProgressService::class)->history($stu, $this->t2->id);
        $this->assertCount(2, $history);
        $this->assertSame(1, $history[1]['position']);
        $this->assertSame(11.0, StudentProgressService::trend($history));

        $card = app(ReportCardService::class)->generateSingle($stu->fresh(), $this->t2->id, $this->year->id);
        $this->assertNotEmpty($card->fresh()->verify_code);
        $code = $card->fresh()->verify_code;

        auth()->guard('web')->logout();
        $this->get(route('verify.report-card', $code))->assertOk()->assertSee('Not yet issued')->assertDontSee($a->name);
        $card->update(['published_at' => now()]);
        $this->get(route('verify.report-card', $code))->assertOk()->assertSee('Genuine report card')->assertSee('Yaw Test')->assertSee($a->name)->assertSee('1 of 2');
        $this->get(route('verify.report-card', 'NOTAREALCODE123'))->assertOk()->assertSee('Not found');
    }

    public function test_suggested_remarks_fill_only_empty_remarks(): void
    {
        $weak = $this->student('Kwame Test', 'IDX400');
        $strong = $this->student('Akua Test', 'IDX401');
        $subs = $this->subjects(4);
        foreach ($subs as $i => $s) {
            $this->grade($weak, $s, $this->t2, 10, 20 + $i);   // ~31–34: fails all
            $this->grade($strong, $s, $this->t2, 27, 60);      // 87
        }
        $cw = ReportCard::create(['school_id' => $this->school->id, 'student_id' => $weak->id, 'class_id' => $this->class->id, 'term_id' => $this->t2->id, 'academic_year_id' => $this->year->id]);
        $cs = ReportCard::create(['school_id' => $this->school->id, 'student_id' => $strong->id, 'class_id' => $this->class->id, 'term_id' => $this->t2->id, 'academic_year_id' => $this->year->id, 'class_teacher_remark' => 'Typed by the teacher.']);

        $r = $this->getJson(route('admin.reports.suggest-remarks', $cw))->assertOk()->json();
        $this->assertSame('weak', $r['band']);
        $this->assertStringContainsString('Kwame', $r['class_teacher_remark']);
        $this->assertStringContainsString('Needs more work in', $r['class_teacher_remark']);
        $this->assertSame('excellent', $this->getJson(route('admin.reports.suggest-remarks', $cs))->json('band'));

        $this->post(route('admin.reports.bulk-suggest-remarks'), ['class_id' => $this->class->id, 'term_id' => $this->t2->id, 'academic_year_id' => $this->year->id, 'fill' => 'both'])
            ->assertSessionHas('success');
        $this->assertNotEmpty($cw->fresh()->class_teacher_remark);
        $this->assertNotEmpty($cw->fresh()->headmaster_remark);
        $this->assertSame('Typed by the teacher.', $cs->fresh()->class_teacher_remark); // never overwritten
        $this->assertNotEmpty($cs->fresh()->headmaster_remark);
    }

    public function test_at_risk_list_and_letters_send_no_messages(): void
    {
        Queue::fake();
        $failing = $this->student('Fiifi Test', 'IDX500');
        $dropped = $this->student('Adwoa Test', 'IDX501');
        $fine = $this->student('Nana Test', 'IDX502');
        $subs = $this->subjects(4);
        foreach ($subs as $s) {
            $this->grade($failing, $s, $this->t2, 10, 25);  // 35
            $this->grade($dropped, $s, $this->t1, 25, 60);  // 85 last term
            $this->grade($dropped, $s, $this->t2, 20, 45);  // 65 now: −20
            $this->grade($fine, $s, $this->t2, 22, 50);     // 72
        }

        $this->get(route('admin.reports.at-risk', ['term_id' => $this->t2->id]))->assertOk()
            ->assertSee('Fiifi Test')->assertSee('Adwoa Test')->assertDontSee('Nana Test')->assertSee('Nothing here sends a text message');

        $this->post(route('admin.reports.at-risk.letters'), ['term_id' => $this->t2->id, 'ids' => [$failing->id], 'meet' => 'Friday at 2pm'])
            ->assertOk()->assertSee('Fiifi Test')->assertDontSee('Adwoa Test')->assertSee('Friday at 2pm')->assertSee('Return slip');

        Queue::assertNothingPushed();
        $this->assertSame(0, \Illuminate\Support\Facades\DB::table('sms_logs')->count());
    }

    public function test_results_held_back_until_library_cleared_only_when_switched_on(): void
    {
        $stu = $this->student('Efua Test', 'IDX600');
        $book = \App\Models\Book::create(['school_id' => $this->school->id, 'title' => 'Atlas', 'author' => 'A. Writer', 'quantity' => 1, 'available_copies' => 0]);
        BookBorrowing::create(['school_id' => $this->school->id, 'book_id' => $book->id, 'borrower_type' => 'student', 'student_id' => $stu->id, 'borrowed_date' => today()->subDays(3), 'due_date' => today()->addDays(7), 'issued_by' => $this->admin->id]);

        $svc = app(LibraryClearanceService::class);
        $this->assertNull($svc->reportCardHold($stu->fresh()), 'off by default');

        $this->school->setSetting('report_card_withhold_library', 'true');
        $hold = $svc->reportCardHold(Student::with('school')->find($stu->id));
        $this->assertStringContainsString('1 book not returned', (string) $hold);
    }

    public function test_year_end_checklist_and_my_work_pages(): void
    {
        [$sub] = $this->subjects(1);
        $this->get(route('admin.academic.year-end'))->assertOk()
            ->assertSee('Year-end checklist')->assertSee('Next academic year created')->assertSee('Students promoted');

        $teacher = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $teacher->assignRole('subject_teacher');
        $staff = Staff::factory()->create(['school_id' => $this->school->id, 'user_id' => $teacher->id, 'class_id' => $this->class->id]);
        StaffSubject::create(['school_id' => $this->school->id, 'staff_id' => $staff->id, 'subject_id' => $sub->id, 'class_id' => $this->class->id, 'academic_year_id' => $this->year->id]);
        $this->student('Kojo Test', 'IDX700');

        $this->actingAs($teacher, 'web');
        $this->get(route('admin.my-work'))->assertOk()
            ->assertSee('Score sheets')->assertSee($sub->name)->assertSee('2 Sci A')->assertSee('0/1')
            ->assertSee("Today's register", false);
    }
}

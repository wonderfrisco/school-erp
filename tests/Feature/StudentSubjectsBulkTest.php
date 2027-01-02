<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassSubject;
use App\Models\Grade;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

/** Bulk "who takes which subject" page for one class. */
class StudentSubjectsBulkTest extends TestCase
{

    use RefreshDatabase;

    private School $school;
    private User $admin;
    private SchoolClass $class;
    private array $st = [];
    private Subject $maths, $eng, $chem, $lit, $french;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        $this->school = School::factory()->create(['is_active' => true, 'name' => 'Test SHS']);
        $this->admin = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $this->admin->assignRole('school_admin');
        $this->class = SchoolClass::factory()->create(['school_id' => $this->school->id, 'name' => '1 Arts A', 'level' => 'shs', 'level_number' => 1, 'is_active' => true]);
        $this->actingAs($this->admin, 'web');
        request()->attributes->set('current_school', $this->school);

        $mk = fn ($name, $code) => Subject::factory()->create(['school_id' => $this->school->id, 'name' => $name, 'code' => $code]);
        $this->maths  = $mk('Mathematics', 'MATH');
        $this->eng    = $mk('English', 'ENG');
        $this->chem   = $mk('Chemistry', 'CHEM');
        $this->lit    = $mk('Literature', 'LIT');
        $this->french = $mk('French', 'FRE');
        foreach ([[$this->maths, 'core', null], [$this->eng, 'core', null], [$this->chem, 'elective_mandatory', null],
                  [$this->lit, 'elective_group', 'A'], [$this->french, 'elective_group', 'A']] as $i => [$s, $type, $g]) {
            ClassSubject::create(['class_id' => $this->class->id, 'subject_id' => $s->id, 'subject_type' => $type, 'elective_group' => $g, 'sort_order' => $i]);
        }
        foreach (['0240000001', '0240000002', '0240000003'] as $i => $idx) {
            $this->st[] = Student::factory()->create(['school_id' => $this->school->id, 'is_active' => true, 'class_id' => $this->class->id, 'full_name' => "Student {$i}", 'index_number' => $idx]);
        }
    }

    private function takes(Student $s): array
    {
        return DB::table('student_subjects')->where('student_id', $s->id)->orderBy('subject_id')->pluck('subject_id')->map(fn ($v) => (int) $v)->all();
    }

    private function url(string $suffix = ''): string
    {
        return route('admin.academic.classes.student-subjects' . $suffix, $this->class);
    }

    public function test_page_loads_and_fill_required_adds_core_and_required_only(): void
    {
        $this->get($this->url())->assertOk()->assertSee('Student subjects')->assertSee('Literature');

        $this->post($this->url('.fill'))->assertRedirect();
        foreach ($this->st as $s) {
            $this->assertSame([$this->maths->id, $this->eng->id, $this->chem->id], $this->takes($s));
        }
        $row = DB::table('student_subjects')->where('student_id', $this->st[0]->id)->where('subject_id', $this->chem->id)->first();
        $this->assertSame('elective_mandatory', $row->subject_type);
        $this->assertSame($this->class->id, (int) $row->class_id);

        // Running again adds nothing.
        $this->post($this->url('.fill'))->assertSessionHas('success', fn ($m) => str_contains($m, 'already has'));
    }

    public function test_save_assigns_choice_one_per_group_and_keeps_core(): void
    {
        $this->post($this->url('.fill'));
        [$a, $b] = $this->st;

        $res = $this->postJson($this->url('.save'), ['changes' => [
            ['student_id' => $a->id, 'subject_id' => $this->lit->id, 'on' => true],
            ['student_id' => $b->id, 'subject_id' => $this->french->id, 'on' => true],
            // core can't be removed here
            ['student_id' => $a->id, 'subject_id' => $this->maths->id, 'on' => false],
        ]])->assertOk()->assertJson(['added' => 2, 'removed' => 0]);
        $this->assertArrayHasKey((string) $a->id, $res->json('assignments'));

        $this->assertContains($this->lit->id, $this->takes($a));
        $this->assertContains($this->maths->id, $this->takes($a));

        // Switching A to French drops Literature (same choice group).
        $this->postJson($this->url('.save'), ['changes' => [
            ['student_id' => $a->id, 'subject_id' => $this->french->id, 'on' => true],
        ]])->assertOk()->assertJson(['added' => 1, 'removed' => 1]);
        $this->assertContains($this->french->id, $this->takes($a));
        $this->assertNotContains($this->lit->id, $this->takes($a));

        $row = DB::table('student_subjects')->where('student_id', $a->id)->where('subject_id', $this->french->id)->first();
        $this->assertSame('A', $row->elective_group);
    }

    public function test_save_ignores_students_and_subjects_outside_the_class(): void
    {
        $other = SchoolClass::factory()->create(['school_id' => $this->school->id, 'name' => '1 Sci B', 'level' => 'shs', 'level_number' => 1]);
        $outsider = Student::factory()->create(['school_id' => $this->school->id, 'is_active' => true, 'class_id' => $other->id, 'index_number' => '0240000099']);
        $notOffered = Subject::factory()->create(['school_id' => $this->school->id]);

        $this->postJson($this->url('.save'), ['changes' => [
            ['student_id' => $outsider->id, 'subject_id' => $this->lit->id, 'on' => true],
            ['student_id' => $this->st[0]->id, 'subject_id' => $notOffered->id, 'on' => true],
        ]])->assertOk()->assertJson(['added' => 0, 'skipped' => 2]);

        $this->assertSame([], $this->takes($outsider));
        $this->assertSame([], $this->takes($this->st[0]));
    }

    public function test_removing_a_graded_subject_needs_confirmation_and_keeps_grades(): void
    {
        $a = $this->st[0];
        $this->postJson($this->url('.save'), ['changes' => [['student_id' => $a->id, 'subject_id' => $this->lit->id, 'on' => true]]])->assertOk();

        $year = AcademicYear::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $term = Term::factory()->create(['school_id' => $this->school->id, 'academic_year_id' => $year->id]);
        Grade::create(['school_id' => $this->school->id, 'student_id' => $a->id, 'subject_id' => $this->lit->id, 'class_id' => $this->class->id,
            'term_id' => $term->id, 'academic_year_id' => $year->id, 'class_score' => 20, 'exam_score' => 40, 'grade' => 'C6', 'remark' => 'Credit', 'entered_by' => $this->admin->id]);

        $off = ['changes' => [['student_id' => $a->id, 'subject_id' => $this->lit->id, 'on' => false]]];
        $this->postJson($this->url('.save'), $off)->assertStatus(409)->assertJson(['needs_confirm' => true]);
        $this->assertContains($this->lit->id, $this->takes($a));

        $this->postJson($this->url('.save'), $off + ['confirm_graded' => true])->assertOk()->assertJson(['removed' => 1]);
        $this->assertNotContains($this->lit->id, $this->takes($a));
        $this->assertSame(1, Grade::where('student_id', $a->id)->count(), 'grades are kept');
    }

    public function test_excel_round_trip(): void
    {
        $this->post($this->url('.fill'));
        $this->get($this->url('.template'))->assertOk();

        [$a, $b, $c] = $this->st;
        $rows = [
            ['Test SHS — 1 Arts A — student subjects'],
            ['Put 1 under each subject…'],
            ['', '', '', 'Core', 'Core', 'Required', 'Choice group A', 'Choice group A'],
            ['S/N', 'Index No.', 'Name', 'Mathematics (MATH)', 'English (ENG)', 'Chemistry (CHEM)', 'Literature (LIT)', 'FRE'],
            [1, '0240000001', 'Student 0', 1, 1, 1, 1, ''],
            [2, '0240000002', 'Student 1', 1, '', 1, '', 'x'],
            [3, '0240000003', 'Student 2', 1, 1, 1, '', ''],
            [4, '0249999999', 'Not here', 1, 1, 1, 1, ''],
        ];
        $path = tempnam(sys_get_temp_dir(), 'ss') . '.csv';
        $fh = fopen($path, 'w');
        foreach ($rows as $r) fputcsv($fh, $r);
        fclose($fh);

        $this->post($this->url('.import'), ['file' => new UploadedFile($path, 'subjects.csv', 'text/csv', null, true)])
            ->assertRedirect()
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'Added 2') && str_contains($m, '0249999999'));

        $this->assertContains($this->lit->id, $this->takes($a));
        $this->assertContains($this->french->id, $this->takes($b));
        $this->assertContains($this->eng->id, $this->takes($b), 'blank under a core subject does not remove it');
        $this->assertNotContains($this->lit->id, $this->takes($c));
        @unlink($path);
    }

    public function test_grade_sheet_lists_only_ticked_students_and_links_here(): void
    {
        $year = AcademicYear::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $term = Term::factory()->create(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'is_active' => true]);
        foreach ($this->st as $s) $s->update(['academic_year_id' => $year->id]);
        $q = ['academic_year_id' => $year->id, 'term_id' => $term->id, 'class_id' => $this->class->id, 'subject_id' => $this->lit->id];

        // Nobody has Literature yet: fallback shows everyone, with a link here.
        $this->get(route('admin.grades.entry', $q))->assertOk()
            ->assertSee(route('admin.academic.classes.student-subjects', ['class' => $this->class, 'subject' => $this->lit->id]), false)
            ->assertDontSee('subjects:reconcile-all');

        $this->postJson($this->url('.save'), ['changes' => [['student_id' => $this->st[0]->id, 'subject_id' => $this->lit->id, 'on' => true]]])->assertOk();

        $this->get(route('admin.grades.entry', $q))->assertOk()
            ->assertSee('Student 0')->assertDontSee('Student 1')->assertDontSee('Student 2');
    }

    public function test_teacher_without_manage_classes_is_refused(): void
    {
        $teacher = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $teacher->assignRole('subject_teacher');
        $this->actingAs($teacher, 'web');
        $this->get($this->url())->assertForbidden();
        $this->postJson($this->url('.save'), ['changes' => [['student_id' => $this->st[0]->id, 'subject_id' => $this->lit->id, 'on' => true]]])->assertForbidden();
    }
}

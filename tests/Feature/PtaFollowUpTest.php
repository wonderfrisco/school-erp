<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Guardian;
use App\Models\PtaDue;
use App\Models\PtaMeeting;
use App\Models\PtaMeetingAttendance;
use App\Models\PtaMember;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Parents who keep owing or keep missing meetings: list, CSV and printed letters. */
class PtaFollowUpTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        $this->school = School::factory()->create(['is_active' => true, 'name' => 'Test SHS']);
        $this->admin = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $this->admin->assignRole('school_admin');
    }

    private function parent(string $name, string $phone): PtaMember
    {
        $class = SchoolClass::firstWhere('name', '1 Sci A') ?? SchoolClass::factory()->create(['school_id' => $this->school->id, 'name' => '1 Sci A', 'level_number' => 1, 'is_active' => true]);
        $u = User::factory()->create(['school_id' => $this->school->id, 'name' => $name, 'phone' => $phone, 'role' => 'parent', 'is_active' => true]);
        $s = Student::factory()->create(['school_id' => $this->school->id, 'is_active' => true, 'class_id' => $class->id, 'full_name' => 'Child of '.$name]);
        Guardian::create(['school_id' => $this->school->id, 'student_id' => $s->id, 'user_id' => $u->id, 'name' => $name, 'phone_number' => $phone, 'relationship' => 'father', 'priority' => 'primary']);

        return PtaMember::create(['school_id' => $this->school->id, 'user_id' => $u->id, 'status' => 'active', 'role' => 'member', 'joined_at' => now()]);
    }

    public function test_parents_owing_across_terms_list_export_and_letters(): void
    {
        $year = AcademicYear::factory()->create(['school_id' => $this->school->id]);
        $t1 = Term::factory()->create(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'name' => 'Term 1', 'is_active' => false]);
        $t2 = Term::factory()->create(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'name' => 'Term 2', 'is_active' => true]);
        $long = $this->parent('Long Owing', '0240000041');
        $once = $this->parent('Owes Once', '0240000042');
        $paid = $this->parent('All Paid', '0240000043');
        $bill = fn ($m, $t, $amt, $p = 0) => PtaDue::create(['school_id' => $this->school->id, 'member_id' => $m->id, 'term_id' => $t->id, 'amount' => $amt,
            'paid_amount' => $p, 'status' => $p >= $amt ? 'paid' : ($p ? 'partial' : 'unpaid')]);
        $bill($long, $t1, 200); $bill($long, $t2, 300, 100);
        $bill($once, $t2, 300);
        $bill($paid, $t1, 200, 200); $bill($paid, $t2, 300, 300);

        $this->actingAs($this->admin, 'web');
        $this->get(route('admin.pta.follow-ups'))->assertOk()->assertSee('Long Owing')->assertSee('GHS 400')->assertDontSee('Owes Once')->assertDontSee('All Paid');
        $this->get(route('admin.pta.follow-ups', ['terms' => 1]))->assertSee('Owes Once')->assertDontSee('All Paid');
        $this->get(route('admin.pta.follow-ups', ['terms' => 1, 'min_owed' => 350]))->assertSee('Long Owing')->assertDontSee('Owes Once');
        $this->assertStringContainsString('Long Owing', $this->get(route('admin.pta.follow-ups.export'))->streamedContent());

        $this->post(route('admin.pta.follow-ups.letters'), ['list' => 'owing', 'terms' => 1, 'ids' => [$long->id], 'note' => 'See the treasurer about a plan.', 'signed' => 'PTA Treasurer'])
            ->assertOk()->assertSee('PTA dues outstanding')->assertSee('Long Owing')->assertSee('GHS 400.00')->assertSee('Term 1 (earlier term)', false)
            ->assertSee('See the treasurer about a plan.')->assertDontSee('Owes Once');
    }

    public function test_parents_missing_meetings_excused_dont_count(): void
    {
        $often = $this->parent('Often Away', '0240000044');
        $excused = $this->parent('Sent Apology', '0240000045');
        $came = $this->parent('Always Came', '0240000046');
        foreach ([1, 2, 3] as $i) {
            $m = PtaMeeting::create(['school_id' => $this->school->id, 'title' => 'Meeting '.$i, 'type' => 'general', 'meeting_date' => today()->subWeeks($i), 'start_time' => '10:00', 'venue' => 'Hall', 'status' => 'completed']);
            PtaMeetingAttendance::create(['meeting_id' => $m->id, 'member_id' => $often->id, 'attended' => false]);
            PtaMeetingAttendance::create(['meeting_id' => $m->id, 'member_id' => $excused->id, 'attended' => false, 'excused_at' => $i > 1 ? now() : null, 'excused_reason' => $i > 1 ? 'Travel' : null]);
            PtaMeetingAttendance::create(['meeting_id' => $m->id, 'member_id' => $came->id, 'attended' => true]);
        }
        PtaMeeting::create(['school_id' => $this->school->id, 'title' => 'Next general meeting', 'type' => 'general', 'meeting_date' => today()->addWeek(), 'start_time' => '10:00', 'venue' => 'Hall', 'status' => 'scheduled']);

        $this->actingAs($this->admin, 'web');
        $this->get(route('admin.pta.follow-ups', ['list' => 'absent']))->assertOk()->assertSee('Often Away')->assertDontSee('Sent Apology')->assertDontSee('Always Came');
        $this->post(route('admin.pta.follow-ups.letters'), ['list' => 'absent'])
            ->assertOk()->assertSee('PTA meeting attendance')->assertSee('3 of the last 3')->assertSee('Next general meeting')->assertSee('PTA Secretary');
    }
}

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
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Fines for PTA meetings: set in PTA settings, charged from a completed meeting, waived in Finance. */
class PtaMeetingFinesTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    private SchoolClass $f1;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        $this->school = School::factory()->create(['is_active' => true]);
        $this->admin = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $this->admin->assignRole('school_admin');
        $this->f1 = SchoolClass::factory()->create(['school_id' => $this->school->id, 'name' => '1 Sci A', 'level_number' => 1, 'is_active' => true]);
        $year = AcademicYear::factory()->create(['school_id' => $this->school->id]);
        Term::factory()->create(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'name' => 'Term 1', 'is_active' => true]);
        $this->mock(SmsService::class, fn ($m) => $m->shouldReceive('send')->andReturn(true));
    }

    private function parent(string $name, string $phone): PtaMember
    {
        $u = User::factory()->create(['school_id' => $this->school->id, 'name' => $name, 'phone' => $phone, 'role' => 'parent', 'is_active' => true]);
        $s = Student::factory()->create(['school_id' => $this->school->id, 'is_active' => true, 'class_id' => $this->f1->id]);
        Guardian::create(['school_id' => $this->school->id, 'student_id' => $s->id, 'user_id' => $u->id, 'name' => $name,
            'phone_number' => $phone, 'relationship' => 'father', 'priority' => 'primary']);

        return PtaMember::create(['school_id' => $this->school->id, 'user_id' => $u->id, 'status' => 'active', 'role' => 'member', 'joined_at' => now()]);
    }

    private function settings(array $fines): void
    {
        $this->actingAs($this->admin)->put(route('admin.pta.settings.save'), $fines + [
            'quorum_percent' => 50, 'quorum_base' => 'invited',
        ])->assertSessionHasNoErrors();
    }

    public function test_absent_and_late_parents_are_fined_once_and_fines_can_be_waived(): void
    {
        $onTime = $this->parent('On Time', '0240000001');
        $late = $this->parent('Came Late', '0240000002');
        $away = $this->parent('Stayed Away', '0240000003');
        $sorry = $this->parent('Sent Apology', '0240000004');

        $this->settings(['fine_absent' => 50, 'fine_late' => 20, 'late_after' => 30, 'fine_types' => ['general'], 'fine_excuse' => '1']);
        $this->get(route('admin.pta.settings'))->assertSee('Meeting fines')->assertSee('1 hour');
        $this->assertSame(30, $this->school->fresh()->ptaLateAfter());

        $this->post(route('admin.pta.meetings.store'), [
            'title' => 'Term 1 PTA', 'type' => 'general', 'meeting_date' => today()->toDateString(), 'start_time' => '10:00',
            'end_time' => '13:00', 'venue' => 'Assembly hall', 'agenda' => 'Opening prayer',
        ]);
        $m = PtaMeeting::latest('id')->firstOrFail();
        $row = fn (PtaMember $p) => PtaMeetingAttendance::where('meeting_id', $m->id)->where('member_id', $p->id);
        $row($onTime)->update(['attended' => true, 'checked_in_at' => today()->setTime(10, 20)]);   // inside the 30 minutes
        $row($late)->update(['attended' => true, 'checked_in_at' => today()->setTime(10, 45)]);
        $row($sorry)->update(['rsvp_status' => 'no']);
        $this->assertSame('10:30', $m->lateAt()->format('H:i'));

        // not before the meeting is completed
        $this->get(route('admin.pta.meetings.show', $m))->assertSee('marked completed');
        $this->post(route('admin.pta.meetings.fines', $m))->assertSessionHas('error');
        $this->assertSame(0, PtaDue::count());

        $m->update(['status' => 'completed']);
        $this->get(route('admin.pta.meetings.show', $m))->assertSee('Charge fines');
        $this->post(route('admin.pta.meetings.fines', $m))->assertSessionHas('success', fn ($s) => str_contains($s, 'Fined 1 absent and 1 late parents'));
        $this->assertEquals(50, PtaDue::where('member_id', $away->id)->where('fine', 'absent')->value('amount'));
        $this->assertEquals(20, PtaDue::where('member_id', $late->id)->where('fine', 'late')->value('amount'));
        $this->assertSame(0, PtaDue::whereIn('member_id', [$onTime->id, $sorry->id])->count());
        $this->assertSame('Absent fine: Term 1 PTA, '.today()->format('j M'), PtaDue::where('member_id', $away->id)->value('label'));

        // charging again fines nobody twice
        $this->post(route('admin.pta.meetings.fines', $m))->assertSessionHas('error');
        $this->assertSame(2, PtaDue::count());

        // the parent sees it; Finance lists it and can waive it
        $this->actingAs(User::find($away->user_id), 'parent_portal')->get(route('parent.pta'))->assertSee('Absent fine: Term 1 PTA');
        $this->actingAs($this->admin, 'web');
        $this->get(route('admin.pta.finance', ['bill' => 'fines', 'meeting' => $m->id]))->assertSee('Stayed Away')->assertSee('Waive');
        $this->get(route('admin.pta.finance', ['bill' => 'dues']))->assertDontSee('Stayed Away');
        $fine = PtaDue::where('member_id', $late->id)->first();
        $this->delete(route('admin.pta.dues.waive', $fine), ['reason' => 'Checked in late by mistake'])->assertSessionHas('success');
        $fine->refresh();
        $this->assertTrue($fine->isWaived());
        $this->assertEquals(0, $fine->balance());
        $this->assertEquals(20, $fine->waived_amount);
        $this->assertSame('Checked in late by mistake', $fine->waive_reason);

        // a paid fine can't be waived, and ordinary dues can't be "waived" at all
        $paid = PtaDue::where('member_id', $away->id)->first();
        $paid->update(['paid_amount' => 50, 'status' => 'paid']);
        $this->delete(route('admin.pta.dues.waive', $paid))->assertSessionHas('error');
        $dues = PtaDue::create(['school_id' => $this->school->id, 'member_id' => $onTime->id, 'amount' => 300, 'status' => 'unpaid']);
        $this->delete(route('admin.pta.dues.waive', $dues))->assertSessionHas('error');
        $this->assertNotNull($dues->fresh());
    }

    public function test_no_fines_without_settings_other_meeting_types_or_attendance(): void
    {
        $a = $this->parent('Parent A', '0240000011');
        $this->parent('Parent B', '0240000012');
        $this->actingAs($this->admin)->post(route('admin.pta.meetings.store'), [
            'title' => 'Executive', 'type' => 'executive', 'meeting_date' => today()->toDateString(), 'start_time' => '10:00',
            'end_time' => '12:00', 'venue' => 'Staff room', 'agenda' => 'Budget',
            'audience' => ['mode' => 'all'],
        ]);
        $m = PtaMeeting::latest('id')->firstOrFail();
        $m->update(['status' => 'completed']);
        $fines = app(\App\Services\PtaFineService::class);

        $this->assertStringContainsString('No fines are set', $fines->plan($m)['reason']);
        $this->settings(['fine_absent' => 50, 'fine_late' => 0, 'late_after' => 60, 'fine_types' => ['general']]);
        $this->assertStringContainsString('Executive meetings are not fined', $fines->plan($m->fresh())['reason']);

        $m->update(['type' => 'general']);
        $this->assertStringContainsString('Nobody was checked in', $fines->plan($m->fresh())['reason']);
        $this->post(route('admin.pta.meetings.fines', $m))->assertSessionHas('error');
        $this->assertSame(0, PtaDue::count());

        PtaMeetingAttendance::where('meeting_id', $m->id)->where('member_id', $a->id)->update(['attended' => true, 'checked_in_at' => today()->setTime(11, 30)]);
        $plan = $fines->plan($m->fresh());
        $this->assertCount(1, $plan['absent']);
        $this->assertSame([], $plan['late']);   // no late fine set, so coming at 11:30 costs nothing
    }
}

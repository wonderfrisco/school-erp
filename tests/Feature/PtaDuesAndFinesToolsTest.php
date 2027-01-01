<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Guardian;
use App\Models\House;
use App\Models\PtaDue;
use App\Models\PtaMeeting;
use App\Models\PtaMeetingAttendance;
use App\Models\PtaMember;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use App\Services\PtaBillingService;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Undoing bills, who owes by group, statements, SMS receipts, arrears,
 * excusing parents from fines, fines in invitations, the fines report,
 * the late clock at the gate and a family member checking the family in.
 */
class PtaDuesAndFinesToolsTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    private SchoolClass $f1;

    private SchoolClass $f2;

    private Term $t1;

    private Term $t2;

    /** @var list<array{0: string, 1: string}> */
    private array $sms = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        $this->school = School::factory()->create(['is_active' => true, 'name' => 'Test SHS']);
        $this->admin = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $this->admin->assignRole('school_admin');
        $this->f1 = SchoolClass::factory()->create(['school_id' => $this->school->id, 'name' => '1 Sci A', 'level_number' => 1, 'is_active' => true]);
        $this->f2 = SchoolClass::factory()->create(['school_id' => $this->school->id, 'name' => '2 Arts B', 'level_number' => 2, 'is_active' => true]);
        $year = AcademicYear::factory()->create(['school_id' => $this->school->id]);
        $this->t1 = Term::factory()->create(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'name' => 'Term 1', 'is_active' => false]);
        $this->t2 = Term::factory()->create(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'name' => 'Term 2', 'is_active' => true]);
        $this->mock(SmsService::class, function ($m) {
            $m->shouldReceive('send')->andReturnUsing(function ($phone, $message) {
                $this->sms[] = [$phone, $message];

                return true;
            });
        });
    }

    private function parent(string $name, string $phone, SchoolClass $class, string $status = 'Day'): PtaMember
    {
        $u = User::factory()->create(['school_id' => $this->school->id, 'name' => $name, 'phone' => $phone, 'role' => 'parent', 'is_active' => true]);
        $s = Student::factory()->create(['school_id' => $this->school->id, 'is_active' => true, 'class_id' => $class->id, 'status' => $status, 'full_name' => 'Child of '.$name]);
        Guardian::create(['school_id' => $this->school->id, 'student_id' => $s->id, 'user_id' => $u->id, 'name' => $name,
            'phone_number' => $phone, 'relationship' => 'father', 'priority' => 'primary']);

        return PtaMember::create(['school_id' => $this->school->id, 'user_id' => $u->id, 'status' => 'active', 'role' => 'member', 'joined_at' => now()]);
    }

    private function due(PtaMember $m, float $amount, float $paid = 0, ?Term $term = null, array $extra = []): PtaDue
    {
        return PtaDue::create($extra + ['school_id' => $this->school->id, 'member_id' => $m->id, 'term_id' => ($term ?? $this->t2)->id,
            'amount' => $amount, 'paid_amount' => $paid, 'status' => $paid >= $amount ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid')]);
    }

    private function meeting(string $start = '10:00'): PtaMeeting
    {
        $this->actingAs($this->admin, 'web')->post(route('admin.pta.meetings.store'), [
            'title' => 'Term 2 PTA', 'type' => 'general', 'meeting_date' => today()->toDateString(), 'start_time' => $start,
            'end_time' => '23:00', 'venue' => 'Assembly hall', 'agenda' => 'Opening prayer',
        ]);

        return PtaMeeting::latest('id')->firstOrFail();
    }

    private function fines(array $set): void
    {
        $this->actingAs($this->admin, 'web')->put(route('admin.pta.settings.save'), $set + [
            'quorum_percent' => 50, 'quorum_base' => 'invited', 'fine_types' => ['general'], 'late_after' => 30, 'text_receipts' => '1', 'online_dues' => '1',
        ])->assertSessionHasNoErrors();
    }

    public function test_undo_a_bill_round_and_a_single_bill(): void
    {
        $a = $this->parent('Parent A', '0240000001', $this->f1);
        $b = $this->parent('Parent B', '0240000002', $this->f1);
        $this->actingAs($this->admin, 'web');
        $this->post(route('admin.pta.bulk-dues.generate'), ['amount' => 100, 'label' => 'Wrong levy'])->assertSessionHas('success');
        $batch = PtaDue::value('batch_id');
        PtaDue::where('member_id', $a->id)->update(['paid_amount' => 40, 'status' => 'partial']);

        $this->get(route('admin.pta.bulk-dues'))->assertSee('Cancel bill');
        $this->delete(route('admin.pta.bulk-dues.cancel', $batch))->assertSessionHas('success', fn ($m) => str_contains($m, 'Cancelled 1 unpaid bill') && str_contains($m, '1 with a payment stay'));
        $this->assertSame([$a->id], PtaDue::pluck('member_id')->all());

        $single = $this->due($b, 50);
        $this->delete(route('admin.pta.dues.cancel', $single))->assertSessionHas('success');
        $this->assertNull(PtaDue::find($single->id));
        $this->delete(route('admin.pta.dues.cancel', PtaDue::where('member_id', $a->id)->first()))->assertSessionHas('error');
    }

    public function test_who_owes_by_group_statement_arrears_and_reminder(): void
    {
        $day = $this->parent('Day Parent', '0240000011', $this->f1, 'Day');
        $board = $this->parent('Boarding Parent', '0240000012', $this->f2, 'Boarding');
        $this->due($day, 300, 300);
        $this->due($board, 300, 100);
        $this->due($board, 200, 0, $this->t1);                                    // arrears
        $this->due($board, 50, 0, null, ['fine' => 'absent', 'label' => 'Absent fine: PTA, 1 Jan']);

        $r = app(PtaBillingService::class)->collections($this->school->id, 'board');
        $rows = collect($r['rows'])->keyBy('name');
        $this->assertEquals(300, $rows['Day']['paid']);
        $this->assertEquals(0, $rows['Day']['owed']);
        $this->assertEquals(450, $rows['Boarding']['owed']);
        $this->assertEquals(200, $rows['Boarding']['arrears']);
        $this->assertSame(1, $r['total']['owing']);
        $this->assertEquals(50, collect(app(PtaBillingService::class)->collections($this->school->id, 'form', 'fines')['rows'])->firstWhere('name', 'Form 2')['owed']);

        $this->actingAs($this->admin, 'web');
        $this->get(route('admin.pta.collections', ['by' => 'form']))->assertOk()->assertSee('Form 1')->assertSee('Form 2');
        $this->assertStringContainsString('Boarding', $this->get(route('admin.pta.collections.export', ['by' => 'board']))->streamedContent());
        $this->get(route('admin.pta.finance', ['bill' => 'arrears']))->assertSee('Boarding Parent')->assertDontSee('Day Parent')->assertSee('Arrears');
        $this->get(route('admin.pta.members.statement', $board))->assertOk()->assertSee('Statement of PTA dues')->assertSee('Term 1')->assertSee('GHS 450.00');

        // one reminder per parent, with the whole balance
        $this->assertSame(1, app(PtaBillingService::class)->sendReminders($this->school->id, $this->school));
        $this->assertCount(1, $this->sms);
        $this->assertStringContainsString('Your PTA balance is GHS 450.00 (incl. GHS 200.00 from earlier terms, GHS 50.00 meeting fines)', $this->sms[0][1]);
        $this->assertSame(0, PtaDue::where('member_id', $board->id)->where('reminder_sent', false)->count());
        $this->assertSame(0, app(PtaBillingService::class)->sendReminders($this->school->id, $this->school));
    }

    public function test_sms_receipt_when_a_payment_is_recorded(): void
    {
        $p = $this->parent('Ama Payer', '0240000021', $this->f1);
        $due = $this->due($p, 300);
        $this->fines(['text_receipts' => '1']);

        $this->post(route('admin.pta.dues.pay', $due), ['amount' => 100])->assertSessionHas('success', fn ($m) => str_contains($m, 'receipt'));
        $this->assertCount(1, $this->sms);
        $this->assertSame('0240000021', $this->sms[0][0]);
        $this->assertMatchesRegularExpression('/^Test SHS PTA: GHS 100\.00 received from Ama Payer, receipt PTAR-\d{4}-\d{6}\. Balance GHS 200\.00\./', $this->sms[0][1]);

        $this->fines(['text_receipts' => '0']);
        $this->post(route('admin.pta.dues.pay', $due), ['amount' => 50]);
        $this->assertCount(1, $this->sms);
        $this->assertEquals(150, $due->fresh()->paid_amount);
    }

    public function test_excusing_parents_fines_in_invitations_report_and_late_clock(): void
    {
        $this->fines(['fine_absent' => 50, 'fine_late' => 20, 'fine_notice' => '1']);
        $sick = $this->parent('Sick Parent', '0240000031', $this->f1);
        $away = $this->parent('Away Parent', '0240000032', $this->f1);
        $late = $this->parent('Late Parent', '0240000033', $this->f1);
        $here = $this->parent('Here Parent', '0240000034', $this->f1);
        $m = $this->meeting();
        $row = fn (PtaMember $p) => PtaMeetingAttendance::where('meeting_id', $m->id)->where('member_id', $p->id)->firstOrFail();

        // parents are told before the meeting
        $this->assertSame('Fines: absent GHS 50, late (after 10:30) GHS 20.', app(\App\Services\PtaFineService::class)->notice($m));
        $this->get(route('pta.invite', $row($here)->token))->assertSee('Fines: absent GHS 50, late (after 10:30) GHS 20.');
        app(\App\Services\PtaService::class)->sendMeetingReminder($m, $this->school);
        $this->assertStringContainsString('Fines: absent GHS 50', $this->sms[0][1]);
        $this->sms = [];

        // the gate shows the late time
        $this->get(route('admin.pta.meetings.checkin', $m))->assertOk()->assertSee('LATE', false)->assertSee('10:30');

        $row($here)->update(['attended' => true, 'checked_in_at' => today()->setTime(10, 5)]);
        $row($late)->update(['attended' => true, 'checked_in_at' => today()->setTime(11, 0)]);
        $m->update(['status' => 'completed']);

        // excuse before charging: no fine
        $this->postJson(route('admin.pta.meetings.fines.excuse', [$m, $row($sick)]), ['reason' => 'Hospital'])->assertOk();
        $roster = collect($this->getJson(route('admin.pta.meetings.fines.roster', $m))->json('rows'))->keyBy('name');
        $this->assertSame('Hospital', $roster['Sick Parent']['excused']);
        $this->assertSame('late', $roster['Late Parent']['kind']);
        $this->assertArrayNotHasKey('Here Parent', $roster->all());

        $this->post(route('admin.pta.meetings.fines', $m))->assertSessionHas('success');
        $this->assertNull(PtaDue::where('member_id', $sick->id)->first());
        $this->assertSame(2, PtaDue::fines()->count());

        // excuse after charging: the unpaid fine is waived and kept on record
        $this->postJson(route('admin.pta.meetings.fines.excuse', [$m, $row($away)]), ['reason' => 'Travelled'])->assertOk();
        $fine = PtaDue::where('member_id', $away->id)->first();
        $this->assertTrue($fine->isWaived());
        $this->assertSame('Excused: Travelled', $fine->waive_reason);

        // report
        $this->get(route('admin.pta.fines.report'))->assertOk()->assertSee('Term 2 PTA')->assertSee('GHS 70')->assertSee('GHS 50');
        $this->assertStringContainsString('Term 2 PTA', $this->get(route('admin.pta.fines.report.export'))->streamedContent());

        // undo the round: the unpaid late fine goes, the waived one stays on record
        $this->delete(route('admin.pta.meetings.fines.cancel', $m))->assertSessionHas('success');
        $this->assertSame([$away->id], PtaDue::fines()->pluck('member_id')->all());
    }

    public function test_another_guardian_checks_the_family_in_at_the_venue(): void
    {
        $dad = $this->parent('Kofi Dad', '0240000041', $this->f1);
        $student = Guardian::where('user_id', $dad->user_id)->value('student_id');
        Guardian::create(['school_id' => $this->school->id, 'student_id' => $student, 'name' => 'Efua Mum',
            'phone_number' => '0240000042', 'relationship' => 'mother', 'priority' => 'secondary']);
        $m = $this->meeting(now()->subMinutes(10)->format('H:i'));
        $venue = $m->ensureCheckinToken();
        auth()->logout();

        $this->get(route('pta.venue', $venue))->assertOk();
        $this->post(route('pta.venue.send', $venue), ['phone' => '024 000 0042'])->assertSessionHas('success');
        $this->assertCount(1, $this->sms);
        $this->assertStringEndsWith('240000042', $this->sms[0][0]);
        preg_match('/\b(\d{6})\b/', $this->sms[0][1], $code);
        $a = PtaMeetingAttendance::where('meeting_id', $m->id)->where('member_id', $dad->id)->firstOrFail();
        $this->post(route('pta.venue.verify', $venue), ['code' => $code[1]])->assertRedirect(route('pta.invite', $a->token));
        $a->refresh();
        $this->assertTrue($a->attended);
        $this->assertSame('Efua Mum', $a->checked_in_name);
    }
}

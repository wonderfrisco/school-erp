<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Guardian;
use App\Models\PtaDue;
use App\Models\PtaDuePayment;
use App\Models\PtaInstalmentPlan;
use App\Models\PtaMember;
use App\Models\PtaMoneyLog;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use App\Services\PtaInstalmentService;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Office payments with numbered receipts, reversing a mistake, the money
 * log, the treasurer role, instalment plans and the parent's payments.
 */
class PtaPaymentLedgerTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    private Term $term;

    /** @var list<array{0: string, 1: string}> */
    private array $sms = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        $this->school = School::factory()->create(['is_active' => true, 'name' => 'Test SHS']);
        $this->admin = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true, 'name' => 'Office Admin']);
        $this->admin->assignRole('school_admin');
        $year = AcademicYear::factory()->create(['school_id' => $this->school->id]);
        $this->term = Term::factory()->create(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'name' => 'Term 2', 'is_active' => true]);
        $this->mock(SmsService::class, function ($m) {
            $m->shouldReceive('send')->andReturnUsing(function ($phone, $message) {
                $this->sms[] = [$phone, $message];

                return true;
            });
        });
    }

    private function parent(string $name, string $phone): PtaMember
    {
        $class = SchoolClass::factory()->create(['school_id' => $this->school->id, 'level_number' => 1, 'is_active' => true]);
        $u = User::factory()->create(['school_id' => $this->school->id, 'name' => $name, 'phone' => $phone, 'role' => 'parent', 'is_active' => true]);
        $s = Student::factory()->create(['school_id' => $this->school->id, 'is_active' => true, 'class_id' => $class->id, 'admission_status' => 'admitted']);
        Guardian::create(['school_id' => $this->school->id, 'student_id' => $s->id, 'user_id' => $u->id, 'name' => $name,
            'phone_number' => $phone, 'relationship' => 'mother', 'priority' => 'primary']);

        return PtaMember::create(['school_id' => $this->school->id, 'user_id' => $u->id, 'status' => 'active', 'role' => 'member', 'joined_at' => now()]);
    }

    private function due(PtaMember $m, float $amount, array $extra = []): PtaDue
    {
        return PtaDue::create($extra + ['school_id' => $this->school->id, 'member_id' => $m->id, 'term_id' => $this->term->id,
            'amount' => $amount, 'paid_amount' => 0, 'status' => 'unpaid']);
    }

    public function test_office_payment_gets_a_receipt_spreads_over_bills_and_can_be_reversed(): void
    {
        $p = $this->parent('Parent One', '0240000031');
        $old = $this->due($p, 200);
        $new = $this->due($p, 300);
        $this->actingAs($this->admin, 'web');

        // paid on the newer bill first, the rest on the older one
        $this->post(route('admin.pta.dues.pay', $new), ['amount' => 400, 'method' => 'momo', 'note' => 'MoMo ref 991'])
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'receipt PTAR-'))->assertSessionHas('pta_receipt');
        $pay = PtaDuePayment::firstOrFail();
        $this->assertSame(['office', 'momo', 'success', $this->admin->id], [$pay->gateway, $pay->method, $pay->status, (int) $pay->recorded_by]);
        $this->assertEquals([300, 'paid'], [$new->fresh()->paid_amount, $new->fresh()->status]);
        $this->assertEquals([100, 'partial'], [$old->fresh()->paid_amount, $old->fresh()->status]);
        $this->assertSame(2, $pay->allocations()->count());
        $this->assertStringContainsString('receipt '.$pay->receipt_number, $this->sms[0][1]);

        // more than owed in total is refused
        $this->post(route('admin.pta.dues.pay', $old), ['amount' => 150])->assertSessionHasErrors('amount');

        $this->get(route('admin.pta.payments.receipt', $pay))->assertOk()->assertSee($pay->receipt_number)->assertSee('Mobile money')
            ->assertSee('MoMo ref 991')->assertSee('Office Admin')->assertSee('GHS 100.00 still owed');
        $this->get(route('admin.pta.payments'))->assertOk()->assertSee($pay->receipt_number)->assertSee('Reverse');
        $this->get(route('admin.pta.finance'))->assertOk()->assertSee($pay->receipt_number)->assertSee('Money log');

        $this->post(route('admin.pta.payments.reverse', $pay), ['reason' => 'Wrong parent'])->assertSessionHas('success');
        $this->assertEquals([0, 'unpaid'], [$new->fresh()->paid_amount, $new->fresh()->status]);
        $this->assertEquals([0, 'unpaid'], [$old->fresh()->paid_amount, $old->fresh()->status]);
        $this->assertSame('reversed', $pay->fresh()->status);
        $this->get(route('admin.pta.payments.receipt', $pay))->assertSee('REVERSED')->assertSee('Wrong parent');
        $this->post(route('admin.pta.payments.reverse', $pay), ['reason' => 'again'])->assertForbidden();

        // every step is in the money log
        $this->assertSame(['payment', 'payment_reversed'], PtaMoneyLog::orderBy('id')->pluck('action')->all());
        $this->get(route('admin.pta.money-log'))->assertOk()->assertSee('Payment reversed')->assertSee('Wrong parent');
        $this->assertStringContainsString('Payment taken', $this->get(route('admin.pta.money-log.export'))->streamedContent());
    }

    public function test_a_waived_bill_blocks_reversal_and_logs_bills_and_waivers(): void
    {
        $p = $this->parent('Parent Two', '0240000032');
        $fine = $this->due($p, 50, ['fine' => 'late', 'label' => 'Late fine']);
        $this->actingAs($this->admin, 'web');
        $this->post(route('admin.pta.dues.pay', $fine), ['amount' => 20]);
        $fine->fresh()->waive($this->admin->id, 'Hardship');
        $pay = PtaDuePayment::firstOrFail();
        $this->post(route('admin.pta.payments.reverse', $pay), ['reason' => 'x'])->assertSessionHasErrors('reason');
        $this->assertSame('success', $pay->fresh()->status);

        $this->post(route('admin.pta.dues.store'), ['member_id' => $p->id, 'amount' => 100, 'paid_amount' => 40])->assertSessionHas('pta_receipt');
        $this->assertSame(['payment', 'waived', 'bill_single', 'payment'], PtaMoneyLog::orderBy('id')->pluck('action')->all());
        $this->assertEquals(40, PtaDue::latest('id')->first()->paid_amount);
    }

    public function test_treasurer_takes_payments_and_reverses_only_their_own_of_today(): void
    {
        $p = $this->parent('Parent Three', '0240000033');
        $due = $this->due($p, 300);
        $t = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $t->assignRole('pta_treasurer');
        $viewer = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $viewer->assignRole('assistant_headmaster');

        $this->actingAs($viewer, 'web')->post(route('admin.pta.dues.pay', $due), ['amount' => 10])->assertForbidden();
        $this->get(route('admin.pta.money-log'))->assertForbidden();

        $this->actingAs($t, 'web')->get(route('admin.pta.finance'))->assertOk()->assertSee('Record');
        $this->post(route('admin.pta.dues.pay', $due), ['amount' => 100, 'method' => 'cash'])->assertSessionHas('success');
        $mine = PtaDuePayment::latest('id')->first();
        $this->get(route('admin.pta.money-log'))->assertOk();
        $this->post(route('admin.pta.dues.store'), ['member_id' => $p->id, 'amount' => 5])->assertForbidden();

        $this->actingAs($this->admin, 'web')->post(route('admin.pta.dues.pay', $due), ['amount' => 50]);
        $theirs = PtaDuePayment::latest('id')->first();
        $this->actingAs($t, 'web')->post(route('admin.pta.payments.reverse', $theirs), ['reason' => 'x'])->assertForbidden();
        $mine->update(['paid_at' => now()->subDay()]);
        $this->post(route('admin.pta.payments.reverse', $mine), ['reason' => 'x'])->assertForbidden();
        $mine->update(['paid_at' => now()]);
        $this->post(route('admin.pta.payments.reverse', $mine), ['reason' => 'Typed 100, was 10'])->assertSessionHas('success');
        $this->assertEquals(50, $due->fresh()->paid_amount);
    }

    public function test_instalment_plan_progress_reminders_and_parent_portal(): void
    {
        $p = $this->parent('Parent Four', '0240000034');
        $due = $this->due($p, 300);
        $this->actingAs($this->admin, 'web');
        $this->get(route('admin.pta.members.profile', $p))->assertOk()->assertSee('Split GHS 300');
        $this->post(route('admin.pta.instalments.store', $p), ['parts' => 3, 'start' => today()->addDay()->toDateString(), 'interval' => 'month', 'remind' => '1'])
            ->assertSessionHas('success');
        $plan = PtaInstalmentPlan::with('instalments')->firstOrFail();
        $this->assertSame([100.0, 100.0, 100.0], $plan->instalments->map(fn ($i) => (float) $i->amount)->all());
        $this->post(route('admin.pta.instalments.store', $p), ['parts' => 2, 'start' => today()->toDateString(), 'interval' => 'week'])->assertSessionHasErrors('parts');

        $svc = app(PtaInstalmentService::class);
        $this->post(route('admin.pta.dues.pay', $due), ['amount' => 120]);
        $prog = $svc->progress($plan->fresh('instalments'));
        $this->assertSame(['paid', 'partial', 'upcoming'], array_column($prog['parts'], 'state'));
        $this->assertEquals(80, $prog['next']['short']);
        $this->get(route('admin.pta.finance'))->assertSee('Instalment plans')->assertSee('Parent Four');

        // reminder: the first part is paid, so nothing yet; once the second is 2 days away, one text
        $this->sms = [];
        $this->assertSame(0, $svc->sendReminders());
        $plan->instalments[1]->update(['due_date' => today()->addDays(2)->toDateString()]);
        $this->assertSame(1, $svc->sendReminders());
        $this->assertStringContainsString('your instalment of GHS 80.00 is due on', $this->sms[0][1]);
        $this->assertSame(0, $svc->sendReminders());
        $this->artisan('pta:instalment-reminders')->assertSuccessful();

        // the parent sees payments, receipts, the plan and the statement
        $parent = $p->user;
        $pay = PtaDuePayment::firstOrFail();
        $this->actingAs($parent, 'parent_portal')->get(route('parent.pta'))->assertOk()
            ->assertSee('My payments')->assertSee($pay->receipt_number)->assertSee('My instalment plan');
        $this->get(route('parent.pta.receipt', $pay))->assertOk()->assertSee('Official receipt')->assertSee('GHS 120.00');
        $this->get(route('parent.pta.statement'))->assertOk()->assertSee('Statement of PTA dues')->assertSee($pay->receipt_number);
        $other = $this->parent('Parent Five', '0240000035');
        $otherPay = PtaDuePayment::create(['school_id' => $this->school->id, 'member_id' => $other->id, 'reference' => 'X-1', 'amount' => 5, 'gateway' => 'office', 'status' => 'success']);
        $this->get(route('parent.pta.receipt', $otherPay))->assertNotFound();

        $this->actingAs($this->admin, 'web')->delete(route('admin.pta.instalments.cancel', $plan))->assertSessionHas('success');
        $this->assertSame('cancelled', $plan->fresh()->status);
        $this->assertContains('plan_created', PtaMoneyLog::pluck('action')->all());
    }
}

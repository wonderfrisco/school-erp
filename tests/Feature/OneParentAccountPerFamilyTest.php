<?php

namespace Tests\Feature;

use App\Models\Guardian;
use App\Models\PtaMember;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\PtaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Only a student's first (primary) guardian may have a parent account. */
class OneParentAccountPerFamilyTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school = School::factory()->create(['is_active' => true]);
    }

    private function student(): Student
    {
        return Student::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
    }

    /** Writes the row directly, as the old code did, bypassing the model rule. */
    private function guardianRow(Student $s, string $priority, string $phone, ?int $userId = null, string $rel = null): int
    {
        return DB::table('guardians')->insertGetId([
            'school_id' => $this->school->id, 'student_id' => $s->id, 'user_id' => $userId,
            'name' => ucfirst($priority).' '.$phone, 'phone_number' => $phone,
            'relationship' => $rel ?? ($priority === 'primary' ? 'father' : 'mother'), 'priority' => $priority,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function parentUser(string $phone): User
    {
        return User::factory()->create(['school_id' => $this->school->id, 'role' => 'parent', 'phone' => $phone, 'username' => $phone]);
    }

    public function test_auto_enrol_creates_an_account_for_the_first_guardian_only(): void
    {
        $s = $this->student();
        $this->guardianRow($s, 'primary', '0244000001');
        $this->guardianRow($s, 'secondary', '0244000002');

        $result = app(PtaService::class)->autoEnrollParents($this->school->id);

        $this->assertSame(1, $result['accounts_created']);
        $this->assertSame(1, PtaMember::withoutGlobalScopes()->count());
        $this->assertNotNull(DB::table('guardians')->where('priority', 'primary')->value('user_id'));
        $this->assertNull(DB::table('guardians')->where('priority', 'secondary')->value('user_id'));
        $this->assertFalse(User::where('phone', '0244000002')->exists());
    }

    public function test_members_never_outnumber_students_and_each_child_is_billed_once(): void
    {
        // Three siblings share a first guardian; every student also has a second guardian.
        $sibs = [$this->student(), $this->student(), $this->student()];
        foreach ($sibs as $i => $s) {
            $this->guardianRow($s, 'primary', '0244300001');
            $this->guardianRow($s, 'secondary', '024430010'.$i);
        }
        $solo = $this->student();
        $this->guardianRow($solo, 'primary', '0244300002');
        $this->guardianRow($solo, 'secondary', '0244300003');

        app(PtaService::class)->autoEnrollParents($this->school->id);

        $members = PtaMember::withoutGlobalScopes()->count();
        $this->assertSame(2, $members);
        $this->assertLessThanOrEqual(Student::where('is_active', true)->count(), $members);

        $year = \App\Models\AcademicYear::factory()->create(['school_id' => $this->school->id]);
        \App\Models\Term::factory()->create(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'is_active' => true]);
        $result = app(\App\Services\PtaBillingService::class)->bill($this->school->id, 50);

        $this->assertSame(2, $result['created']);
        $this->assertEquals(200, $result['total_amount']);   // 4 children × 50
        $sibsParent = User::where('phone', '0244300001')->value('id');
        $memberId = PtaMember::withoutGlobalScopes()->where('user_id', $sibsParent)->value('id');
        $this->assertEquals(150, DB::table('pta_dues')->where('member_id', $memberId)->value('amount'));
    }

    public function test_a_second_guardian_can_never_be_linked_to_an_account(): void
    {
        $s = $this->student();
        $u = $this->parentUser('0244000003');

        $g = Guardian::create(['school_id' => $this->school->id, 'student_id' => $s->id, 'user_id' => $u->id, 'name' => 'Mum',
            'phone_number' => '0244000003', 'relationship' => 'mother', 'priority' => 'secondary']);
        $this->assertNull($g->fresh()->user_id);

        $g->update(['user_id' => $u->id]);
        $this->assertNull($g->fresh()->user_id);

        // Moving a first guardian down to second drops the link too.
        $p = Guardian::create(['school_id' => $this->school->id, 'student_id' => $s->id, 'user_id' => $u->id, 'name' => 'Dad',
            'phone_number' => '0244000004', 'relationship' => 'father', 'priority' => 'primary']);
        $this->assertSame($u->id, $p->fresh()->user_id);
        $p->update(['priority' => 'secondary', 'relationship' => 'guardian']);
        $this->assertNull($p->fresh()->user_id);
    }

    public function test_cleanup_removes_second_guardian_accounts_and_keeps_the_rest(): void
    {
        // Family A: two accounts → the second goes.
        $a = $this->student();
        $dadA = $this->parentUser('0244100001');
        $mumA = $this->parentUser('0244100002');
        $this->guardianRow($a, 'primary', '0244100001', $dadA->id);
        $this->guardianRow($a, 'secondary', '0244100002', $mumA->id);

        // Family B: the second guardian is also another child's first guardian → kept, but unlinked from B.
        $b = $this->student();
        $c = $this->student();
        $dadB = $this->parentUser('0244100003');
        $aunt = $this->parentUser('0244100004');
        $this->guardianRow($b, 'primary', '0244100003', $dadB->id);
        $bSecond = $this->guardianRow($b, 'secondary', '0244100004', $aunt->id);
        $this->guardianRow($c, 'primary', '0244100004', $aunt->id);

        // Family D: the second account already has PTA history → left alone for review.
        $d = $this->student();
        $dadD = $this->parentUser('0244100005');
        $mumD = $this->parentUser('0244100006');
        $this->guardianRow($d, 'primary', '0244100005', $dadD->id);
        $this->guardianRow($d, 'secondary', '0244100006', $mumD->id);

        foreach ([$dadA, $mumA, $dadB, $aunt, $dadD, $mumD] as $u) {
            PtaMember::create(['school_id' => $this->school->id, 'user_id' => $u->id, 'status' => 'active', 'role' => 'member', 'joined_at' => now()]);
        }
        $mumDMember = PtaMember::withoutGlobalScopes()->where('user_id', $mumD->id)->value('id');
        DB::table('pta_donations')->insert(['school_id' => $this->school->id, 'member_id' => $mumDMember, 'donor_name' => 'Mum D',
            'donor_type' => 'parent', 'amount' => 50, 'donation_date' => today(), 'created_at' => now(), 'updated_at' => now()]);

        // Dry run changes nothing.
        $this->artisan('parents:one-account-per-family')->assertSuccessful();
        $this->assertNotSoftDeleted($mumA);
        $this->assertSame(6, PtaMember::withoutGlobalScopes()->count());

        $this->artisan('parents:one-account-per-family', ['--force' => true])->assertSuccessful();

        $this->assertSoftDeleted($mumA);
        $this->assertFalse(PtaMember::withoutGlobalScopes()->where('user_id', $mumA->id)->exists());
        $this->assertNull(DB::table('guardians')->where('student_id', $a->id)->where('priority', 'secondary')->value('user_id'));

        $this->assertNotSoftDeleted($aunt);
        $this->assertNull(DB::table('guardians')->where('id', $bSecond)->value('user_id'));
        $this->assertSame($aunt->id, DB::table('guardians')->where('student_id', $c->id)->value('user_id'));

        $this->assertNotSoftDeleted($mumD);
        $this->assertSame($mumD->id, DB::table('guardians')->where('student_id', $d->id)->where('priority', 'secondary')->value('user_id'));

        foreach ([$dadA, $dadB, $dadD] as $u) {
            $this->assertNotSoftDeleted($u);
        }
        $this->assertSame(5, PtaMember::withoutGlobalScopes()->count());
    }

    public function test_a_removed_account_comes_back_if_that_person_becomes_the_first_guardian(): void
    {
        $s = $this->student();
        $mum = $this->parentUser('0244200001');
        $mum->update(['is_active' => false]);
        $mum->delete();

        $this->guardianRow($s, 'primary', '0244200001');

        $result = app(PtaService::class)->autoEnrollParents($this->school->id);

        $this->assertSame(0, $result['accounts_created']);
        $this->assertNotSoftDeleted($mum);
        $this->assertTrue((bool) $mum->fresh()->is_active);
        $this->assertSame($mum->id, DB::table('guardians')->where('student_id', $s->id)->value('user_id'));
        $this->assertTrue(PtaMember::withoutGlobalScopes()->where('user_id', $mum->id)->exists());
    }
}

<?php

namespace Tests\Feature;

use App\Models\Guardian;
use App\Models\PtaMember;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PtaAutoEnrollTest extends TestCase
{
    use RefreshDatabase;

    public function test_auto_enroll_handles_guardians_without_email_and_never_shares_a_password(): void
    {
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        $school = School::factory()->create(['is_active' => true]);
        $admin  = User::factory()->create(['school_id' => $school->id, 'is_active' => true]);
        $admin->assignRole('school_admin');

        // A staff user with no phone: must NOT be matched for a guardian with no phone.
        $staffNoPhone = User::factory()->create(['school_id' => $school->id, 'phone' => null]);

        $s1 = Student::factory()->create(['school_id' => $school->id, 'is_active' => true]);
        $s2 = Student::factory()->create(['school_id' => $school->id, 'is_active' => true]);

        $noEmail = Guardian::create(['school_id' => $school->id, 'student_id' => $s1->id, 'name' => 'Tako Kobla Joel',
            'phone_number' => '0242542781', 'email' => null, 'relationship' => 'father', 'priority' => 'primary']);
        $withEmail = Guardian::create(['school_id' => $school->id, 'student_id' => $s2->id, 'name' => 'Ama Owusu',
            'phone_number' => '', 'email' => 'ama@example.com', 'relationship' => 'mother', 'priority' => 'primary']);

        $this->actingAs($admin)->post(route('admin.pta.auto-enroll'))
            ->assertRedirect()->assertSessionHas('success');

        $u1 = User::find($noEmail->fresh()->user_id);
        $this->assertNotNull($u1);
        $this->assertStringEndsWith('@no-email.invalid', $u1->email);
        $this->assertSame('0242542781', $u1->phone);
        $this->assertFalse(\Hash::check('changeme123', $u1->password));

        $u2 = User::find($withEmail->fresh()->user_id);
        $this->assertSame('ama@example.com', $u2->email);
        $this->assertNotSame($staffNoPhone->id, $u2->id);

        $this->assertSame(2, PtaMember::where('school_id', $school->id)->count());

        // Running again is idempotent
        $this->actingAs($admin)->post(route('admin.pta.auto-enroll'))->assertRedirect();
        $this->assertSame(2, PtaMember::where('school_id', $school->id)->count());
    }

    public function test_large_backlog_is_finished_by_the_queue_without_duplicates(): void
    {
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        $school = School::factory()->create(['is_active' => true]);
        $admin  = User::factory()->create(['school_id' => $school->id, 'is_active' => true]);
        $admin->assignRole('school_admin');

        // 40 guardians, two pairs sharing a phone (siblings with the same parent), one with no contact at all
        foreach (range(1, 40) as $i) {
            $st = Student::factory()->create(['school_id' => $school->id, 'is_active' => true]);
            Guardian::create(['school_id' => $school->id, 'student_id' => $st->id, 'name' => "Parent $i",
                'phone_number' => $i === 40 ? '' : ($i <= 4 ? '02400000' . ($i % 2) : sprintf('0241%06d', $i)),
                'email' => null, 'relationship' => 'father', 'priority' => 'primary']);
        }

        // Zero time budget for the request → everything is left to the (sync) queue
        $svc = app(\App\Services\PtaService::class);
        $first = $svc->autoEnrollParents($school->id, microtime(true) - 1);
        $this->assertSame(39, $first['remaining']);

        \App\Jobs\AutoEnrollPtaParentsJob::dispatchSync($school->id, $first['remaining']);

        $this->assertSame(0, $svc->autoEnrollParents($school->id)['remaining']);
        $this->assertSame(37, User::where('role', 'parent')->count());           // 39 guardians, 2 shared phones
        $this->assertSame(37, PtaMember::where('school_id', $school->id)->count());
        $this->assertSame(1, Guardian::whereNull('user_id')->count());           // the no-contact one
        $this->assertFalse(\Illuminate\Support\Facades\Cache::get(\App\Jobs\AutoEnrollPtaParentsJob::statusKey($school->id))['running']);
    }
}

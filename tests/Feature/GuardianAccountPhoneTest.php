<?php

namespace Tests\Feature;

use App\Models\Guardian;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuardianAccountPhoneTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_guardian_number_reaches_the_parent_account_and_other_children(): void
    {
        $school = School::factory()->create(['is_active' => true]);
        $parent = User::factory()->create(['school_id' => $school->id, 'role' => 'parent', 'phone' => '0240000001']);
        $kids = Student::factory()->count(2)->create(['school_id' => $school->id]);
        [$g1, $g2] = $kids->map(fn ($s) => Guardian::create(['school_id' => $school->id, 'student_id' => $s->id, 'user_id' => $parent->id,
            'name' => 'Test Parent', 'phone_number' => '0240000001', 'relationship' => 'father', 'priority' => 'primary']))->all();

        // the admission form saves the primary guardian with updateOrCreate
        Guardian::updateOrCreate(['student_id' => $g1->student_id, 'priority' => 'primary'], ['phone_number' => '0540000002']);

        $this->assertSame('0540000002', $parent->fresh()->phone);
        $this->assertSame('0540000002', $g2->fresh()->phone_number);

        // other changes leave the account alone; staff accounts keep their own number
        $parent->update(['phone' => '0201111111']);
        $g1->fresh()->update(['occupation' => 'Engineer']);
        $this->assertSame('0201111111', $parent->fresh()->phone);

        $staff = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher', 'phone' => '0203333333']);
        $g1->fresh()->update(['user_id' => $staff->id, 'phone_number' => '0554444444']);
        $this->assertSame('0203333333', $staff->fresh()->phone);

        // a newly linked parent account with no number takes the guardian's
        $blank = User::factory()->create(['school_id' => $school->id, 'role' => 'parent', 'phone' => null]);
        $g1->fresh()->update(['user_id' => $blank->id]);
        $this->assertSame('0554444444', $blank->fresh()->phone);
    }
}

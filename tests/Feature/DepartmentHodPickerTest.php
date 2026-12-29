<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\School;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The department HOD field is a searchable picker that posts a user id. */
class DepartmentHodPickerTest extends TestCase
{
    use RefreshDatabase;

    public function test_picker_lists_staff_and_saves_the_chosen_hod(): void
    {
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        $school = School::factory()->create(['is_active' => true]);
        $admin = User::factory()->create(['school_id' => $school->id, 'is_active' => true]);
        $admin->assignRole('school_admin');

        $teacherUser = User::factory()->create(['school_id' => $school->id, 'name' => 'Kofi Asante']);
        Staff::factory()->create(['school_id' => $school->id, 'user_id' => $teacherUser->id, 'full_name' => 'Kofi Asante',
            'staff_number' => 'STF010', 'department' => 'Science', 'status' => 'active']);
        Staff::factory()->create(['school_id' => $school->id, 'user_id' => null, 'full_name' => 'No Account Teacher', 'status' => 'active']);

        $this->actingAs($admin);
        $html = $this->get(route('admin.departments.index'))->assertOk()
            ->assertSee('staffPicker(', false)
            ->assertSee('Kofi Asante')
            ->assertSee('STF010', false)
            ->assertSee("Greyed-out staff have no login account", false)
            ->getContent();
        $this->assertSame(1, substr_count($html, 'function staffPicker('), 'picker script is pushed once');

        $this->post(route('admin.departments.store'), ['name' => 'Science', 'hod_id' => $teacherUser->id])->assertRedirect();
        $this->assertSame($teacherUser->id, Department::where('name', 'Science')->value('hod_id'));

        // A HOD who isn't active staff any more stays selectable, so editing doesn't clear it.
        Staff::where('user_id', $teacherUser->id)->update(['status' => 'inactive']);
        $this->get(route('admin.departments.index'))->assertOk()->assertSee('Currently assigned');
    }

    public function test_subject_coordinator_uses_the_same_picker(): void
    {
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        $school = School::factory()->create(['is_active' => true]);
        $admin = User::factory()->create(['school_id' => $school->id, 'is_active' => true]);
        $admin->assignRole('school_admin');
        $u = User::factory()->create(['school_id' => $school->id, 'name' => 'Vera Akpakli']);
        Staff::factory()->create(['school_id' => $school->id, 'user_id' => $u->id, 'full_name' => 'Vera Akpakli',
            'staff_number' => 'STF020', 'department' => 'Mathematics', 'status' => 'active']);

        $this->actingAs($admin);
        $this->get(route('admin.academic.subjects'))->assertOk()
            ->assertSee('staffPicker(', false)->assertSee('Vera Akpakli')
            ->assertSee('name="coordinator_id"', false)
            ->assertSee('setFrom(modal.coordinator_id)', false);

        $this->post(route('admin.academic.subjects.store'), ['name' => 'Mathematics', 'code' => 'MATHS', 'type' => 'core',
            'level' => 'shs', 'coordinator_id' => $u->id])->assertRedirect();
        $this->assertSame($u->id, \App\Models\Subject::where('code', 'MATHS')->value('coordinator_id'));
    }
}

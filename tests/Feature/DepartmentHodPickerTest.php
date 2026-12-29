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
            ->assertSee('hodPicker(', false)
            ->assertSee('Kofi Asante')
            ->assertSee('STF010', false)
            ->assertSee("Greyed-out staff have no login account", false)
            ->getContent();
        $this->assertSame(1, substr_count($html, 'function hodPicker('), 'picker script is pushed once');

        $this->post(route('admin.departments.store'), ['name' => 'Science', 'hod_id' => $teacherUser->id])->assertRedirect();
        $this->assertSame($teacherUser->id, Department::where('name', 'Science')->value('hod_id'));

        // A HOD who isn't active staff any more stays selectable, so editing doesn't clear it.
        Staff::where('user_id', $teacherUser->id)->update(['status' => 'inactive']);
        $this->get(route('admin.departments.index'))->assertOk()->assertSee('Current HOD');
    }
}

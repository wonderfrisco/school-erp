<?php

namespace Tests\Feature;

use App\Models\House;
use App\Models\School;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The house pages list active staff to pick a housemaster from. */
class HousePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_edit_and_show_list_active_staff_with_their_department(): void
    {
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        $school = School::factory()->create(['is_active' => true]);
        $admin = User::factory()->create(['school_id' => $school->id, 'is_active' => true]);
        $admin->assignRole('school_admin');

        $master = Staff::factory()->create(['school_id' => $school->id, 'full_name' => 'Ama Mensah', 'department' => 'Science', 'status' => 'active']);
        Staff::factory()->create(['school_id' => $school->id, 'full_name' => 'Gone Teacher', 'status' => 'inactive']);

        $this->actingAs($admin);
        $this->get(route('admin.houses.create'))->assertOk()
            ->assertSee('Ama Mensah (Science)')->assertDontSee('Gone Teacher');

        $house = House::create(['school_id' => $school->id, 'name' => 'Aggrey', 'house_master_id' => $master->id]);
        $this->get(route('admin.houses.edit', $house))->assertOk()->assertSee('Ama Mensah (Science)');
        $this->get(route('admin.houses.show', $house))->assertOk()->assertSee('Science');
    }
}

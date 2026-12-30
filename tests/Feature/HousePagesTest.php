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
        // Searchable picker posting the staff id; staff without a login can be picked too.
        $this->get(route('admin.houses.create'))->assertOk()
            ->assertSee('staffPicker(', false)->assertSee('name="house_master_id"', false)
            ->assertSee('Ama Mensah')->assertSee('Science')->assertDontSee('Gone Teacher')
            ->assertDontSee('no login account yet', false);

        $this->post(route('admin.houses.store'), ['name' => 'Aggrey', 'gender' => 'mixed', 'capacity' => 100, 'house_master_id' => $master->id])
            ->assertSessionHasNoErrors();
        $house = House::where('name', 'Aggrey')->firstOrFail();
        $this->assertSame($master->id, $house->house_master_id);

        $this->get(route('admin.houses.edit', $house))->assertOk()
            ->assertSee("setFrom('{$master->id}')", false);
        $this->get(route('admin.houses.show', $house))->assertOk()->assertSee('Science');

        // A housemaster who has since left stays selectable on edit.
        $master->update(['status' => 'inactive']);
        $this->get(route('admin.houses.edit', $house))->assertOk()->assertSee('Currently assigned');
    }

    public function test_a_school_with_no_colours_gets_a_palette_and_can_add_a_custom_one(): void
    {
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        $school = School::factory()->create(['is_active' => true]);
        $admin = User::factory()->create(['school_id' => $school->id, 'is_active' => true]);
        $admin->assignRole('school_admin');
        $this->actingAs($admin);

        $this->assertSame(0, \App\Models\Color::withoutGlobalScopes()->count());
        $this->get(route('admin.houses.create'))->assertOk()->assertSee('title="Red"', false)->assertSee('Custom colour');
        $this->assertSame(count(\App\Models\Color::DEFAULTS), \App\Models\Color::withoutGlobalScopes()->where('school_id', $school->id)->count());
        $this->get(route('admin.houses.create'))->assertOk();   // no second palette
        $this->assertSame(count(\App\Models\Color::DEFAULTS), \App\Models\Color::withoutGlobalScopes()->count());

        $blue = \App\Models\Color::where('name', 'Blue')->value('id');
        $this->post(route('admin.houses.store'), ['name' => 'Aggrey', 'gender' => 'mixed', 'capacity' => 150, 'color_id' => $blue])
            ->assertSessionHasNoErrors();
        $this->assertSame($blue, House::where('name', 'Aggrey')->value('color_id'));

        $this->post(route('admin.houses.store'), ['name' => 'Nkrumah', 'gender' => 'mixed', 'capacity' => 150,
            'custom_color_hex' => '#7A1F3D', 'custom_color_name' => 'Wine'])->assertSessionHasNoErrors();
        $wine = House::where('name', 'Nkrumah')->first()->color;
        $this->assertSame(['Wine', '#7a1f3d'], [$wine->name, $wine->hex_code]);

        // The same custom colour is reused, not duplicated
        $house = House::where('name', 'Aggrey')->first();
        $this->put(route('admin.houses.update', $house), ['name' => 'Aggrey', 'gender' => 'mixed', 'capacity' => 150,
            'custom_color_hex' => '#7a1f3d'])->assertSessionHasNoErrors();
        $this->assertSame($wine->id, $house->fresh()->color_id);
        $this->assertSame(1, \App\Models\Color::where('hex_code', '#7a1f3d')->count());
    }
}

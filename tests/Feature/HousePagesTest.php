<?php

namespace Tests\Feature;

use App\Models\House;
use App\Models\School;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** House pages: colour palette and picking one or more house masters. */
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

        $second = Staff::factory()->create(['school_id' => $school->id, 'full_name' => 'Kofi Boateng', 'department' => 'Arts', 'status' => 'active']);

        $this->actingAs($admin);
        // Searchable multi-select posting staff ids; staff without a login can be picked too.
        $this->get(route('admin.houses.create'))->assertOk()
            ->assertSee('staffMultiPicker(', false)->assertSee('name="house_masters[]"', false)
            ->assertSee('Ama Mensah')->assertSee('Science')->assertDontSee('Gone Teacher');

        // Several house masters at once; each gets the house on their staff record.
        $this->post(route('admin.houses.store'), ['name' => 'Aggrey', 'gender' => 'mixed', 'capacity' => 100,
            'house_masters' => [$master->id, $second->id]])->assertSessionHasNoErrors();
        $house = House::where('name', 'Aggrey')->firstOrFail();
        $this->assertEqualsCanonicalizing([$master->id, $second->id], $house->houseMasters->pluck('id')->all());

        $this->get(route('admin.houses.show', $house))->assertOk()
            ->assertSee('House Masters')->assertSee('Ama Mensah')->assertSee('Kofi Boateng');
        $this->get(route('admin.houses.index'))->assertOk()
            ->assertSeeInOrder(['Ama Mensah', 'Kofi Boateng'])->assertSee('House Masters');
        $this->get(route('admin.houses.edit', $house))->assertOk()
            ->assertSee("[\\u0022{$master->id}\\u0022,\\u0022{$second->id}\\u0022]", false);

        // Another house shows them as taken, and picking one moves them there.
        $this->post(route('admin.houses.store'), ['name' => 'Nkrumah', 'gender' => 'mixed', 'capacity' => 100])->assertSessionHasNoErrors();
        $other = House::where('name', 'Nkrumah')->firstOrFail();
        $this->get(route('admin.houses.edit', $other))->assertOk()->assertSee('now in Aggrey');
        $this->put(route('admin.houses.update', $other), ['name' => 'Nkrumah', 'gender' => 'mixed', 'capacity' => 100,
            'house_masters' => [$second->id]])->assertSessionHasNoErrors();
        $this->assertSame([$master->id], $house->fresh()->houseMasters->pluck('id')->all());
        $this->assertSame($other->id, $second->fresh()->house_id);

        // A house master who has since left stays on the edit page; unticking everyone clears the house.
        $master->update(['status' => 'inactive']);
        $this->get(route('admin.houses.edit', $house))->assertOk()->assertSee('Currently assigned');
        $this->put(route('admin.houses.update', $house), ['name' => 'Aggrey', 'gender' => 'mixed', 'capacity' => 100])
            ->assertSessionHasNoErrors();
        $this->assertNull($master->fresh()->house_id);

        // Staff from another school are rejected.
        $outsider = Staff::factory()->create(['school_id' => School::factory()->create()->id, 'status' => 'active']);
        $this->put(route('admin.houses.update', $house), ['name' => 'Aggrey', 'gender' => 'mixed', 'capacity' => 100,
            'house_masters' => [$outsider->id]])->assertSessionHasErrors('house_masters.0');
        $this->assertNull($outsider->fresh()->house_id);
    }

    public function test_house_masters_without_a_login_or_house_role_are_flagged_with_a_fix(): void
    {
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        $school = School::factory()->create(['is_active' => true]);
        $admin = User::factory()->create(['school_id' => $school->id, 'is_active' => true]);
        $admin->assignRole('school_admin');
        $house = House::create(['school_id' => $school->id, 'name' => 'Aggrey', 'gender' => 'mixed', 'capacity' => 100]);

        $mk = function (string $name, ?string $role, bool $active = true, string $gender = 'male') use ($school, $house) {
            $user = null;
            if ($role !== '-') {
                $user = User::factory()->create(['school_id' => $school->id, 'is_active' => $active]);
                if ($role) $user->assignRole($role);
            }
            return Staff::factory()->create(['school_id' => $school->id, 'full_name' => $name, 'gender' => $gender,
                'status' => 'active', 'house_id' => $house->id, 'user_id' => $user?->id]);
        };
        $ok       = $mk('Ready Master', 'house_master');
        $noLogin  = $mk('Nologin Mistress', '-', gender: 'female');
        $noRole   = $mk('Norole Teacher', 'subject_teacher');
        $disabled = $mk('Switched Off', 'house_master', active: false);

        $this->assertNull($ok->fresh()->houseAccessIssue());
        $this->assertSame('No login account', $noLogin->fresh()->houseAccessIssue()['label']);
        $this->assertSame('No house master role', $noRole->fresh()->houseAccessIssue()['label']);
        $this->assertSame('Login switched off', $disabled->fresh()->houseAccessIssue()['label']);

        $this->actingAs($admin);
        $this->get(route('admin.houses.show', $house))->assertOk()
            ->assertSee('No login account')->assertSee('No house master role')->assertSee('Login switched off')
            ->assertSee(route('admin.users.create', ['staff_id' => $noLogin->id, 'role' => 'house_mistress']))
            ->assertSee(route('admin.users.edit', $noRole->user_id), false);

        $this->get(route('admin.houses.index'))->assertOk()->assertSee("3 house masters can't open their house yet", false);
        $this->get(route('admin.houses.edit', $house))->assertOk()->assertSee('No login account')->assertSee('No house master role');

        // The "Create login" link pre-links the staff member and pre-ticks the role.
        $this->get(route('admin.users.create', ['staff_id' => $noLogin->id, 'role' => 'house_mistress']))->assertOk()
            ->assertSee("roleSelector(JSON.parse('[\\u0022house_mistress\\u0022]'))", false)->assertSee("staffSearch(JSON.parse(", false)->assertSee(", {$noLogin->id})", false)
            ->assertSee("staffSearch(", false);
        $this->get(route('admin.users.create', ['role' => 'not_a_role']))->assertOk()->assertDontSee('not_a_role');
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

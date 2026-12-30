<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\SchemeOfWork;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Schemes of Work live in the schemes_of_work table (not Laravel's guessed scheme_of_works). */
class SchemeOfWorkPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_schemes_and_lesson_plan_pages_load(): void
    {
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        $school = School::factory()->create(['is_active' => true]);
        $admin = User::factory()->create(['school_id' => $school->id, 'is_active' => true]);
        $admin->assignRole('school_admin');

        $this->assertSame('schemes_of_work', (new SchemeOfWork)->getTable());

        $this->actingAs($admin);
        $this->get(route('admin.academic.schemes.index'))->assertOk();
        $this->get(route('admin.academic.schemes.create'))->assertOk();
        $this->get(route('admin.academic.lesson-plans.index'))->assertOk();
    }
}

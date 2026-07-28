<?php

namespace Tests\Feature;

use App\Jobs\NotifyHostVisitorArrivedJob;
use App\Models\School;
use App\Models\Staff;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class VisitorManagementTest extends TestCase
{
    use RefreshDatabase;

    protected School $school;
    protected User $admin;
    protected Staff $host;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);

        $this->school = School::factory()->create([
            'name' => 'Test SHS',
            'slug' => 'test-shs',
            'is_active' => true,
        ]);

        $this->admin = User::factory()->create([
            'school_id' => $this->school->id,
            'is_active' => true,
        ]);
        $this->admin->assignRole('school_admin');

        $this->host = Staff::factory()->create([
            'school_id' => $this->school->id,
            'status' => 'active',
        ]);
    }

    public function test_kiosk_check_in_creates_a_scoped_visitor(): void
    {
        Queue::fake();

        $this->post(route('kiosk.visitors.store', $this->school->slug), [
            'visitor_name' => 'John Doe',
            'phone' => '0244000001',
            'purpose' => 'Meeting with staff',
            'host_staff_id' => $this->host->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('visitors', [
            'school_id' => $this->school->id,
            'visitor_name' => 'John Doe',
            'status' => 'checked_in',
        ]);

        Queue::assertPushed(NotifyHostVisitorArrivedJob::class);
    }

    public function test_multi_tenancy_isolates_visitors_between_schools(): void
    {
        $otherSchool = School::factory()->create(['name' => 'Other SHS', 'slug' => 'other-shs', 'is_active' => true]);

        $this->post(route('kiosk.visitors.store', $this->school->slug), [
            'visitor_name' => 'Jane Doe',
            'phone' => '0244000002',
            'purpose' => 'Delivery',
        ])->assertRedirect();

        $otherAdmin = User::factory()->create(['school_id' => $otherSchool->id, 'is_active' => true]);
        $otherAdmin->assignRole('school_admin');

        $this->actingAs($otherAdmin)
             ->get(route('admin.visitors.index'))
             ->assertOk()
             ->assertDontSee('Jane Doe');
    }

    public function test_admin_can_check_out_a_visitor(): void
    {
        $visitor = Visitor::create([
            'school_id' => $this->school->id,
            'visitor_name' => 'Kwame Mensah',
            'phone' => '0244000003',
            'purpose' => 'Parent visit',
            'badge_code' => 'VIS-TEST01',
            'status' => 'checked_in',
            'checked_in_at' => now(),
        ]);

        $this->actingAs($this->admin)
             ->post(route('admin.visitors.check-out', $visitor))
             ->assertRedirect();

        $this->assertEquals('checked_out', $visitor->fresh()->status);
        $this->assertNotNull($visitor->fresh()->checked_out_at);
    }

    public function test_kiosk_self_checkout_by_badge_code(): void
    {
        Queue::fake();

        $this->post(route('kiosk.visitors.store', $this->school->slug), [
            'visitor_name' => 'Ama Serwaa',
            'phone' => '0244000004',
            'purpose' => 'Vendor visit',
        ]);

        $visitor = Visitor::where('phone', '0244000004')->first();

        $this->post(route('kiosk.visitors.checkout', $this->school->slug), [
            'identifier' => $visitor->badge_code,
        ])->assertRedirect();

        $this->assertEquals('checked_out', $visitor->fresh()->status);
    }
}

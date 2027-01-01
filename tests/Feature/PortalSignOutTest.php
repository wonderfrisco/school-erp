<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/** Signing out of one portal leaves the others signed in on the same browser, with the same security token. */
class PortalSignOutTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_sign_out_keeps_staff_signed_in(): void
    {
        $school = School::factory()->create(['is_active' => true]);
        $staff = User::factory()->create(['school_id' => $school->id, 'is_active' => true]);
        $parent = User::factory()->create(['school_id' => $school->id, 'role' => 'parent', 'is_active' => true]);

        $this->actingAs($staff, 'web')->actingAs($parent, 'parent_portal');
        $this->withSession(['_token' => 'tok-123']);
        $this->post(route('parent.logout'), ['_token' => 'tok-123'])->assertRedirect(route('parent.login'));

        $this->assertFalse(Auth::guard('parent_portal')->check());
        $this->assertTrue(Auth::guard('web')->check(), 'staff stay signed in');
        $this->assertSame('tok-123', session()->token(), 'open staff pages keep working');
    }

    public function test_sign_out_alone_clears_the_session(): void
    {
        $school = School::factory()->create(['is_active' => true]);
        $parent = User::factory()->create(['school_id' => $school->id, 'role' => 'parent', 'is_active' => true]);
        $this->actingAs($parent, 'parent_portal')->withSession(['_token' => 'tok-9', 'something' => 'x']);
        $this->post(route('parent.logout'), ['_token' => 'tok-9']);

        $this->assertNull(session('something'));
        $this->assertNotSame('tok-9', session()->token());
    }
}

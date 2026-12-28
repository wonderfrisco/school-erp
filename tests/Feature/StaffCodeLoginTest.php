<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Staff;
use App\Models\User;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffCodeLoginTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    /** @var array<int, array{0: string, 1: string}> */
    private array $sms = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        $this->school = School::factory()->create(['is_active' => true]);

        $this->mock(SmsService::class, function ($m) {
            $m->shouldReceive('send')->andReturnUsing(function ($phone, $message) {
                $this->sms[] = [$phone, $message];
                return true;
            });
        });
    }

    private function staff(string $number, string $role = 'subject_teacher', array $staff = []): Staff
    {
        $user = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true, 'role' => 'staff', 'phone' => '0201111111']);
        $user->assignRole($role);

        return Staff::factory()->create(array_merge([
            'school_id' => $this->school->id, 'user_id' => $user->id, 'staff_number' => $number,
            'status' => 'active', 'phone_number' => '0244123456',
        ], $staff));
    }

    private function lastCode(): string
    {
        $this->assertNotEmpty($this->sms, 'no SMS was sent');
        preg_match('/\b(\d{6})\b/', end($this->sms)[1], $m);

        return $m[1];
    }

    public function test_teacher_signs_in_with_staff_id_and_sms_code(): void
    {
        $staff = $this->staff('STF001');

        $this->get(route('login'))->assertOk()->assertSee('Sign in with your staff ID');
        $this->get(route('login.code'))->assertOk()->assertSee('Staff ID');

        $this->post(route('login.code.send'), ['staff_id' => ' stf001 '])->assertRedirect(route('login.code.verify'));
        $this->assertSame('0244123456', $this->sms[0][0], 'code goes to the phone on the staff record');
        $this->get(route('login.code.verify'))->assertOk()->assertSee('STF001');

        $this->post(route('login.code.verify.post'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->post(route('login.code.verify.post'), ['code' => $this->lastCode()])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($staff->user);
    }

    public function test_code_cannot_be_reused(): void
    {
        $this->staff('STF002');
        $this->post(route('login.code.send'), ['staff_id' => 'STF002']);
        $code = $this->lastCode();
        $this->post(route('login.code.verify.post'), ['code' => $code]);
        $this->assertAuthenticated();

        auth()->logout();
        $this->withSession(['staff_code_login' => ['staff_id' => Staff::first()->id, 'label' => 'STF002']])
            ->post(route('login.code.verify.post'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_unknown_id_admin_and_inactive_accounts_get_the_same_reply_and_no_sms(): void
    {
        $this->staff('ADM001', 'school_admin');
        $this->staff('HM001', 'headmaster');
        $inactive = $this->staff('OLD001');
        $inactive->user->update(['is_active' => false]);
        $this->staff('GONE01', 'subject_teacher', ['status' => 'inactive']);
        // two staff with the same ID: we can't tell who is asking
        $this->staff('DUP001');
        $this->staff('DUP001');

        foreach (['NOPE99', 'ADM001', 'HM001', 'OLD001', 'GONE01', 'DUP001'] as $id) {
            \Illuminate\Support\Facades\Cache::flush(); // the route allows 5 requests a minute per IP
            $this->post(route('login.code.send'), ['staff_id' => $id])
                ->assertRedirect(route('login.code.verify'))
                ->assertSessionMissing('warning');
        }
        $this->assertSame([], $this->sms);
    }

    public function test_school_can_switch_code_sign_in_off(): void
    {
        $this->staff('STF003');
        $this->school->setSetting('staff_code_login', '0');

        $this->post(route('login.code.send'), ['staff_id' => 'STF003']);
        $this->assertSame([], $this->sms);
    }

    public function test_code_requests_are_rate_limited(): void
    {
        // per IP: the 6th request in a minute is refused
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.code.send'), ['staff_id' => 'X'.$i])->assertRedirect();
        }
        $this->post(route('login.code.send'), ['staff_id' => 'X9'])->assertStatus(429);
        \Illuminate\Support\Facades\Cache::flush();

        // per staff member: one code a minute
        $this->staff('STF004');
        $this->post(route('login.code.send'), ['staff_id' => 'STF004']);
        $this->post(route('login.code.send'), ['staff_id' => 'STF004'])->assertSessionHas('warning');
        $this->assertCount(1, $this->sms);
    }

    public function test_public_kiosk_search_does_not_reveal_staff_ids(): void
    {
        $this->staff('SECRET1', 'subject_teacher', ['full_name' => 'Ama Mensah']);
        $kiosk = route('kiosk.visitors.search-host-staff', $this->school->slug ?? $this->school->id);

        $this->getJson($kiosk.'?q=Ama')->assertOk()->assertJsonCount(1)->assertJsonMissingPath('0.staff_number');
        $this->getJson($kiosk.'?q=SECRET')->assertOk()->assertJsonCount(0);
    }
}

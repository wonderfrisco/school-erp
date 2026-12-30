<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParentCodeLoginTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    /** @var array<int, array{0: string, 1: string}> */
    private array $sms = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->school = School::factory()->create(['is_active' => true]);

        $this->mock(SmsService::class, function ($m) {
            $m->shouldReceive('send')->andReturnUsing(function ($phone, $message) {
                $this->sms[] = [$phone, $message];

                return true;
            });
        });
    }

    private function parent(string $phone, array $attrs = []): User
    {
        return User::factory()->create(array_merge([
            'school_id' => $this->school->id, 'role' => 'parent', 'is_active' => true,
            'phone' => $phone, 'email' => 'p'.uniqid().'@no-email.invalid',
        ], $attrs));
    }

    private function lastCode(): string
    {
        $this->assertNotEmpty($this->sms, 'no SMS was sent');
        preg_match('/\b(\d{6})\b/', end($this->sms)[1], $m);

        return $m[1];
    }

    public function test_parent_whose_record_holds_two_numbers_still_gets_a_code(): void
    {
        $parent = $this->parent('0208124934/0244138342');

        $this->post(route('parent.login.code.send'), ['phone' => '0244138342'])->assertRedirect(route('parent.login.code.verify'));
        $this->assertSame('+233244138342', \App\Support\PhoneNumber::normalizeGhana($this->sms[0][0] ?? ''));
        $this->post(route('parent.login.code.verify.post'), ['code' => $this->lastCode()])->assertRedirect(route('parent.dashboard'));
        $this->assertAuthenticatedAs($parent, 'parent_portal');
    }

    public function test_parent_signs_in_with_phone_and_sms_code(): void
    {
        $parent = $this->parent('0244123456');

        $this->get(route('parent.login'))->assertOk()->assertSee('Send me a code');

        // Any common way of writing the number finds the account.
        $this->post(route('parent.login.code.send'), ['phone' => '+233 24 412 3456'])->assertRedirect(route('parent.login.code.verify'));
        $this->assertSame('+233244123456', $this->sms[0][0]);
        $this->assertStringContainsString('parent portal sign-in code', $this->sms[0][1]);
        $this->get(route('parent.login.code.verify'))->assertOk()->assertSee('024 ••• 3456');

        $this->post(route('parent.login.code.verify.post'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest('parent_portal');

        $this->post(route('parent.login.code.verify.post'), ['code' => $this->lastCode()])->assertRedirect(route('parent.dashboard'));
        $this->assertAuthenticatedAs($parent, 'parent_portal');
    }

    public function test_unknown_number_gets_the_same_reply_and_no_sms(): void
    {
        $this->post(route('parent.login.code.send'), ['phone' => '0200000000'])
            ->assertRedirect(route('parent.login.code.verify'))->assertSessionMissing('warning');
        $this->assertEmpty($this->sms);
    }

    public function test_invalid_number_is_rejected(): void
    {
        $this->from(route('parent.login'))->post(route('parent.login.code.send'), ['phone' => '12345'])
            ->assertRedirect(route('parent.login'))->assertSessionHasErrors('phone');
        $this->assertEmpty($this->sms);
    }

    public function test_non_parent_inactive_and_shared_numbers_get_no_code(): void
    {
        $this->parent('0244000001', ['role' => 'staff']);
        $this->parent('0244000002', ['is_active' => false]);
        $this->parent('0244000003');
        $this->parent('233244000003');

        foreach (['0244000001', '0244000002', '0244000003'] as $phone) {
            $this->post(route('parent.login.code.send'), ['phone' => $phone])->assertRedirect(route('parent.login.code.verify'));
        }
        $this->assertEmpty($this->sms);
    }

    public function test_code_cannot_be_reused(): void
    {
        $this->parent('0244123457');
        $this->post(route('parent.login.code.send'), ['phone' => '0244123457']);
        $code = $this->lastCode();
        $this->post(route('parent.login.code.verify.post'), ['code' => $code]);
        $this->assertAuthenticated('parent_portal');

        auth('parent_portal')->logout();
        $this->post(route('parent.login.code.send'), ['phone' => '0244123457']);
        $this->travel(2)->minutes();
        $this->post(route('parent.login.code.verify.post'), ['code' => $code])->assertSessionHasErrors('code');
    }

    public function test_school_can_turn_it_off(): void
    {
        $this->school->setSetting('parent_code_login', false);
        $this->parent('0244123458');

        $this->post(route('parent.login.code.send'), ['phone' => '0244123458']);
        $this->assertEmpty($this->sms);
    }
}

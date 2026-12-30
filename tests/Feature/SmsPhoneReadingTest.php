<?php

namespace Tests\Feature;

use App\Models\Guardian;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\Student;
use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Reading messy stored phone numbers, and the "numbers to fix" list. */
class SmsPhoneReadingTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    private SchoolClass $f1;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        $this->school = School::factory()->create(['is_active' => true]);
        $this->admin = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true, 'phone' => '0244000999']);
        $this->admin->assignRole('school_admin');
        $this->f1 = SchoolClass::factory()->create(['school_id' => $this->school->id, 'name' => '1 Sci A', 'level_number' => 1, 'is_active' => true]);
    }

    private function student(string $name, ?string $parentPhone, ?string $secondPhone = null): Student
    {
        $s = Student::factory()->create(['school_id' => $this->school->id, 'is_active' => true, 'admission_status' => 'admitted',
            'full_name' => $name, 'class_id' => $this->f1->id, 'contact' => null]);
        Guardian::create(['school_id' => $this->school->id, 'student_id' => $s->id, 'name' => "Parent of $name",
            'phone_number' => $parentPhone, 'relationship' => 'father', 'priority' => 'primary']);
        if ($secondPhone !== null) {
            Guardian::create(['school_id' => $this->school->id, 'student_id' => $s->id, 'name' => "Mum of $name",
                'phone_number' => $secondPhone, 'relationship' => 'mother', 'priority' => 'secondary']);
        }

        return $s;
    }

    public function test_reads_several_numbers_and_common_typing_slips(): void
    {
        $cases = [
            '0208124934/0244138342'    => ['+233208124934', '+233244138342'],
            '0244 123 456'             => ['+233244123456'],
            '0201111111 OR 0242222222' => ['+233201111111', '+233242222222'],
            '0201111111;0242222222'    => ['+233201111111', '+233242222222'],
            '0201111111, 0242222222'   => ['+233201111111', '+233242222222'],
            '0201111111\\0242222222'   => ['+233201111111', '+233242222222'],
            '02011111110242222222'     => ['+233201111111', '+233242222222'],
            'O277194696'               => ['+233277194696'],
            '553616453'                => ['+233553616453'],
            '+233 24 412 3456'         => ['+233244123456'],
            '0244123456 (WhatsApp)'    => ['+233244123456'],
            '0244123456/0244123456'    => ['+233244123456'],
        ];
        foreach ($cases as $raw => $want) {
            $this->assertSame($want, PhoneNumber::ghanaAll($raw), $raw);
        }
        $this->assertSame('+233208124934', PhoneNumber::firstGhana('0208124934/0244138342'));
        // Login stays strict.
        $this->assertNull(PhoneNumber::normalizeGhana('0208124934/0244138342'));
    }

    public function test_explains_numbers_it_cannot_read(): void
    {
        $this->assertSame('No phone number', PhoneNumber::problem(''));
        $this->assertSame('A digit is missing', PhoneNumber::problem('054631944'));
        $this->assertSame('One digit too many', PhoneNumber::problem('02442016349'));
        $this->assertSame('A name or other text, not a phone number', PhoneNumber::problem('Mr Mensah'));
        $this->assertSame(PhoneNumber::ABROAD, PhoneNumber::problem('+44 7911 123456'));
        $this->assertSame('No phone number', PhoneNumber::problem('N/A'));
        $this->assertSame([], PhoneNumber::ghanaAll('054631944'));
    }

    public function test_parents_audience_reads_messy_fields_and_can_text_every_number(): void
    {
        $this->student('Kofi', '0208124934/0244138342');
        $this->student('Ama', 'O277194696');
        $this->student('Yaw', '054631944');

        $preview = fn (array $a) => $this->actingAs($this->admin)
            ->postJson(route('admin.communication.sms.preview'), ['audience' => $a, 'message' => 'Hi'])->assertOk()->json();

        $r = $preview(['group' => 'parents']);
        $this->assertSame([2, 1], [$r['count'], $r['skipped_count']]);
        $this->assertSame('A digit is missing', $r['skipped'][0]['reason']);

        $this->assertSame(3, $preview(['group' => 'parents', 'all_numbers' => true])['count']);
    }

    public function test_guardian_with_two_numbers_is_reachable(): void
    {
        $ok = $this->student('Kofi', '0208124934/0244138342');
        $bad = $this->student('Yaw', '054631944');

        $ids = Guardian::unreachableStudentIds();
        $this->assertNotContains($ok->id, $ids);
        $this->assertContains($bad->id, $ids);
    }

    public function test_numbers_to_fix_lists_each_kind_with_edit_links(): void
    {
        $bad = $this->student('Yaw Bad', '054631944');
        $this->student('Kofi Two', '0208124934/0244138342');
        $this->student('Esi None', '');
        $this->student('Fine Parent', '0244123456', '0201111111');
        Staff::factory()->create(['school_id' => $this->school->id, 'full_name' => 'Teacher Text', 'phone_number' => 'call the office', 'status' => 'active']);

        $page = fn (string $type) => $this->actingAs($this->admin)
            ->get(route('admin.communication.sms.numbers-to-fix', ['type' => $type]))->assertOk();

        $page('fix')->assertSee('Parent of Yaw Bad')->assertSee('A digit is missing')->assertSee('Teacher Text')
            ->assertSee(route('admin.admission.show', $bad->id))->assertDontSee('Parent of Fine Parent');
        $page('missing')->assertSee('Parent of Esi None');
        $page('tidy')->assertSee('Parent of Kofi Two')->assertSee('2 numbers in one field');

        $clerk = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $this->actingAs($clerk)->get(route('admin.communication.sms.numbers-to-fix'))->assertForbidden();
    }

    public function test_forms_take_one_number_and_save_it_tidily(): void
    {
        $this->assertSame('0244123456', PhoneNumber::forStorage('024 412 3456'));
        $this->assertSame('0277194696', PhoneNumber::forStorage('O277194696'));
        $this->assertSame('0553616453', PhoneNumber::forStorage('553616453'));
        $this->assertSame('+447911123456', PhoneNumber::forStorage('+44 7911 123456'));
        $this->assertNull(PhoneNumber::forStorage('0208124934/0244138342'));

        $v = fn ($phone) => \Illuminate\Support\Facades\Validator::make(['p' => $phone], ['p' => [new \App\Rules\OnePhoneNumber('Use Parent 2.')]]);
        $this->assertTrue($v('024 412 3456')->passes());
        $this->assertSame('Enter one phone number only. Use Parent 2.', $v('0208124934/0244138342')->errors()->first('p'));
        $this->assertSame('A digit is missing.', $v('054631944')->errors()->first('p'));
    }

    public function test_numbers_are_fixed_in_place_and_tidied_in_bulk(): void
    {
        $bad = $this->student('Yaw Bad', '054631944');
        $twoFree = $this->student('Kofi Two', '0208124934/0244138342', 'N/A');
        $twoTaken = $this->student('Esi Two', '0201111111/0242222222', '0559999999');
        $oddO = $this->student('Ama O', 'O277194696');
        $parentUser = User::factory()->create(['school_id' => $this->school->id, 'role' => 'parent', 'phone' => '054631944']);
        Guardian::where('student_id', $bad->id)->update(['user_id' => $parentUser->id]);

        $g = Guardian::where('student_id', $bad->id)->first();
        $update = fn ($phone) => $this->actingAs($this->admin)
            ->patch(route('admin.communication.sms.numbers-to-fix.update', ['guardian', $g->id]), ['phone' => $phone]);

        $update('0201/0244')->assertSessionHasErrors('phone');
        $update('054 631 9440')->assertSessionHasNoErrors();
        $this->assertSame('0546319440', $g->fresh()->phone_number);
        $this->assertSame('0546319440', $parentUser->fresh()->phone);   // sign-in follows the fix

        $this->actingAs($this->admin)->get(route('admin.communication.sms.numbers-to-fix', ['type' => 'tidy']))
            ->assertSee('Becomes 0208124934; 0244138342 moves to Mum of Kofi Two')
            ->assertSee('Left as is: Mum of Esi Two already has a different number')
            ->assertSee('Tidy them all');

        $this->actingAs($this->admin)->post(route('admin.communication.sms.numbers-to-fix.tidy'))->assertSessionHas('success');
        $phones = fn ($s) => Guardian::where('student_id', $s->id)->orderBy('priority')->pluck('phone_number')->all();
        $this->assertSame(['0208124934', '0244138342'], $phones($twoFree));
        $this->assertSame(['0201111111/0242222222', '0559999999'], $phones($twoTaken));
        $this->assertSame(['0277194696'], $phones($oddO));

        $clerk = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $this->actingAs($clerk)->patch(route('admin.communication.sms.numbers-to-fix.update', ['guardian', $g->id]), ['phone' => '0244123456'])
            ->assertForbidden();
    }

    public function test_numbers_abroad_get_their_own_tab(): void
    {
        $this->student('Abroad Kid', '+44 7911 123456');

        $this->actingAs($this->admin)->get(route('admin.communication.sms.numbers-to-fix', ['type' => 'abroad']))
            ->assertOk()->assertSee('Parent of Abroad Kid');
        $this->actingAs($this->admin)->get(route('admin.communication.sms.numbers-to-fix', ['type' => 'fix']))
            ->assertDontSee('Parent of Abroad Kid');
    }

    public function test_import_keeps_one_number_per_field(): void
    {
        \App\Jobs\FullStudentImportJob::dispatchSync([[
            'Index Number' => 'IX001', 'Full Name' => 'Import Kid', 'Gender' => 'Male', 'Class' => '1 Sci A',
            'Guardian Name' => 'Mr Import', 'Guardian Contact' => '0208124934 / 0244138342',
            'Emergency Contact Name' => 'Mrs Import', 'Emergency Contact Phone' => '',
        ], [
            'Index Number' => 'IX002', 'Full Name' => 'Import Two', 'Gender' => 'Female', 'Class' => '1 Sci A',
            'Guardian Name' => 'Mr Two', 'Guardian Contact' => 'N/A',
        ]], $this->school->id, $this->admin->id, null);

        $this->assertSame([], \Illuminate\Support\Facades\Cache::get("full_import_{$this->school->id}_{$this->admin->id}")['errors']);
        $kid = Student::where('full_name', 'like', '%Import Kid%')->firstOrFail();
        $this->assertSame(['0208124934', '0244138342'], Guardian::where('student_id', $kid->id)->orderBy('priority')->pluck('phone_number')->all());
        $two = Student::where('full_name', 'like', '%Import Two%')->firstOrFail();
        $this->assertSame('', Guardian::where('student_id', $two->id)->value('phone_number'));
    }
}

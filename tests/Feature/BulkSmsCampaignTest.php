<?php

namespace Tests\Feature;

use App\Jobs\SendDeferredSmsJob;
use App\Jobs\SendSmsCampaignChunkJob;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\FinanceCategory;
use App\Models\Gender;
use App\Models\Guardian;
use App\Models\House;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SmsCampaign;
use App\Models\SmsLog;
use App\Models\Staff;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use App\Services\SmsService;
use App\Support\SmsText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/** Bulk SMS: audience builder, true cost, background campaigns, quiet hours. */
class BulkSmsCampaignTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    private SchoolClass $f1;

    private SchoolClass $f2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        $this->school = School::factory()->create(['is_active' => true, 'name' => 'Labone SHS']);
        $this->admin = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true, 'phone' => '0244000999']);
        $this->admin->assignRole('school_admin');
        $this->f1 = SchoolClass::factory()->create(['school_id' => $this->school->id, 'name' => '1 Sci A', 'level_number' => 1, 'is_active' => true]);
        $this->f2 = SchoolClass::factory()->create(['school_id' => $this->school->id, 'name' => '2 Arts B', 'level_number' => 2, 'is_active' => true]);
        Http::fake(['sms.arkesel.com/*' => Http::response(['status' => 'success', 'data' => []])]);
    }

    private function student(string $name, SchoolClass $class, ?string $parentPhone, array $extra = [], string $parentName = ''): Student
    {
        $s = Student::factory()->create(['school_id' => $this->school->id, 'is_active' => true, 'admission_status' => 'admitted',
            'full_name' => $name, 'class_id' => $class->id, 'contact' => null] + $extra);
        if ($parentPhone !== null) {
            Guardian::create(['school_id' => $this->school->id, 'student_id' => $s->id, 'name' => $parentName ?: "Parent of $name",
                'phone_number' => $parentPhone, 'relationship' => 'father', 'priority' => 'primary']);
        }
        Guardian::create(['school_id' => $this->school->id, 'student_id' => $s->id, 'name' => "Mum of $name",
            'phone_number' => '0209'.substr(md5($name), 0, 6) === '' ? '' : '0209'.str_pad((string) (crc32($name) % 1000000), 6, '0', STR_PAD_LEFT),
            'relationship' => 'mother', 'priority' => 'secondary']);

        return $s;
    }

    private function preview(array $audience, string $message = 'Hello')
    {
        return $this->actingAs($this->admin)->postJson(route('admin.communication.sms.preview'), ['audience' => $audience, 'message' => $message]);
    }

    public function test_counter_matches_how_networks_bill(): void
    {
        $this->assertSame(['gsm', 160, 1], array_values(array_slice(SmsText::analyse(str_repeat('a', 160)), 0, 3)));
        $this->assertSame(2, SmsText::analyse(str_repeat('a', 161))['segments']);
        $this->assertSame(2, SmsText::analyse('{')['length']);                       // extended GSM counts double
        $ghanaian = SmsText::analyse('Akwaaba ɛ');
        $this->assertSame(['unicode', 1, 70], [$ghanaian['encoding'], $ghanaian['segments'], $ghanaian['per_segment']]);
        $this->assertSame(2, SmsText::analyse(str_repeat('ɔ', 71))['segments']);
        $this->assertSame('unicode', SmsText::analyse('It’s ready')['encoding']);
        $this->assertSame("It's ready -- see you...", SmsText::toGsm('It’s ready —– see you…'));
        $this->assertSame('gsm', SmsText::analyse(SmsText::toGsm('It’s ready'))['encoding']);
    }

    public function test_parents_audience_is_primary_only_merges_siblings_and_lists_skips(): void
    {
        $this->student('Kofi Mensah', $this->f1, '0244111111', parentName: 'Mrs Mensah');
        $this->student('Ama Mensah', $this->f2, '0244111111', parentName: 'Mrs Mensah');   // same parent
        $this->student('Yaw Boateng', $this->f1, '0244222222');
        $this->student('Bad Number', $this->f1, '12345');
        $this->student('No Guardian', $this->f1, null);

        $r = $this->preview(['group' => 'parents'], 'Dear {parent_name}, {first_name} ({class}) – {school}')->assertOk()->json();

        $this->assertSame(2, $r['count']);              // Mrs Mensah once + Yaw's parent; second guardians excluded
        $this->assertSame(2, $r['skipped_count']);      // bad number + no guardian
        $mensah = collect($r['samples'])->firstWhere('name', 'Mrs Mensah');
        $this->assertSame('Dear Mrs Mensah, Kofi and Ama (1 Sci A and 2 Arts B) – Labone SHS', $mensah['message']);
        $this->assertSame('unicode', SmsText::analyse($mensah['message'])['encoding']);   // the – dash
        $this->assertSame(['{first_name}', '{parent_name}'], array_values(array_intersect(['{first_name}', '{parent_name}'],
            array_map(fn ($k) => '{'.$k.'}', array_keys($r['placeholders'])))));

        // Including second guardians adds every mother.
        $this->assertSame(2 + 5, $this->preview(['group' => 'parents', 'primary_only' => false])->json('count'));
    }

    public function test_filters_narrow_the_audience(): void
    {
        $house = House::create(['school_id' => $this->school->id, 'name' => 'Aggrey', 'gender' => 'mixed', 'capacity' => 100]);
        $boy = $this->student('Boy One', $this->f1, '0244300001', ['gender_id' => Gender::MALE, 'status' => 'Boarding', 'house_id' => $house->id]);
        $this->student('Girl One', $this->f1, '0244300002', ['gender_id' => Gender::FEMALE, 'status' => 'Day']);
        $this->student('Boy Two', $this->f2, '0244300003', ['gender_id' => Gender::MALE, 'status' => 'Day']);

        $this->assertSame(2, $this->preview(['group' => 'parents', 'levels' => [1]])->json('count'));
        $this->assertSame(1, $this->preview(['group' => 'parents', 'class_ids' => [$this->f2->id]])->json('count'));
        $this->assertSame(2, $this->preview(['group' => 'parents', 'gender' => 'male'])->json('count'));
        $this->assertSame(1, $this->preview(['group' => 'parents', 'residence' => 'Boarding'])->json('count'));
        $this->assertSame(1, $this->preview(['group' => 'parents', 'house_ids' => [$house->id]])->json('count'));

        $year = AcademicYear::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $term = Term::factory()->create(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'is_active' => true, 'name' => 'Term 2']);

        Attendance::create(['school_id' => $this->school->id, 'student_id' => $boy->id, 'term_id' => $term->id, 'academic_year_id' => $year->id,
            'class_id' => $this->f1->id, 'marked_by' => $this->admin->id, 'date' => today(), 'status' => 'absent']);
        $this->assertSame(1, $this->preview(['group' => 'parents', 'absent_today' => true])->json('count'));

        // Fees owing this term: 500 billed to Form 1, Boy One paid 500.
        $fc = DB::table('fee_categories')->insertGetId(['school_id' => $this->school->id, 'name' => 'Tuition', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('fee_schedules')->insert(['school_id' => $this->school->id, 'fee_category_id' => $fc, 'class_id' => $this->f1->id,
            'term_id' => $term->id, 'academic_year_id' => $year->id, 'amount' => 500, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $cat = FinanceCategory::factory()->create(['school_id' => $this->school->id]);
        DB::table('finance_payments')->insert(['school_id' => $this->school->id, 'finance_category_id' => $cat->id, 'term_id' => $term->id,
            'academic_year_id' => $year->id, 'student_id' => $boy->id, 'receipt_number' => 'RCP-1', 'payer_name' => 'x', 'amount' => 500,
            'payment_method' => 'cash', 'payment_date' => today(), 'recorded_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now()]);

        $owing = $this->preview(['group' => 'parents', 'owing_min' => 100], '{student_name} owes {balance} for {term}')->json();
        $this->assertSame(1, $owing['count']);
        $this->assertSame('Girl One owes '.$this->school->currency().' 500.00 for Term 2', $owing['samples'][0]['message']);
    }

    public function test_staff_and_custom_groups_and_unknown_placeholders(): void
    {
        Staff::factory()->create(['school_id' => $this->school->id, 'full_name' => 'Ama Owusu', 'phone_number' => '0244555001', 'department' => 'Science', 'status' => 'active']);
        Staff::factory()->create(['school_id' => $this->school->id, 'full_name' => 'Kojo Asante', 'phone_number' => '0244555002', 'department' => 'Arts', 'status' => 'active']);
        Staff::factory()->create(['school_id' => $this->school->id, 'full_name' => 'Left Already', 'phone_number' => '0244555003', 'status' => 'inactive']);

        $this->assertSame(2, $this->preview(['group' => 'staff'])->json('count'));
        $sci = $this->preview(['group' => 'staff', 'departments' => ['Science']], 'Hi {first_name}')->json();
        $this->assertSame(['Hi Ama'], array_column($sci['samples'], 'message'));

        $custom = $this->preview(['group' => 'custom', 'phones' => "0244 123 456, 0201234567\n0201234567; 999\n0244000111 0244000222"])->json();
        $this->assertSame([4, 1], [$custom['count'], $custom['skipped_count']]);

        $this->assertSame(['{balance}'], $this->preview(['group' => 'staff'], 'You owe {balance}')->json('unknown_placeholders'));
        $this->actingAs($this->admin)->postJson(route('admin.communication.sms.campaigns.store'),
            ['audience' => ['group' => 'staff'], 'message' => 'You owe {balance}'])->assertStatus(422);
    }

    public function test_campaign_sends_in_the_background_batched_and_tracks_progress(): void
    {
        $this->student('Kofi Mensah', $this->f1, '0244111111');
        $this->student('Yaw Boateng', $this->f1, '0244222222');
        $this->student('Esi Owusu', $this->f1, '0244333333');

        $res = $this->actingAs($this->admin)->postJson(route('admin.communication.sms.campaigns.store'),
            ['audience' => ['group' => 'parents'], 'message' => 'PTA meeting on Saturday at 10am.'])->assertOk();

        $campaign = SmsCampaign::firstOrFail();
        $this->assertSame(route('admin.communication.sms.campaigns.show', $campaign), $res->json('redirect'));
        $this->assertSame(['completed', 3, 3, 0, 3], [$campaign->status, $campaign->recipients_count, $campaign->sent_count, $campaign->failed_count, $campaign->credits]);
        $this->assertSame(3, SmsLog::where('sms_campaign_id', $campaign->id)->where('status', 'sent')->count());
        // One identical message → one Arkesel request carrying all three numbers.
        Http::assertSentCount(1);
        Http::assertSent(fn (HttpRequest $r) => count($r['recipients']) === 3);

        $this->get(route('admin.communication.sms.campaigns.show', $campaign))->assertOk()
            ->assertSee('PTA meeting on Saturday')->assertSee('Parent of Kofi Mensah');
        $this->getJson(route('admin.communication.sms.campaigns.status', $campaign))->assertOk()
            ->assertJson(['status' => 'completed', 'sent' => 3, 'percent' => 100]);
        $this->get(route('admin.communication.index'))->assertOk()->assertSee('Recent broadcasts')->assertSee('smsComposer(', false);
    }

    public function test_personalised_campaign_sends_each_their_own_text_and_records_failures(): void
    {
        $this->student('Kofi Mensah', $this->f1, '0244111111');
        $this->student('Yaw Boateng', $this->f1, '0244222222');
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['sms.arkesel.com/*' => fn (HttpRequest $r) => str_contains($r['message'], 'Yaw')
            ? Http::response(['status' => 'error'], 400) : Http::response(['status' => 'success'])]);

        $this->actingAs($this->admin)->postJson(route('admin.communication.sms.campaigns.store'),
            ['audience' => ['group' => 'parents'], 'message' => 'Hello, {first_name} resumes Monday.'])->assertOk();

        $campaign = SmsCampaign::firstOrFail();
        $this->assertTrue($campaign->personalised);
        $this->assertSame([1, 1, 'completed'], [$campaign->sent_count, $campaign->failed_count, $campaign->status]);
        $this->assertSame(['Hello, Kofi resumes Monday.' => 'sent', 'Hello, Yaw resumes Monday.' => 'failed'],
            $campaign->recipients()->orderBy('message')->pluck('status', 'message')->all());
    }

    public function test_quiet_hours_hold_the_campaign_and_single_texts_instead_of_dropping_them(): void
    {
        $this->school->setSetting('sms_quiet_hours_enabled', 'true');
        $this->school->setSetting('sms_quiet_start', '00:00');
        $this->school->setSetting('sms_quiet_end', '23:59');
        $this->student('Kofi Mensah', $this->f1, '0244111111');
        Queue::fake();

        $this->actingAs($this->admin)->postJson(route('admin.communication.sms.campaigns.store'),
            ['audience' => ['group' => 'parents'], 'message' => 'Hello'])->assertOk();
        $campaign = SmsCampaign::firstOrFail();
        $this->assertSame('waiting', $campaign->status);
        $this->assertNotNull($campaign->send_after);
        Queue::assertPushed(SendSmsCampaignChunkJob::class, fn ($job) => $job->delay !== null);

        // A one-off text (e.g. an absence alert) is queued for later, not logged as failed.
        $this->assertTrue(app(SmsService::class)->send('0244111111', 'Absent today', $this->school->fresh()));
        Queue::assertPushed(SendDeferredSmsJob::class, fn ($job) => $job->delay !== null && $job->phones === ['0244111111']);
        $this->assertSame(0, SmsLog::where('status', 'failed')->count());
        Http::assertNothingSent();
    }

    public function test_test_send_goes_to_my_phone_only_and_needs_permission(): void
    {
        $this->student('Kofi Mensah', $this->f1, '0244111111');

        $this->actingAs($this->admin)->postJson(route('admin.communication.sms.test'),
            ['audience' => ['group' => 'parents'], 'message' => 'Hi {first_name}'])->assertOk()->assertJson(['ok' => true]);
        Http::assertSent(fn (HttpRequest $r) => $r['recipients'] === ['+233244000999'] && $r['message'] === '[TEST] Hi Kofi');
        $this->assertSame(0, SmsCampaign::count());

        $teacher = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $teacher->assignRole('subject_teacher');
        $this->actingAs($teacher)->postJson(route('admin.communication.sms.preview'), ['audience' => ['group' => 'parents']])->assertForbidden();
        $this->actingAs($teacher)->postJson(route('admin.communication.sms.campaigns.store'),
            ['audience' => ['group' => 'parents'], 'message' => 'x'])->assertForbidden();
    }
}

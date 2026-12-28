<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Color;
use App\Models\House;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SchoolErpTest extends TestCase
{
    use RefreshDatabase;

    protected School $school;
    protected User $admin;
    protected User $headmaster;
    protected User $teacher;
    protected AcademicYear $year;
    protected Term $term;
    protected SchoolClass $class;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);

        $this->school = School::factory()->create([
            'name'      => 'Test SHS',
            'slug'      => 'test-shs',
            'is_active' => true,
        ]);

        $this->admin = User::factory()->create([
            'school_id' => $this->school->id,
            'is_active' => true,
        ]);
        $this->admin->assignRole('school_admin');

        $this->headmaster = User::factory()->create([
            'school_id' => $this->school->id,
            'is_active' => true,
        ]);
        $this->headmaster->assignRole('headmaster');

        $this->teacher = User::factory()->create([
            'school_id' => $this->school->id,
            'is_active' => true,
        ]);
        $this->teacher->assignRole('class_teacher');

        $this->year = AcademicYear::factory()->create([
            'school_id'  => $this->school->id,
            'is_active'  => true,
            'name'       => '2024/2025',
            'start_date' => '2024-09-01',
            'end_date'   => '2025-08-31',
        ]);

        $this->term = Term::factory()->create([
            'school_id'        => $this->school->id,
            'academic_year_id' => $this->year->id,
            'name'             => 'Term 1',
            'is_active'        => true,
        ]);

        $this->class = SchoolClass::factory()->create([
            'school_id'    => $this->school->id,
            'name'         => 'SHS 1',
            'is_active'    => true,
            'level'        => 'shs',
            'level_number' => 1,
        ]);

        // Set up tenant context for requests
        $this->withoutMiddleware(\App\Http\Middleware\SetActiveTenant::class);
    }

    // ─── Authentication ────────────────────────────────────────────────────

    /** @test */
    public function login_page_is_accessible(): void
    {
        $this->get(route('login'))->assertOk();
    }

    /** @test */
    public function admin_can_login_with_correct_credentials(): void
    {
        $this->post(route('login.post'), [
            'login'    => $this->admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));
    }

    /** @test */
    public function login_fails_with_wrong_password(): void
    {
        $this->post(route('login.post'), [
            'login'    => $this->admin->email,
            'password' => 'wrong_password',
        ])->assertSessionHasErrors();
    }

    /** @test */
    public function inactive_user_cannot_login(): void
    {
        $this->admin->update(['is_active' => false]);

        $this->post(route('login.post'), [
            'login'    => $this->admin->email,
            'password' => 'password',
        ])->assertSessionHasErrors();
    }

    // ─── Dashboard ─────────────────────────────────────────────────────────

    /** @test */
    public function dashboard_loads_for_authenticated_admin(): void
    {
        $this->actingAs($this->admin)
             ->get(route('admin.dashboard'))
             ->assertOk()
             ->assertViewIs('admin.dashboard.index');
    }

    /** @test */
    public function unauthenticated_user_redirected_to_login(): void
    {
        $this->get(route('admin.dashboard'))
             ->assertRedirect(route('login'));
    }

    // ─── Admission ─────────────────────────────────────────────────────────

    /** @test */
    public function admission_index_shows_student_list(): void
    {
        Student::factory()->count(5)->create([
            'school_id'       => $this->school->id,
            'class_id'        => $this->class->id,
            'academic_year_id'=> $this->year->id,
        ]);

        $this->actingAs($this->admin)
             ->get(route('admin.admission.index'))
             ->assertOk()
             ->assertViewIs('admin.admission.index')
             ->assertViewHas('studentData');
    }

    /** @test */
    public function student_can_be_admitted(): void
    {
        $studentUser = User::factory()->create(['school_id' => $this->school->id, 'is_active' => false]);
        $student = Student::factory()->create([
            'school_id'        => $this->school->id,
            'user_id'          => $studentUser->id,
            'class_id'         => $this->class->id,
            'academic_year_id' => $this->year->id,
            'admission_status' => 'documents_uploaded',
            'is_active'        => false,
        ]);

        $this->actingAs($this->admin)
             ->patch(route('admin.admission.update-status', $student), ['status' => 'admitted'])
             ->assertRedirect()
             ->assertSessionHas('success');

        $this->assertEquals('admitted', $student->fresh()->admission_status);
    }

    // ─── Houses ────────────────────────────────────────────────────────────

    /** @test */
    public function admin_can_create_a_house(): void
    {
        $color = Color::factory()->create(['school_id' => $this->school->id]);

        $this->actingAs($this->admin)
             ->post(route('admin.houses.store'), [
                 'name'     => 'Asante House',
                 'gender'   => 'male',
                 'capacity' => 80,
                 'color_id' => $color->id,
             ])
             ->assertRedirect(route('admin.houses.index'))
             ->assertSessionHas('success');

        $this->assertDatabaseHas('houses', [
            'name'      => 'Asante House',
            'school_id' => $this->school->id,
        ]);
    }

    /** @test */
    public function house_closes_automatically_when_full(): void
    {
        $house = House::factory()->create([
            'school_id'     => $this->school->id,
            'capacity'      => 2,
            'current_count' => 1,
            'is_closed'     => false,
        ]);

        $house->increment('current_count');

        $this->assertTrue($house->fresh()->is_closed);
    }

    // ─── Grades ────────────────────────────────────────────────────────────

    /** @test */
    public function teacher_can_enter_grades(): void
    {
        $student = Student::factory()->create([
            'school_id' => $this->school->id,
            'class_id'  => $this->class->id,
            'is_active' => true,
        ]);
        $subject = Subject::factory()->create([
            'school_id' => $this->school->id,
            'type'      => 'core',
        ]);
        $student->subjects()->attach($subject->id, ['class_id' => $this->class->id, 'subject_type' => 'core']);

        $this->actingAs($this->teacher)
             ->post(route('admin.grades.store'), [
                 'class_id'         => $this->class->id,
                 'subject_id'       => $subject->id,
                 'term_id'          => $this->term->id,
                 'academic_year_id' => $this->year->id,
                 'grades'           => [
                     $student->id => ['class_score' => 25, 'exam_score' => 55],
                 ],
             ])
             ->assertRedirect()
             ->assertSessionHas('success');

        $this->assertDatabaseHas('grades', [
            'student_id'  => $student->id,
            'total_score' => 80,
            'grade'       => 'A1',
        ]);
    }

    /** @test */
    public function locked_grades_cannot_be_overwritten(): void
    {
        $student = Student::factory()->create(['school_id' => $this->school->id, 'class_id' => $this->class->id]);
        $subject = Subject::factory()->create(['school_id' => $this->school->id]);
        $student->subjects()->attach($subject->id, ['class_id' => $this->class->id, 'subject_type' => 'core']);

        \App\Models\Grade::factory()->create([
            'school_id'        => $this->school->id,
            'student_id'       => $student->id,
            'class_id'         => $this->class->id,
            'subject_id'       => $subject->id,
            'term_id'          => $this->term->id,
            'academic_year_id' => $this->year->id,
            'class_score'      => 28,
            'exam_score'       => 65,
            'grade'            => 'A1',
            'is_locked'        => true,
        ]);

        $this->actingAs($this->teacher)
             ->post(route('admin.grades.store'), [
                 'class_id'         => $this->class->id,
                 'subject_id'       => $subject->id,
                 'term_id'          => $this->term->id,
                 'academic_year_id' => $this->year->id,
                 'grades'           => [$student->id => ['class_score' => 5, 'exam_score' => 10]],
             ])
             ->assertRedirect();

        // Grade should still be A1
        $this->assertEquals('A1', \App\Models\Grade::where('student_id', $student->id)->value('grade'));
    }

    // ─── Finance ───────────────────────────────────────────────────────────

    /** @test */
    public function finance_receipt_numbers_are_sequential_per_school(): void
    {
        $cat = \App\Models\FinanceCategory::factory()->create([
            'school_id' => $this->school->id,
            'type'      => 'income',
        ]);
        $student = Student::factory()->create([
            'school_id' => $this->school->id,
            'class_id'  => $this->class->id,
        ]);

        $this->actingAs($this->admin);
        app()->instance('current_school_id', $this->school->id);
        app()->instance('current_school', $this->school);

        $service = app(\App\Services\FinanceService::class);

        $p1 = $service->recordPayment([
            'school_id'           => $this->school->id,
            'finance_category_id' => $cat->id,
            'term_id'             => $this->term->id,
            'academic_year_id'    => $this->year->id,
            'payer_name'          => 'Test Parent',
            'student_id'          => $student->id,
            'amount'              => 500,
            'payment_method'      => 'cash',
            'payment_date'        => today()->toDateString(),
        ]);

        $p2 = $service->recordPayment([
            'school_id'           => $this->school->id,
            'finance_category_id' => $cat->id,
            'term_id'             => $this->term->id,
            'academic_year_id'    => $this->year->id,
            'payer_name'          => 'Another Parent',
            'student_id'          => $student->id,
            'amount'              => 250,
            'payment_method'      => 'mtn_momo',
            'payment_date'        => today()->toDateString(),
        ]);

        $year = now()->year;
        $this->assertEquals("RCP-{$year}-00001", $p1->receipt_number);
        $this->assertEquals("RCP-{$year}-00002", $p2->receipt_number);
    }

    // ─── Inventory ─────────────────────────────────────────────────────────

    /** @test */
    public function inventory_fifo_issues_from_oldest_batch_first(): void
    {
        $this->actingAs($this->admin);
        app()->instance('current_school_id', $this->school->id);

        $cat  = \App\Models\InventoryCategory::factory()->create(['school_id' => $this->school->id]);
        $item = \App\Models\InventoryItem::factory()->create([
            'school_id'             => $this->school->id,
            'inventory_category_id' => $cat->id,
            'reorder_level'         => 5,
        ]);

        $b1 = \App\Models\InventoryBatch::factory()->create([
            'school_id'           => $this->school->id,
            'inventory_item_id'   => $item->id,
            'quantity_received'   => 10,
            'quantity_remaining'  => 10,
            'received_date'       => now()->subDays(10)->toDateString(),
        ]);
        $b2 = \App\Models\InventoryBatch::factory()->create([
            'school_id'           => $this->school->id,
            'inventory_item_id'   => $item->id,
            'quantity_received'   => 20,
            'quantity_remaining'  => 20,
            'received_date'       => now()->subDays(5)->toDateString(),
        ]);

        $service = app(\App\Services\InventoryService::class);
        $service->issueStock([
            'inventory_item_id' => $item->id,
            'quantity_issued'   => 12,
            'recipient_name'    => 'Test Dept',
            'recipient_type'    => 'department',
            'issued_date'       => today()->toDateString(),
        ]);

        // FIFO: should exhaust b1 (10) and take 2 from b2
        $this->assertEquals(0, $b1->fresh()->quantity_remaining);
        $this->assertEquals(18, $b2->fresh()->quantity_remaining);
    }

    /** @test */
    public function inventory_throws_when_insufficient_stock(): void
    {
        $this->actingAs($this->admin);
        app()->instance('current_school_id', $this->school->id);

        $cat  = \App\Models\InventoryCategory::factory()->create(['school_id' => $this->school->id]);
        $item = \App\Models\InventoryItem::factory()->create(['school_id' => $this->school->id, 'inventory_category_id' => $cat->id]);

        \App\Models\InventoryBatch::factory()->create([
            'school_id' => $this->school->id,
            'inventory_item_id' => $item->id,
            'quantity_received' => 5,
            'quantity_remaining' => 5,
            'received_date' => today()->toDateString(),
        ]);

        $this->expectException(\RuntimeException::class);
        app(\App\Services\InventoryService::class)->issueStock([
            'inventory_item_id' => $item->id,
            'quantity_issued'   => 100,
            'recipient_name'    => 'Test',
            'recipient_type'    => 'department',
            'issued_date'       => today()->toDateString(),
        ]);
    }

    // ─── Attendance ────────────────────────────────────────────────────────

    /** @test */
    public function teacher_can_mark_attendance(): void
    {
        $students = Student::factory()->count(3)->create([
            'school_id' => $this->school->id,
            'class_id'  => $this->class->id,
            'is_active' => true,
        ]);

        $payload = [
            'class_id'         => $this->class->id,
            'date'             => today()->toDateString(),
            'term_id'          => $this->term->id,
            'academic_year_id' => $this->year->id,
            'attendance'       => $students->mapWithKeys(fn($s) => [
                $s->id => ['status' => 'present', 'notes' => null],
            ])->toArray(),
        ];

        $this->actingAs($this->teacher)
             ->post(route('admin.attendance.mark'), $payload)
             ->assertRedirect()
             ->assertSessionHas('success');

        $this->assertEquals(3, \App\Models\Attendance::whereDate('date', today())
            ->where('status', 'present')->count());
    }

    // ─── Multi-Tenancy ─────────────────────────────────────────────────────

    /** @test */
    public function school_scoping_prevents_cross_school_data_access(): void
    {
        $otherSchool = School::factory()->create(['name' => 'Other School', 'slug' => 'other']);
        $otherAdmin  = User::factory()->create(['school_id' => $otherSchool->id, 'is_active' => true]);
        $otherAdmin->assignRole('school_admin');

        $student = Student::factory()->create([
            'school_id' => $this->school->id,
            'class_id'  => $this->class->id,
        ]);

        // Other school admin cannot see this student's profile
        $this->actingAs($otherAdmin)
             ->get(route('admin.admission.show', $student))
             ->assertNotFound();
    }

    /** @test */
    public function super_admin_can_see_all_schools_data(): void
    {
        $superAdmin = User::factory()->create(['school_id' => null, 'is_active' => true]);
        $superAdmin->assignRole('super_admin');

        // Super admin dashboard should load without school context
        $this->actingAs($superAdmin)
             ->get(route('admin.dashboard'))
             ->assertOk();
    }

    /** @test */
    public function super_admin_without_school_is_sent_to_schools_list_from_school_pages(): void
    {
        $superAdmin = User::factory()->create(['school_id' => null, 'is_active' => true]);
        $superAdmin->assignRole('super_admin');

        $this->actingAs($superAdmin)
             ->get(route('admin.settings.index'))
             ->assertRedirect(route('super_admin.schools.index'));

        $this->get(route('super_admin.schools.index'))->assertOk();
    }

    // ─── GES Grade Scale ───────────────────────────────────────────────────

    /** @test */
    public function ges_grade_scale_is_correctly_computed(): void
    {
        $this->actingAs($this->teacher);
        $service = app(\App\Services\GradingService::class);
        $student = Student::factory()->create([
            'school_id' => $this->school->id,
            'class_id'  => $this->class->id,
        ]);
        $subject = Subject::factory()->create(['school_id' => $this->school->id]);

        $cases = [
            [28, 67, 'A1'], // 95
            [25, 50, 'B2'], // 75
            [20, 45, 'B3'], // 65
            [18, 44, 'C4'], // 62
            [15, 42, 'C5'], // 57
            [12, 40, 'C6'], // 52
            [10, 38, 'D7'], // 48
            [8,  35, 'E8'], // 43
            [5,  20, 'F9'], // 25
        ];

        foreach ($cases as [$cs, $es, $expected]) {
            $grade = $service->saveGrade([
                'student_id'       => $student->id,
                'subject_id'       => $subject->id,
                'class_id'         => $this->class->id,
                'term_id'          => $this->term->id,
                'academic_year_id' => $this->year->id,
                'class_score'      => $cs,
                'exam_score'       => $es,
            ]);
            $this->assertEquals($expected, $grade->grade, "Score {$cs}+{$es}=".($cs+$es)." should be {$expected}");
        }
    }

    // ─── SMS Service ───────────────────────────────────────────────────────

    /** @test */
    public function sms_service_logs_every_send_attempt(): void
    {
        $this->actingAs($this->admin);
        app()->instance('current_school_id', $this->school->id);
        app()->instance('current_school', $this->school);

        // Mock HTTP to avoid real API calls
        \Illuminate\Support\Facades\Http::fake([
            '*' => \Illuminate\Support\Facades\Http::response(['status' => 'success'], 200),
        ]);

        $service = app(\App\Services\SmsService::class);
        $service->send('0244000001', 'Test message', $this->school);

        $this->assertDatabaseHas('sms_logs', [
            'recipient_phone' => '0244000001',
            'message'         => 'Test message',
        ]);
    }

    // ─── API ───────────────────────────────────────────────────────────────

    /** @test */
    public function api_login_returns_token(): void
    {
        $response = $this->postJson(route('api.v1.auth.login'), [
            'login'    => $this->admin->email,
            'password' => 'password',
        ]);

        $response->assertOk()->assertJsonStructure(['token', 'token_type', 'user']);
    }

    /** @test */
    public function api_requires_authentication(): void
    {
        $this->getJson(route('api.v1.students.index'))
             ->assertUnauthorized();
    }

    /** @test */
    public function api_students_endpoint_returns_paginated_list(): void
    {
        Student::factory()->count(5)->create([
            'school_id' => $this->school->id,
            'class_id'  => $this->class->id,
        ]);

        $token = $this->admin->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$token}")
             ->getJson(route('api.v1.students.index'))
             ->assertOk()
             ->assertJsonStructure(['data', 'total', 'per_page']);
    }

    // ─── Letter Reference Numbers ───────────────────────────────────────────

    /** @test */
    public function letter_reference_numbers_are_sequential(): void
    {
        $this->actingAs($this->admin);

        $year = now()->year;

        $this->post(route('admin.letters.store'), [
            'subject'             => 'First Letter',
            'letter_type'         => 'incoming',
            'sender_name'         => 'Test Sender',
            'sender_type'         => 'parent',
            'received_date'       => today()->toDateString(),
            'priority'            => 'normal',
            'notification_method' => 'none',
        ])->assertRedirect();

        $this->post(route('admin.letters.store'), [
            'subject'             => 'Second Letter',
            'letter_type'         => 'incoming',
            'sender_name'         => 'Another Sender',
            'sender_type'         => 'parent',
            'received_date'       => today()->toDateString(),
            'priority'            => 'normal',
            'notification_method' => 'none',
        ])->assertRedirect();

        $this->assertDatabaseHas('letters', ['reference_number' => "LTR-{$year}-00001"]);
        $this->assertDatabaseHas('letters', ['reference_number' => "LTR-{$year}-00002"]);
    }

    /** @test */
    public function letter_with_auto_detect_category_is_saved_and_sender_matches_guardian(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('admin.letters.store'), [
            'subject'             => 'School fees payment plan',
            'letter_type'         => 'incoming',
            'letter_category'     => '',              // "Auto-detect" in the form
            'sender_name'         => 'Kwame Asante',
            'sender_type'         => 'parent',
            'received_date'       => today()->toDateString(),
            'priority'            => 'normal',
            'notification_method' => 'none',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertNotNull(\App\Models\Letter::sole()->letter_category);

        $student = Student::factory()->create(['school_id' => $this->school->id, 'is_active' => true, 'full_name' => 'Ama Owusu']);
        \App\Models\Guardian::create([
            'school_id' => $this->school->id, 'student_id' => $student->id,
            'name' => 'Yaw Owusu', 'phone_number' => '0244000111', 'relationship' => 'father',
        ]);

        $this->getJson(route('admin.letters.match-sender', ['name' => 'yaw owusu']))
             ->assertOk()->assertJsonFragment(['id' => $student->id]);
    }

    /** @test */
    public function sender_is_told_when_an_incoming_letter_is_received(): void
    {
        $sms = new \Tests\Support\FakeSmsService();
        $this->app->instance(\App\Services\SmsService::class, $sms);
        \Illuminate\Support\Facades\Mail::fake();
        $this->actingAs($this->admin);

        $base = [
            'letter_type' => 'incoming', 'sender_name' => 'Kofi Boateng', 'sender_type' => 'parent',
            'sender_phone' => '0244123456', 'sender_email' => 'kofi@example.com',
            'received_date' => today()->toDateString(), 'priority' => 'normal', 'notification_method' => 'both',
        ];

        $this->post(route('admin.letters.store'), $base + ['subject' => 'Request for transcript'])->assertRedirect();

        $letter = \App\Models\Letter::sole();
        $this->assertCount(1, $sms->sent);
        $this->assertStringContainsString($letter->reference_number, $sms->sent[0]['message']);
        $this->assertStringContainsString('received your letter', $sms->sent[0]['message']);

        // Outgoing letters and "none" send nothing.
        $this->post(route('admin.letters.store'), array_merge($base, ['subject' => 'Our reply', 'letter_type' => 'outgoing']))->assertRedirect();
        $this->post(route('admin.letters.store'), array_merge($base, ['subject' => 'No notice', 'notification_method' => 'none']))->assertRedirect();
        $this->assertCount(1, $sms->sent);
    }

    /** @test */
    public function letter_attachment_is_streamed_from_private_disk(): void
    {
        \Illuminate\Support\Facades\Storage::fake('private');
        $this->actingAs($this->admin);

        $this->post(route('admin.letters.store'), [
            'subject'             => 'Attached letter',
            'letter_type'         => 'incoming',
            'sender_name'         => 'Sender',
            'sender_type'         => 'parent',
            'received_date'       => today()->toDateString(),
            'priority'            => 'normal',
            'notification_method' => 'none',
            'attachments'         => [\Illuminate\Http\UploadedFile::fake()->create('scan.pdf', 20, 'application/pdf')],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $attachment = \App\Models\LetterAttachment::sole();
        $this->get(route('admin.letters.attachment.serve', $attachment))->assertOk();
    }

    /** @test */
    public function letters_desk_and_detail_pages_render_and_status_moves_by_json(): void
    {
        \Illuminate\Support\Facades\Storage::fake('private');
        $this->actingAs($this->admin);

        $base = [
            'letter_type' => 'incoming', 'sender_type' => 'parent', 'received_date' => today()->toDateString(),
            'priority' => 'high', 'notification_method' => 'none', 'letter_category' => 'request',
        ];
        $this->post(route('admin.letters.store'), $base + [
            'subject' => 'Request for transcript', 'sender_name' => 'Ama Mensah',
            'description' => 'Please send my ward transcript.',
            'attachments' => [\Illuminate\Http\UploadedFile::fake()->image('scan.jpg')],
        ])->assertSessionHasNoErrors();
        $this->post(route('admin.letters.store'), $base + [
            'subject' => 'Private matter', 'sender_name' => 'Kofi Boateng',
            'description' => 'TOP-SECRET-DETAILS', 'confidential' => 1,
        ])->assertSessionHasNoErrors();

        // Desk: renders both, never leaks a confidential description into the page data
        $this->get(route('admin.letters.index'))
            ->assertOk()
            ->assertSee('Correspondence desk')
            ->assertSee('Request for transcript')
            ->assertSee('Please send my ward transcript.')
            ->assertDontSee('TOP-SECRET-DETAILS');

        $letter = \App\Models\Letter::where('subject', 'Request for transcript')->firstOrFail();
        $this->postJson(route('admin.letters.comments.store', $letter), ['body' => 'Checking records'])->assertOk();

        $this->get(route('admin.letters.show', $letter))
            ->assertOk()
            ->assertSee('Please send my ward transcript.')
            ->assertSee('Checking records')
            ->assertSee('scan.jpg')
            ->assertSee('Update status');

        // Board drag-and-drop / drawer use the JSON status endpoint
        $this->patchJson(route('admin.letters.status', $letter), ['status' => 'under_review'])
            ->assertOk()->assertJson(['success' => true, 'status' => 'under_review']);
        $this->assertSame('under_review', $letter->fresh()->status);
    }

    /** @test */
    public function log_letter_page_renders_flags_follow_ups_and_honours_after_save_choice(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('admin.letters.create'))->assertOk()->assertSee('Log a letter')->assertSee('LTR-' . now()->year . '-00001');

        $base = [
            'letter_type' => 'incoming', 'sender_type' => 'parent', 'received_date' => today()->toDateString(),
            'priority' => 'normal', 'notification_method' => 'none', 'sender_name' => 'Ama Mensah',
            'sender_phone' => '0244000111', 'confidential' => 0,
        ];
        $this->post(route('admin.letters.store'), $base + ['subject' => 'First letter', 'after' => 'another'])
            ->assertRedirect(route('admin.letters.create'));
        $first = \App\Models\Letter::where('subject', 'First letter')->firstOrFail();

        // The duplicate check now receives the field names the service actually reads
        $this->getJson(route('admin.letters.check-duplicate', ['sender_phone' => '0244000111']))
            ->assertOk()->assertJson(['reference_number' => $first->reference_number, 'id' => $first->id]);

        // Recent sender shows up for autofill on the next visit
        $this->get(route('admin.letters.create'))->assertSee('0244000111');

        $res = $this->post(route('admin.letters.store'), $base + ['subject' => 'Follow-up letter', 'duplicate_of_id' => $first->id, 'after' => 'view']);
        $second = \App\Models\Letter::where('subject', 'Follow-up letter')->firstOrFail();
        $res->assertRedirect(route('admin.letters.show', $second));
        $this->assertSame($first->id, (int) $second->duplicate_of_id);
    }

    /** @test */
    public function letter_settings_drive_numbering_deadlines_routing_and_messages(): void
    {
        $this->actingAs($this->admin);
        $this->get(route('admin.letters.settings'))->assertOk()->assertSee('Letter settings')->assertSee('Response deadlines');

        $base = [
            'sla' => ['urgent' => 12, 'high' => 48, 'normal' => 96, 'low' => 200], 'escalate_sms' => 0, 'escalate_every' => 12,
            'ref_prefix' => 'cor', 'ref_digits' => 4, 'ref_reset' => 'never', 'auto_notify' => 1, 'receipt_enabled' => 0,
            'receipt_sms' => 'Hi {sender}, {school} got your letter {ref}.', 'update_sms' => '{ref} is now {status}. {note}',
            'default_assignee' => $this->admin->id, 'signatory_name' => 'K. Asante', 'signatory_title' => 'Headmaster', 'closing' => 'Yours sincerely,',
        ];

        // A rule with no condition is rejected
        $this->put(route('admin.letters.settings.update'), $base + ['rules' => [['name' => 'Catch all', 'is_active' => 1, 'set_priority' => 'high']]])
            ->assertSessionHasErrors('rules.0.keyword');

        $this->put(route('admin.letters.settings.update'), $base + ['rules' => [
            ['name' => 'Fees to teacher', 'is_active' => 1, 'keyword' => 'fees', 'assign_to_user_id' => $this->teacher->id, 'set_category' => 'financial'],
        ]])->assertRedirect(route('admin.letters.settings'))->assertSessionHasNoErrors();

        $this->assertSame(1, \App\Models\LetterRoutingRule::count());
        $cfg = \App\Services\LetterSettings::for($this->school->fresh());
        $this->assertSame(12, $cfg->slaFor('urgent'));
        $this->assertSame('COR-0001', $cfg->formatRef(1));
        $this->assertFalse($cfg->receiptEnabled());

        $post = fn ($subject) => $this->post(route('admin.letters.store'), [
            'subject' => $subject, 'letter_type' => 'incoming', 'sender_type' => 'parent', 'sender_name' => 'Ama',
            'sender_phone' => '0244000111', 'received_date' => today()->toDateString(), 'priority' => 'urgent', 'notification_method' => 'sms',
        ])->assertSessionHasNoErrors();
        $post('School fees arrears');
        $post('Visiting day');

        $fees  = \App\Models\Letter::where('subject', 'School fees arrears')->firstOrFail();
        $visit = \App\Models\Letter::where('subject', 'Visiting day')->firstOrFail();
        $this->assertSame('COR-0001', $fees->reference_number);
        $this->assertSame('COR-0002', $visit->reference_number);
        $this->assertTrue($fees->sla_deadline->equalTo(today()->addHours(12)));
        $this->assertSame($this->teacher->id, (int) $fees->assigned_to);     // routing rule
        $this->assertSame('financial', $fees->letter_category);
        $this->assertSame($this->admin->id, (int) $visit->assigned_to);      // default owner

        $this->assertSame('Hi Ama, ' . $this->school->name . ' got your letter COR-0001.', $cfg->receiptSms($fees));
        $fees->forceFill(['status' => 'approved', 'response_note' => null])->save();
        $this->assertSame('COR-0001 is now Approved.', $cfg->updateSms($fees));

        // Move open letters to new deadlines
        $this->put(route('admin.letters.settings.update'), array_merge($base, ['sla' => ['urgent' => 30, 'high' => 48, 'normal' => 96, 'low' => 200]]) + [
            'reapply_sla' => 1, 'rules' => [],
        ])->assertSessionHasNoErrors();
        $this->assertTrue($visit->fresh()->sla_deadline->equalTo(today()->addHours(30)));
        $this->assertSame(0, \App\Models\LetterRoutingRule::count());

        // Staff who manage letters can view, but not change, the settings
        $this->teacher->givePermissionTo('manage_letters');
        $this->actingAs($this->teacher)->get(route('admin.letters.settings'))->assertOk()->assertSee('Only the head or a school admin');
        $this->actingAs($this->teacher)->put(route('admin.letters.settings.update'), $base)->assertForbidden();
    }

    /** @test */
    public function letter_reports_page_renders_kpis_filters_and_exports_csv(): void
    {
        $this->actingAs($this->admin);
        $base = ['letter_type' => 'incoming', 'sender_type' => 'parent', 'notification_method' => 'none', 'priority' => 'urgent'];
        $this->post(route('admin.letters.store'), $base + ['subject' => 'Fees query', 'sender_name' => 'Ama', 'letter_category' => 'financial',
            'received_date' => today()->subDays(5)->toDateString()])->assertSessionHasNoErrors();
        $this->post(route('admin.letters.store'), $base + ['subject' => 'Secret matter', 'sender_name' => 'Kofi', 'letter_category' => 'complaint',
            'received_date' => today()->subDays(2)->toDateString(), 'confidential' => 1])->assertSessionHasNoErrors();
        $this->post(route('admin.letters.store'), $base + ['subject' => 'Old one', 'sender_name' => 'Yaw', 'letter_category' => 'request',
            'received_date' => today()->subDays(200)->toDateString()])->assertSessionHasNoErrors();

        // Answer the fees letter late (urgent = 24 h deadline)
        $fees = \App\Models\Letter::where('subject', 'Fees query')->firstOrFail();
        $fees->forceFill(['status' => 'responded', 'responded_by' => $this->admin->id, 'responded_at' => now()])->save();

        $res = $this->get(route('admin.letters.analytics', ['range' => '30d']))->assertOk()
            ->assertSee('Letter reports')->assertSee('Letters over time')->assertSee('Workload by staff');
        $kpis = $res->viewData('kpis');
        $this->assertSame(2, $kpis['received']['now']);
        $this->assertSame(1, $kpis['resolved']['now']);
        $this->assertSame(0, $kpis['onTime']['now']);            // answered after its deadline
        $this->assertSame(2, $kpis['openNow']);                   // the confidential one + the 200-day-old one
        $this->assertSame(2, $kpis['overdueNow']);

        // Category filter and the legacy ?months= link both work
        $this->assertSame(1, $this->get(route('admin.letters.analytics', ['range' => '30d', 'category' => 'financial']))->viewData('kpis')['received']['now']);
        $this->assertSame(3, $this->get(route('admin.letters.analytics', ['months' => 12]))->viewData('kpis')['received']['now']);
        $this->get(route('admin.letters.analytics', ['range' => 'custom', 'from' => 'nonsense']))->assertOk();

        $csv = $this->get(route('admin.letters.analytics.export', ['range' => '30d']))->assertOk()->streamedContent();
        $this->assertStringContainsString('Fees query', $csv);
        $this->assertStringContainsString('Late', $csv);
        $this->assertStringNotContainsString('Secret matter', $csv);
        $this->assertStringNotContainsString('Old one', $csv);
    }

    /** @test */
    public function letter_templates_page_saves_toggles_deletes_and_renders_spaced_placeholders(): void
    {
        $this->actingAs($this->admin);
        $this->post(route('admin.letters.store'), [
            'subject' => 'Transfer request', 'letter_type' => 'incoming', 'sender_type' => 'parent', 'sender_name' => 'Ama Owusu',
            'received_date' => today()->toDateString(), 'priority' => 'normal', 'notification_method' => 'none',
        ])->assertSessionHasNoErrors();
        $letter = \App\Models\Letter::where('subject', 'Transfer request')->firstOrFail();

        $this->get(route('admin.letters.templates.index'))->assertOk()->assertSee('Response templates')->assertSee('Starter library');

        $o = '{' . '{'; $c = '}' . '}';
        $body = "Dear {$o} sender_name {$c}, ref {$o}reference{$c} - {$o}unknown_key{$c}";
        $this->post(route('admin.letters.templates.store'), [
            'name' => 'Ack', 'letter_category' => 'request', 'letter_type' => '', 'body' => $body, 'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $tpl = \App\Models\LetterTemplate::where('name', 'Ack')->firstOrFail();
        $this->assertNull($tpl->letter_type);

        $this->getJson(route('admin.letters.templates.render', $tpl) . '?letter_id=' . $letter->id)
            ->assertOk()
            ->assertJson(['body' => "Dear Ama Owusu, ref {$letter->reference_number} - {$o}unknown_key{$c}"]);

        $this->get(route('admin.letters.templates.index', ['open' => $tpl->id]))->assertOk()->assertSee('Ack');

        // Toggle (deactivate) keeps the body and redirects back with the template open
        $this->put(route('admin.letters.templates.update', $tpl), [
            '_toggle' => 1, 'name' => 'Ack', 'letter_category' => 'request', 'letter_type' => '', 'body' => $body, 'is_active' => 0,
        ])->assertRedirect(route('admin.letters.templates.index', ['open' => $tpl->id]));
        $this->assertFalse($tpl->fresh()->is_active);
        $this->assertSame($body, $tpl->fresh()->body);

        // A failed save re-opens the editor with the typed values
        $this->from(route('admin.letters.templates.index'))
            ->put(route('admin.letters.templates.update', $tpl), ['_editing' => $tpl->id, 'name' => '', 'body' => 'Half-typed reply'])
            ->assertSessionHasErrors('name');
        $this->get(route('admin.letters.templates.index'))->assertSee('Half-typed reply');

        $this->delete(route('admin.letters.templates.destroy', $tpl))->assertRedirect(route('admin.letters.templates.index'));
        $this->assertDatabaseMissing('letter_templates', ['id' => $tpl->id]);
    }

    /** @test */
    public function edit_letter_updates_sender_moves_deadline_and_enforces_status_rights(): void
    {
        $this->actingAs($this->admin);
        $this->post(route('admin.letters.store'), [
            'subject' => 'Edit me', 'letter_type' => 'incoming', 'sender_type' => 'parent', 'sender_name' => 'Kofi',
            'received_date' => today()->toDateString(), 'priority' => 'normal', 'notification_method' => 'none',
        ])->assertSessionHasNoErrors();
        $letter = \App\Models\Letter::where('subject', 'Edit me')->firstOrFail();

        $this->get(route('admin.letters.edit', $letter))->assertOk()->assertSee('Edit letter')->assertSee('Changes');

        $payload = [
            'subject' => 'Edit me', 'status' => 'received', 'priority' => 'urgent', 'notification_method' => 'sms',
            'letter_category' => 'request', 'sender_name' => 'Kofi Boateng', 'sender_type' => 'parent',
            'sender_phone' => '0244555666', 'received_date' => today()->toDateString(), 'recalc_sla' => 1,
        ];
        $this->put(route('admin.letters.update', $letter), $payload)->assertRedirect(route('admin.letters.show', $letter));
        $letter->refresh();
        $this->assertSame('Kofi Boateng', $letter->sender_name);
        $this->assertSame('0244555666', $letter->sender_phone);
        $this->assertTrue($letter->sla_deadline->equalTo(today()->addHours(24)));   // urgent = 24h from the letter date

        // A staff member with manage_letters but no head/admin role cannot decide via the edit page
        $this->teacher->givePermissionTo('manage_letters');
        $this->actingAs($this->teacher)
            ->put(route('admin.letters.update', $letter), ['status' => 'approved'] + $payload)
            ->assertSessionHasErrors('status');
        $this->assertSame('received', $letter->fresh()->status);

        // The reply composer on the show page still saves with its partial payload
        $this->actingAs($this->admin)->put(route('admin.letters.update', $letter), [
            'subject' => 'Edit me', 'status' => 'received', 'priority' => 'urgent', 'notification_method' => 'sms', 'body_html' => 'Dear Kofi',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Dear Kofi', $letter->fresh()->body_html);
        $this->assertSame('Kofi Boateng', $letter->fresh()->sender_name);
    }
}

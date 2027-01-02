<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Book;
use App\Models\BookBorrowing;
use App\Models\BookCopy;
use App\Models\FinancePayment;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Library: one label per copy, the lending desk, fine receipts, clearance, and the parent-message gate. */
class LibraryCopiesDeskFinesTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    private SchoolClass $class;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RolesPermissionsSeeder']);
        $this->school = School::factory()->create(['is_active' => true, 'name' => 'Test SHS']);
        $this->admin = User::factory()->create(['school_id' => $this->school->id, 'is_active' => true]);
        $this->admin->assignRole('school_admin');
        $this->class = SchoolClass::factory()->create(['school_id' => $this->school->id, 'name' => '3 Sci A', 'level_number' => 3, 'is_active' => true]);
        $this->actingAs($this->admin, 'web');
    }

    private function student(string $name, string $index): Student
    {
        return Student::factory()->create(['school_id' => $this->school->id, 'is_active' => true, 'class_id' => $this->class->id, 'full_name' => $name, 'index_number' => $index]);
    }

    private function addBook(string $title, int $copies, array $extra = []): Book
    {
        $this->postJson(route('admin.library.books.store'), ['title' => $title, 'author' => 'A. Writer', 'quantity' => $copies] + $extra)->assertOk();

        return Book::where('title', $title)->firstOrFail();
    }

    public function test_every_copy_gets_its_own_label_and_copy_counts_follow_quantity(): void
    {
        $book = $this->addBook('Core Maths 3', 3, ['isbn' => '9789988000001']);
        $this->assertSame(3, $book->copies()->count());
        $codes = $book->copies()->pluck('barcode');
        $this->assertSame(3, $codes->unique()->count());
        $this->assertStringStartsWith($book->barcode.'-', $codes->first());

        // add copies in one go
        $this->postJson(route('admin.library.books.copies.store', $book), ['count' => 4])->assertOk();
        $this->assertSame(7, $book->fresh()->quantity);
        $this->assertSame(7, $book->copies()->whereIn('status', BookCopy::ON_SHELF)->count());

        // lowering the quantity retires spare copies, never a copy out on loan
        $book->update(['quantity' => 5]);
        $this->assertSame(5, $book->copies()->whereIn('status', BookCopy::ON_SHELF)->count());
        $this->assertSame(2, $book->copies()->where('status', BookCopy::WITHDRAWN)->count());

        // a lost copy leaves the shelf and the count
        $copy = $book->copies()->where('status', BookCopy::AVAILABLE)->first();
        $this->putJson(route('admin.library.copies.update', $copy), ['status' => 'lost', 'notes' => 'Not found'])->assertOk();
        $this->assertSame(4, $book->fresh()->quantity);

        // ISBN scan finds the existing title instead of making a duplicate
        $this->getJson(route('admin.library.books.isbn-check', ['isbn' => '978-9988-000001']))->assertJsonPath('book.id', $book->id);

        // label sheet shows unprinted copies and can mark them printed
        $shelfCode = $book->copies()->whereIn('status', BookCopy::ON_SHELF)->value('barcode');
        $this->get(route('admin.library.books.labels'))->assertOk()->assertSee($shelfCode)->assertSee('Core Maths 3')->assertDontSee($copy->barcode);
        $ids = $book->copies()->whereIn('status', BookCopy::ON_SHELF)->pluck('id')->all();
        $this->postJson(route('admin.library.books.labels.printed'), ['copy_ids' => $ids])->assertOk();
        $this->get(route('admin.library.books.labels'))->assertOk()->assertSee('every copy has been printed already');
        $this->get(route('admin.library.books.labels', ['book_ids' => [$book->id], 'only_new' => 0]))->assertSee($shelfCode);
    }

    public function test_lending_desk_scans_card_then_books_to_lend_and_return(): void
    {
        $ama = $this->student('Ama Test', 'IDX001');
        $kofi = $this->student('Kofi Test', 'IDX002');
        $book = $this->addBook('Physics Made Easy', 2, ['replacement_cost' => 80]);
        [$c1, $c2] = $book->copies()->get()->all();

        $this->get(route('admin.library.desk'))->assertOk()->assertSee('Lending desk');

        // scanning a book with nobody chosen asks for the borrower
        $this->postJson(route('admin.library.desk.scan'), ['code' => $c1->barcode])->assertStatus(422)->assertJsonPath('action', 'need_borrower');

        // ID card QR picks the borrower
        $this->postJson(route('admin.library.desk.scan'), ['code' => 'STUDENT:IDX001:'.$this->school->id])
            ->assertOk()->assertJsonPath('action', 'borrower')->assertJsonPath('borrower.name', 'Ama Test');

        // scan the copy: lent, that exact copy goes out
        $this->postJson(route('admin.library.desk.scan'), ['code' => $c1->barcode, 'borrower_type' => 'student', 'borrower_id' => $ama->id, 'days' => 7])
            ->assertOk()->assertJsonPath('action', 'lent')->assertJsonPath('borrower.loans.0.copy', $c1->accession_number);
        $this->assertSame(BookCopy::ON_LOAN, $c1->fresh()->status);
        $loan = BookBorrowing::where('book_copy_id', $c1->id)->firstOrFail();
        // due in 7 days, moved off a weekend / holiday onto the next school day
        $this->assertSame(app(\App\Services\AcademicCalendarService::class)->nextSchoolDay(today()->addDays(7))->toDateString(), $loan->due_date->toDateString());

        // the same copy can't go to someone else; scanning it with Kofi chosen returns it (it came back)
        $this->postJson(route('admin.library.desk.scan'), ['code' => $c1->barcode, 'borrower_type' => 'student', 'borrower_id' => $kofi->id])
            ->assertOk()->assertJsonPath('action', 'returned');
        $this->assertSame(BookCopy::AVAILABLE, $c1->fresh()->status);
        $this->assertNotNull($loan->fresh()->returned_date);

        // typed index number also finds a borrower; a lost return charges replacement and the copy leaves the shelf
        $this->postJson(route('admin.library.desk.scan'), ['code' => 'IDX002'])->assertJsonPath('borrower.name', 'Kofi Test');
        $this->postJson(route('admin.library.desk.scan'), ['code' => $c2->barcode, 'borrower_type' => 'student', 'borrower_id' => $kofi->id])->assertJsonPath('action', 'lent');
        $this->postJson(route('admin.library.desk.scan'), ['code' => $c2->barcode, 'condition' => 'lost'])
            ->assertOk()->assertJsonPath('action', 'returned')->assertJsonPath('fine', 80);
        $this->assertSame(BookCopy::LOST, $c2->fresh()->status);
        $this->assertSame(1, $book->fresh()->quantity);
        $this->assertSame(1, $book->copies()->whereIn('status', BookCopy::ON_SHELF)->count());

        // undo within the minute: the copy is out again and the count is restored
        $lostLoan = BookBorrowing::where('book_copy_id', $c2->id)->latest('id')->first();
        $this->postJson(route('admin.library.return.undo', $lostLoan))->assertOk();
        $this->assertSame(BookCopy::ON_LOAN, $c2->fresh()->status);
        $this->assertSame(2, $book->fresh()->quantity);
        $this->assertNull($lostLoan->fresh()->returned_date);
        $this->postJson(route('admin.library.desk.scan'), ['code' => $c2->barcode, 'condition' => 'lost'])->assertJsonPath('action', 'returned');

        // lost copies can't be lent; unknown codes say so
        $this->postJson(route('admin.library.desk.scan'), ['code' => $c2->barcode, 'borrower_type' => 'student', 'borrower_id' => $ama->id])->assertStatus(422)->assertJsonPath('action', 'error');
        $this->postJson(route('admin.library.desk.scan'), ['code' => 'NOPE-123'])->assertStatus(404);

        // staff card works too
        $staff = Staff::factory()->create(['school_id' => $this->school->id, 'staff_number' => 'STF9', 'full_name' => 'Mr Staff']);
        $this->postJson(route('admin.library.desk.scan'), ['code' => 'STAFF:STF9:'.$this->school->id])->assertJsonPath('borrower.type', 'staff')->assertJsonPath('borrower.id', $staff->id);
    }

    public function test_fine_payment_has_method_receipt_and_can_be_reversed(): void
    {
        $year = AcademicYear::factory()->create(['school_id' => $this->school->id]);
        Term::factory()->create(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'is_active' => true]);
        $s = $this->student('Esi Test', 'IDX003');
        $book = $this->addBook('Chemistry', 1);
        $loan = BookBorrowing::create(['school_id' => $this->school->id, 'issued_by' => $this->admin->id, 'book_id' => $book->id, 'borrower_type' => 'student', 'student_id' => $s->id,
            'borrowed_date' => today()->subDays(20), 'due_date' => today()->subDays(5), 'returned_date' => today(), 'fine_amount' => 12.5]);

        $this->postJson(route('admin.library.pay-fine', $loan), ['method' => 'mtn_momo', 'reference' => 'MM123'])
            ->assertOk()->assertJsonPath('receipt_url', route('admin.library.fine-receipt', $loan));
        $loan->refresh();
        $this->assertTrue($loan->fine_paid);
        $this->assertSame('LIB-'.str_pad((string) $loan->id, 6, '0', STR_PAD_LEFT), $loan->fine_receipt_number);
        $this->assertSame($this->admin->id, $loan->fine_paid_by);
        $pay = FinancePayment::findOrFail($loan->finance_payment_id);
        $this->assertSame('mtn_momo', $pay->payment_method);
        $this->assertEquals(12.5, (float) $pay->amount);

        // paying twice is refused
        $this->postJson(route('admin.library.pay-fine', $loan), ['method' => 'cash'])->assertStatus(422);

        $this->get(route('admin.library.fine-receipt', $loan))->assertOk()->assertSee($loan->fine_receipt_number)->assertSee('MTN MoMo')->assertSee('Ref MM123', false);
        $this->get(route('admin.library.fines', ['tab' => 'collected']))->assertOk()->assertSee($loan->fine_receipt_number);

        // reverse: income voided, fine owed again, next receipt gets a new number
        $this->postJson(route('admin.library.reverse-fine', $loan), ['reason' => 'Wrong student'])->assertOk();
        $this->assertNotNull($pay->fresh()->voided_at);
        $loan->refresh();
        $this->assertFalse($loan->fine_paid);
        $this->assertNull($loan->fine_receipt_number);
        $this->postJson(route('admin.library.pay-fine', $loan), ['method' => 'cash'])->assertOk();
        $this->assertStringEndsWith('-2', $loan->fresh()->fine_receipt_number);

        // waive records who did it; a paid fine can't be waived
        $this->postJson(route('admin.library.waive-fine', $loan), ['reason' => 'x'])->assertStatus(422);
        $loan2 = BookBorrowing::create(['school_id' => $this->school->id, 'issued_by' => $this->admin->id, 'book_id' => $book->id, 'borrower_type' => 'student', 'student_id' => $s->id,
            'borrowed_date' => today()->subDays(20), 'due_date' => today()->subDays(5), 'returned_date' => today(), 'fine_amount' => 3]);
        $this->postJson(route('admin.library.waive-fine', $loan2), ['reason' => 'Hardship'])->assertOk();
        $this->assertSame($this->admin->id, $loan2->fresh()->fine_waived_by);
        $this->assertNotNull($loan2->fresh()->fine_waived_at);
    }

    public function test_fine_payment_needs_a_current_term(): void
    {
        $s = $this->student('No Term', 'IDX004');
        $book = $this->addBook('Biology', 1);
        $loan = BookBorrowing::create(['school_id' => $this->school->id, 'issued_by' => $this->admin->id, 'book_id' => $book->id, 'borrower_type' => 'student', 'student_id' => $s->id,
            'borrowed_date' => today()->subDays(20), 'due_date' => today()->subDays(5), 'returned_date' => today(), 'fine_amount' => 5]);
        $this->postJson(route('admin.library.pay-fine', $loan), ['method' => 'cash'])->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'current term'));
        $this->assertFalse($loan->fresh()->fine_paid);
    }

    public function test_clearance_list_and_blocking_exit_when_required(): void
    {
        $owes = $this->student('Owes Books', 'IDX005');
        $clear = $this->student('All Clear', 'IDX006');
        $book = $this->addBook('History', 1);
        BookBorrowing::create(['school_id' => $this->school->id, 'issued_by' => $this->admin->id, 'book_id' => $book->id, 'borrower_type' => 'student', 'student_id' => $owes->id,
            'borrowed_date' => today()->subDays(3), 'due_date' => today()->addDays(4)]);

        $this->get(route('admin.library.clearance', ['class_id' => $this->class->id]))->assertOk()->assertSee('Owes Books')->assertDontSee('All Clear');
        $this->get(route('admin.library.clearance', ['class_id' => $this->class->id, 'show' => 'cleared']))->assertSee('All Clear')->assertDontSee('Owes Books');
        $this->get(route('admin.library.clearance.print', ['class_id' => $this->class->id, 'type' => 'owing']))->assertOk()->assertSee('History');
        $this->get(route('admin.library.clearance.print', ['class_id' => $this->class->id, 'type' => 'slips']))->assertOk()->assertSee('All Clear')->assertDontSee('Owes Books');

        // warn only (default): the student can still leave, with a note
        $this->admin->givePermissionTo('deactivate_students');
        $this->post(route('admin.admission.deactivate', $owes), ['type' => 'withdraw'])->assertSessionHas('success', fn ($m) => str_contains($m, 'library still shows 1 book not returned'));

        // required: blocked
        $this->school->setSetting('library_clearance_required', 'true');
        $other = $this->student('Also Owes', 'IDX007');
        BookBorrowing::create(['school_id' => $this->school->id, 'issued_by' => $this->admin->id, 'book_id' => $book->id, 'borrower_type' => 'student', 'student_id' => $other->id,
            'borrowed_date' => today()->subDays(3), 'due_date' => today()->subDays(1), 'returned_date' => today(), 'fine_amount' => 4]);
        $this->post(route('admin.admission.deactivate', $other), ['type' => 'transfer'])->assertSessionHasErrors('type');
        $this->assertTrue((bool) $other->fresh()->is_active);
    }

    public function test_parent_overdue_notices_are_gated(): void
    {
        config(['school-erp.scheduler.message_parents' => false]);
        $this->postJson(route('admin.library.overdue.notify'), ['confirm' => 1])->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'switched off'));
        $this->get(route('admin.library.overdue'))->assertOk()->assertSee('Parent texts off');

        config(['school-erp.scheduler.message_parents' => true]);
        $this->postJson(route('admin.library.overdue.notify'))->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'Confirm'));
        $this->postJson(route('admin.library.overdue.notify'), ['confirm' => 1])->assertOk();
    }

    public function test_pages_render(): void
    {
        $this->addBook('Render Check', 2);
        foreach (['books', 'issue', 'return-form', 'overdue', 'fines', 'settings', 'clearance', 'desk'] as $r) {
            $this->get(route('admin.library.'.$r))->assertOk();
        }
    }
}

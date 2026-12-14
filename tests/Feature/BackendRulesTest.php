<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BorrowDetail;
use App\Models\BorrowRecord;
use App\Models\Category;
use App\Models\FinePayment;
use App\Models\User;
use App\Services\BorrowService;
use App\Services\FinePaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BackendRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_rbac_permissions_are_seeded_and_not_limited_to_legacy_role_column(): void
    {
        $admin = $this->createUser(['role' => 'admin']);
        $librarian = $this->createUser(['role' => 'librarian']);
        $reader = $this->createUser(['role' => 'reader']);

        $this->assertTrue($admin->fresh()->hasPermission('users.delete'));
        $this->assertTrue($librarian->fresh()->hasPermission('loans.return'));
        $this->assertFalse($librarian->fresh()->hasPermission('users.delete'));
        $this->assertTrue($reader->fresh()->hasPermission('self_loans.view'));
        $this->assertFalse($reader->fresh()->hasPermission('loans.return'));

        $this->actingAs($reader, 'sanctum')
            ->getJson('/api/dashboard/stats')
            ->assertForbidden();

        $this->actingAs($librarian, 'sanctum')
            ->getJson('/api/dashboard/stats')
            ->assertOk();
    }

    public function test_reader_cannot_open_staff_web_pages(): void
    {
        $reader = $this->createUser(['role' => 'reader']);

        $this->actingAs($reader)
            ->get('/users')
            ->assertForbidden();

        $this->actingAs($reader)
            ->get('/borrows')
            ->assertForbidden();

        $this->actingAs($reader)
            ->get('/dashboard/stats')
            ->assertForbidden();
    }

    public function test_librarian_can_create_readers_but_not_staff_accounts_via_api(): void
    {
        $librarian = $this->createUser(['role' => 'librarian']);

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/users', [
                'full_name' => 'New Reader',
                'email' => 'new-reader@example.test',
                'password' => 'correct-password',
                'role' => 'reader',
                'student_code' => 'S-900',
            ])
            ->assertCreated()
            ->assertJsonPath('data.role', 'reader');

        $this->postJson('/api/users', [
            'full_name' => 'New Admin',
            'email' => 'new-admin@example.test',
            'password' => 'correct-password',
            'role' => 'admin',
        ])->assertForbidden();
    }

    public function test_fine_payment_clears_full_balance_and_records_payment(): void
    {
        $librarian = $this->createUser(['role' => 'librarian']);
        $reader = $this->createUser([
            'email' => 'fine-reader@example.test',
            'unpaid_fine' => 12500,
        ]);
        $detail = $this->createFineDetail($reader, $librarian, 12500);

        $this->actingAs($librarian, 'sanctum')
            ->postJson("/api/users/{$reader->id}/pay-fine")
            ->assertOk()
            ->assertJsonPath('data.payment.amount', '12500.00')
            ->assertJsonPath('data.payment.allocations.0.borrow_detail_id', $detail->id)
            ->assertJsonPath('data.payment.allocations.0.amount', '12500.00');

        $this->assertDatabaseHas('users', [
            'id' => $reader->id,
            'unpaid_fine' => 0,
        ]);
        $this->assertDatabaseHas('fine_payments', [
            'user_id' => $reader->id,
            'paid_by' => $librarian->id,
            'amount' => 12500,
        ]);
        $this->assertDatabaseHas('fine_payment_allocations', [
            'borrow_detail_id' => $detail->id,
            'amount' => 12500,
        ]);
    }

    public function test_web_fine_payment_opens_receipt_with_itemized_details(): void
    {
        $librarian = $this->createUser(['role' => 'librarian']);
        $reader = $this->createUser([
            'email' => 'receipt-reader@example.test',
            'unpaid_fine' => 12500,
        ]);
        $detail = $this->createFineDetail($reader, $librarian, 12500);

        $response = $this->actingAs($librarian)
            ->post(route('web.users.pay_fine', $reader->id))
            ->assertRedirect();

        $paymentId = FinePayment::query()->value('id');
        $response->assertRedirect(route('users.fine_payments.show', [$reader->id, $paymentId]));

        $this->get(route('users.fine_payments.show', [$reader->id, $paymentId]))
            ->assertOk()
            ->assertSee('Phiếu Thu Tiền Phạt')
            ->assertSee('Borrowed Fine Book')
            ->assertSee('FINE-RECEIPT-001')
            ->assertSee('Nợ sau lần thu này:</strong> 0 VNĐ', false);

        $this->get(route('borrows.show', $detail->borrow_record_id))
            ->assertOk()
            ->assertSee('Đã thu')
            ->assertSee('Còn nợ');
    }

    public function test_payment_receipt_keeps_unitemized_balance_visible(): void
    {
        $librarian = $this->createUser(['role' => 'librarian']);
        $reader = $this->createUser([
            'email' => 'unitemized-reader@example.test',
            'unpaid_fine' => 12500,
        ]);
        $this->createFineDetail($reader, $librarian, 7500);

        $this->actingAs($librarian, 'sanctum')
            ->postJson("/api/users/{$reader->id}/pay-fine")
            ->assertOk()
            ->assertJsonPath('data.payment.allocations.0.amount', '7500.00')
            ->assertJsonPath('data.payment.allocations.1.borrow_detail_id', null)
            ->assertJsonPath('data.payment.allocations.1.amount', '5000.00');
    }

    public function test_card_expiring_today_remains_valid_until_end_of_day(): void
    {
        $today = now()->startOfDay();
        $this->travelTo($today->copy()->setTime(12, 0));
        $reader = $this->createUser([
            'card_expiration_date' => $today->toDateString(),
        ]);

        $this->actingAs($reader, 'sanctum')
            ->getJson('/api/borrows/my-loans')
            ->assertOk();
    }

    public function test_reader_without_card_expiration_date_is_rejected_by_card_middleware(): void
    {
        $reader = $this->createUser(['card_expiration_date' => null]);

        $this->actingAs($reader, 'sanctum')
            ->getJson('/api/borrows/my-loans')
            ->assertForbidden()
            ->assertJsonPath('message', 'Độc giả chưa được cấp thẻ thư viện.');
    }

    public function test_loan_can_only_be_extended_once(): void
    {
        $reader = $this->createUser([
            'card_expiration_date' => now()->addYear()->toDateString(),
        ]);
        $librarian = $this->createUser(['role' => 'librarian']);
        $borrowDate = now();
        $record = BorrowRecord::create([
            'user_id' => $reader->id,
            'librarian_id' => $librarian->id,
            'borrow_date' => $borrowDate,
            'due_date' => $borrowDate->copy()->addDays(config('library.borrow_duration_days')),
            'status' => 'borrowing',
        ]);

        $this->actingAs($reader, 'sanctum')
            ->postJson("/api/borrows/{$record->id}/extend")
            ->assertOk();

        $this->postJson("/api/borrows/{$record->id}/extend")
            ->assertStatus(409);

        $this->assertSame(
            $borrowDate->copy()
                ->addDays(config('library.borrow_duration_days') + config('library.loan_extension_days'))
                ->format('Y-m-d'),
            $record->fresh()->due_date->format('Y-m-d')
        );
    }

    public function test_public_book_page_does_not_expose_copy_barcodes(): void
    {
        $category = Category::create(['name' => 'Public catalog']);
        $book = Book::create([
            'category_id' => $category->id,
            'title' => 'Public Book',
            'author' => 'Test Author',
            'base_price' => 100000,
            'total_quantity' => 1,
            'available_quantity' => 1,
        ]);
        BookCopy::create([
            'book_id' => $book->id,
            'barcode' => 'PRIVATE-BARCODE-001',
            'status' => 'available',
        ]);

        $this->get(route('books.show', $book->id))
            ->assertOk()
            ->assertDontSee('PRIVATE-BARCODE-001');
    }

    public function test_admin_cannot_delete_the_account_used_for_the_request(): void
    {
        $admin = $this->createUser(['role' => 'admin']);
        $readerWithDebt = $this->createUser([
            'email' => 'reader-with-debt@example.test',
            'unpaid_fine' => 1000,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/users/{$admin->id}")
            ->assertStatus(409);

        $this->deleteJson("/api/users/{$readerWithDebt->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
        $this->assertDatabaseHas('users', ['id' => $readerWithDebt->id]);
    }

    public function test_api_book_creation_creates_matching_physical_copies(): void
    {
        $admin = $this->createUser(['role' => 'admin']);
        $category = Category::create(['name' => 'Inventory']);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/books', [
                'title' => 'Inventory Test Book',
                'category_id' => $category->id,
                'author' => 'Test Author',
                'base_price' => 25000,
                'total_quantity' => 2,
            ])
            ->assertCreated();

        $bookId = $response->json('data.id');
        $this->assertDatabaseHas('books', [
            'id' => $bookId,
            'total_quantity' => 2,
            'available_quantity' => 2,
        ]);
        $this->assertDatabaseCount('book_copies', 2);
        $this->assertSame(
            2,
            BookCopy::where('book_id', $bookId)->where('status', 'available')->count()
        );
    }

    public function test_orphaned_itemized_fine_is_reconciled_and_visible(): void
    {
        $librarian = $this->createUser(['role' => 'librarian']);
        $reader = $this->createUser([
            'email' => 'orphan-fine@example.test',
            'student_code' => 'ORPHAN-001',
            'unpaid_fine' => 0,
        ]);
        $detail = $this->createFineDetail($reader, $librarian, 20000);

        $this->actingAs($librarian)
            ->get(route('users.show', $reader->id))
            ->assertOk()
            ->assertSee('20,000 VNĐ')
            ->assertSee('FINE-RECEIPT-001')
            ->assertSee('Ghi nhận thu tiền phạt');

        $this->assertDatabaseHas('users', [
            'id' => $reader->id,
            'unpaid_fine' => 20000,
        ]);

        $this->actingAs($librarian)
            ->post(route('web.users.pay_fine', $reader->id))
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $reader->id,
            'unpaid_fine' => 0,
        ]);
    }

    public function test_full_web_lifecycle_borrow_overdue_fine_payment_and_return(): void
    {
        $librarian = $this->createUser([
            'role' => 'librarian',
            'email' => 'cycle-librarian@example.test',
        ]);
        $reader = $this->createUser([
            'role' => 'reader',
            'email' => 'cycle-reader@example.test',
            'student_code' => 'CYCLE-001',
            'card_expiration_date' => now()->addYear()->toDateString(),
        ]);
        $category = Category::create(['name' => 'Lifecycle']);
        $book = Book::create([
            'category_id' => $category->id,
            'title' => 'Lifecycle Book',
            'author' => 'Lifecycle Author',
            'base_price' => 100000,
            'total_quantity' => 1,
            'available_quantity' => 1,
        ]);
        $copy = BookCopy::create([
            'book_id' => $book->id,
            'barcode' => 'CYCLE-BARCODE-001',
            'status' => 'available',
        ]);

        $borrowService = app(BorrowService::class);
        $record = $borrowService->createBorrowRecord(
            $reader->student_code,
            [$copy->barcode],
            $librarian->id
        );

        $this->assertDatabaseHas('borrow_records', [
            'id' => $record->id,
            'user_id' => $reader->id,
            'status' => 'borrowing',
        ]);
        $this->assertDatabaseHas('book_copies', [
            'id' => $copy->id,
            'status' => 'borrowed',
        ]);

        $this->travel(20)->days();
        $detail = $borrowService->returnBookCopy($copy->barcode, 'intact');

        $this->assertGreaterThan(0, (float) $detail->fine_amount);
        $this->assertDatabaseHas('users', [
            'id' => $reader->id,
            'unpaid_fine' => $detail->fine_amount,
        ]);
        $this->assertDatabaseHas('book_copies', [
            'id' => $copy->id,
            'status' => 'available',
        ]);
        $this->assertDatabaseHas('borrow_records', [
            'id' => $record->id,
            'status' => 'returned',
        ]);

        [$paidReader, $payment] = app(FinePaymentService::class)->settle(
            $reader->id,
            $librarian->id
        );

        $this->assertSame('0.00', (string) $paidReader->unpaid_fine);
        $this->assertDatabaseHas('fine_payment_allocations', [
            'fine_payment_id' => $payment->id,
            'borrow_detail_id' => $detail->id,
        ]);

        $this->actingAs($librarian)
            ->get(route('borrows.returns', [
                'date' => now()->toDateString(),
                'student' => $reader->student_code,
            ]))
            ->assertOk()
            ->assertSee('Lifecycle Book')
            ->assertSee($reader->student_code);
    }

    public function test_copy_status_changes_keep_available_quantity_in_sync(): void
    {
        $admin = $this->createUser(['role' => 'admin']);
        $category = Category::create(['name' => 'Copy status']);
        $book = Book::create([
            'category_id' => $category->id,
            'title' => 'Copy Status Book',
            'author' => 'Test Author',
            'base_price' => 25000,
            'total_quantity' => 1,
            'available_quantity' => 1,
        ]);
        $copy = BookCopy::create([
            'book_id' => $book->id,
            'barcode' => 'STATUS-TEST-001',
            'status' => 'available',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/book-copies/{$copy->id}/status", ['status' => 'maintenance'])
            ->assertOk();
        $this->assertDatabaseHas('books', ['id' => $book->id, 'available_quantity' => 0]);

        $this->patchJson("/api/book-copies/{$copy->id}/status", ['status' => 'available'])
            ->assertOk();
        $this->assertDatabaseHas('books', ['id' => $book->id, 'available_quantity' => 1]);

        $copy->update(['status' => 'borrowed']);
        $book->update(['available_quantity' => 0]);
        $this->patchJson("/api/book-copies/{$copy->id}/status", ['status' => 'available'])
            ->assertStatus(409);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'available_quantity' => 0]);
    }

    private function createUser(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'full_name' => 'Test User',
            'role' => 'reader',
            'status' => 'active',
            'password_hash' => Hash::make('correct-password'),
        ], $attributes));
    }

    private function createFineDetail(User $reader, User $librarian, int $amount): BorrowDetail
    {
        $category = Category::create(['name' => 'Fine receipt']);
        $book = Book::create([
            'category_id' => $category->id,
            'title' => 'Borrowed Fine Book',
            'author' => 'Test Author',
            'base_price' => 100000,
            'total_quantity' => 1,
            'available_quantity' => 1,
        ]);
        $copy = BookCopy::create([
            'book_id' => $book->id,
            'barcode' => 'FINE-RECEIPT-001',
            'status' => 'available',
        ]);
        $record = BorrowRecord::create([
            'user_id' => $reader->id,
            'librarian_id' => $librarian->id,
            'borrow_date' => now()->subDays(10),
            'due_date' => now()->subDays(1),
            'status' => 'returned',
        ]);

        return BorrowDetail::create([
            'borrow_record_id' => $record->id,
            'book_copy_id' => $copy->id,
            'actual_return_date' => now(),
            'condition_on_return' => 'intact',
            'fine_amount' => $amount,
        ]);
    }
}

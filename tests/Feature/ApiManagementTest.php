<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Bookshelf;
use App\Models\BorrowDetail;
use App\Models\BorrowRecord;
use App\Models\Category;
use App\Models\FinePayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_reader_can_manage_bookshelf_and_capacity_is_enforced(): void
    {
        $reader = $this->createUser([
            'role' => 'reader',
            'card_expiration_date' => now()->addYear()->toDateString(),
        ]);
        $category = Category::create(['name' => 'API Shelf']);
        $books = collect(range(1, 4))
            ->map(fn (int $number) => $this->createBook($category, "Shelf Book {$number}"));

        $this->actingAs($reader, 'sanctum')
            ->postJson('/api/bookshelves', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['book_id']);

        $this->postJson('/api/bookshelves', ['book_id' => $books[0]->id])
            ->assertCreated();
        $this->postJson('/api/bookshelves', ['book_id' => $books[0]->id])
            ->assertCreated();
        $this->postJson('/api/bookshelves', ['book_id' => $books[1]->id])
            ->assertCreated();
        $this->postJson('/api/bookshelves', ['book_id' => $books[2]->id])
            ->assertCreated();

        $this->postJson('/api/bookshelves', ['book_id' => $books[3]->id])
            ->assertStatus(400)
            ->assertJsonPath('status', 'error');

        $this->getJson('/api/bookshelves')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonCount(3, 'data');
        $this->assertDatabaseCount('bookshelves', 3);

        $this->deleteJson("/api/bookshelves/{$books[0]->id}")
            ->assertOk();
        $this->assertDatabaseMissing('bookshelves', [
            'user_id' => $reader->id,
            'book_id' => $books[0]->id,
        ]);
    }

    public function test_authenticated_user_can_change_password_and_invalid_attempts_do_not_change_it(): void
    {
        $user = $this->createUser([
            'password_hash' => Hash::make('old-password'),
        ]);
        $this->actingAs($user, 'sanctum');

        $this->putJson('/api/auth/change-password', [
            'current_password' => 'old-password',
            'new_password' => 'short',
            'new_password_confirmation' => 'short',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['new_password']);

        $this->putJson('/api/auth/change-password', [
            'current_password' => 'wrong-password',
            'new_password' => 'new-password',
            'new_password_confirmation' => 'new-password',
        ])->assertUnprocessable()
            ->assertJsonPath('status', 'error');
        self::assertTrue(Hash::check('old-password', $user->fresh()->password_hash));

        $this->putJson('/api/auth/change-password', [
            'current_password' => 'old-password',
            'new_password' => 'new-password',
            'new_password_confirmation' => 'new-password',
        ])->assertOk()
            ->assertJsonPath('status', 'success');

        self::assertTrue(Hash::check('new-password', $user->fresh()->password_hash));
        self::assertFalse(Hash::check('old-password', $user->fresh()->password_hash));
    }

    public function test_staff_can_filter_and_inspect_physical_copies_and_generate_more(): void
    {
        $admin = $this->createUser(['role' => 'admin']);
        $category = Category::create(['name' => 'API Copy Management']);
        $book = $this->createBook($category, 'API Copy Book');
        $book->update(['total_quantity' => 1, 'available_quantity' => 1]);
        $copy = BookCopy::create([
            'book_id' => $book->id,
            'barcode' => 'API-COPY-001',
            'status' => 'available',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/book-copies?status=available&barcode='.$copy->barcode)
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.barcode', $copy->barcode);

        $this->getJson("/api/book-copies/{$copy->barcode}")
            ->assertOk()
            ->assertJsonPath('data.book.title', 'API Copy Book');

        $this->postJson('/api/book-copies/generate', [
            'book_id' => $book->id,
            'quantity' => 2,
        ])->assertCreated()
            ->assertJsonCount(2, 'data');

        $this->postJson('/api/book-copies/generate', [
            'book_id' => $book->id,
            'quantity' => 0,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity']);

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'total_quantity' => 3,
            'available_quantity' => 3,
        ]);
        $this->assertDatabaseCount('book_copies', 3);
    }

    public function test_admin_can_create_update_read_and_delete_categories(): void
    {
        $admin = $this->createUser(['role' => 'admin']);
        $this->actingAs($admin, 'sanctum');

        $created = $this->postJson('/api/categories', [
            'name' => 'API Category Before',
            'description' => 'Created through API',
        ])->assertCreated()
            ->assertJsonPath('status', 'success');
        $categoryId = $created->json('data.id');

        $this->getJson("/api/categories/{$categoryId}")
            ->assertOk()
            ->assertJsonPath('data.name', 'API Category Before');

        $this->putJson("/api/categories/{$categoryId}", [
            'name' => 'API Category After',
            'description' => 'Updated through API',
        ])->assertOk()
            ->assertJsonPath('data.name', 'API Category After');

        $this->deleteJson("/api/categories/{$categoryId}")
            ->assertOk()
            ->assertJsonPath('status', 'success');
        $this->assertSoftDeleted('categories', ['id' => $categoryId]);
    }

    public function test_admin_can_filter_update_renew_and_delete_users(): void
    {
        $admin = $this->createUser(['role' => 'admin']);
        $reader = $this->createUser([
            'full_name' => 'API Target Reader',
            'role' => 'reader',
            'status' => 'expired',
            'card_expiration_date' => now()->subDay()->toDateString(),
        ]);
        $this->createUser([
            'full_name' => 'Different Reader',
            'role' => 'reader',
        ]);
        $this->actingAs($admin, 'sanctum');

        $this->getJson('/api/users?role=reader&search=API%20Target')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.id', $reader->id);

        $this->getJson("/api/users/{$reader->id}")
            ->assertOk()
            ->assertJsonPath('data.email', $reader->email);

        $this->putJson("/api/users/{$reader->id}", [
            'full_name' => 'Updated API Reader',
            'phone' => '0900000000',
        ])->assertOk()
            ->assertJsonPath('data.full_name', 'Updated API Reader');

        $this->postJson("/api/users/{$reader->id}/renew-card")
            ->assertOk()
            ->assertJsonPath('data.status', 'active');

        $this->deleteJson("/api/users/{$reader->id}")
            ->assertOk()
            ->assertJsonPath('status', 'success');
        $this->assertSoftDeleted('users', ['id' => $reader->id]);
    }

    public function test_admin_can_update_and_delete_books_through_api(): void
    {
        $admin = $this->createUser(['role' => 'admin']);
        $category = Category::create(['name' => 'API Book Management']);
        $book = $this->createBook($category, 'API Book Before');
        $this->actingAs($admin, 'sanctum');

        $this->putJson("/api/books/{$book->id}", [
            'title' => 'API Book After',
        ])->assertOk()
            ->assertJsonPath('data.title', 'API Book After');

        $this->deleteJson("/api/books/{$book->id}")
            ->assertOk()
            ->assertJsonPath('status', 'success');
        $this->assertSoftDeleted('books', ['id' => $book->id]);
    }

    public function test_overdue_list_api_only_returns_records_past_the_due_date(): void
    {
        $admin = $this->createUser(['role' => 'admin']);
        $reader = $this->createUser();
        for ($day = 1; $day <= 16; $day++) {
            $overdue = $this->createBorrowRecord($reader, $admin, now()->subDays($day), 'overdue');
        }
        $this->createBorrowRecord($reader, $admin, now()->addDay(), 'borrowing');

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/dashboard/overdue-list')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.total', 16)
            ->assertJsonCount(15, 'data.data')
            ->assertJsonPath('data.data.0.id', $overdue->id);
    }

    public function test_my_loans_api_paginates_reader_history(): void
    {
        $reader = $this->createUser([
            'role' => 'reader',
            'card_expiration_date' => now()->addYear()->toDateString(),
        ]);
        $librarian = $this->createUser(['role' => 'librarian']);

        for ($index = 0; $index < 16; $index++) {
            $this->createBorrowRecord($reader, $librarian, now()->addDays(7), 'borrowing');
        }

        $this->actingAs($reader, 'sanctum')
            ->getJson('/api/borrows/my-loans')
            ->assertOk()
            ->assertJsonPath('data.total', 16)
            ->assertJsonPath('data.per_page', 15)
            ->assertJsonCount(15, 'data.data');
    }

    public function test_api_dashboard_reports_activity_for_a_selected_period(): void
    {
        $admin = $this->createUser(['role' => 'admin']);
        $reader = $this->createUser(['role' => 'reader']);
        $librarian = $this->createUser(['role' => 'librarian']);
        $inPeriod = $this->createBorrowRecord($reader, $librarian, '2026-04-20', 'returned');
        $inPeriod->update(['borrow_date' => '2026-04-05 10:00:00']);
        $outsidePeriod = $this->createBorrowRecord($reader, $librarian, '2026-02-20', 'returned');
        $outsidePeriod->update(['borrow_date' => '2026-02-05 10:00:00']);
        $category = Category::create(['name' => 'API Report Period']);
        $book = $this->createBook($category, 'API Report Book');
        $copy = BookCopy::create([
            'book_id' => $book->id,
            'barcode' => 'API-REPORT-001',
            'status' => 'available',
        ]);
        BorrowDetail::create([
            'borrow_record_id' => $inPeriod->id,
            'book_copy_id' => $copy->id,
            'actual_return_date' => '2026-04-10 10:00:00',
            'condition_on_return' => 'intact',
        ]);
        FinePayment::create([
            'user_id' => $reader->id,
            'paid_by' => $librarian->id,
            'amount' => 5000,
            'paid_at' => '2026-04-11 10:00:00',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/dashboard/stats?from=2026-04-01&to=2026-04-30')
            ->assertOk()
            ->assertJsonPath('data.period.from', '2026-04-01')
            ->assertJsonPath('data.period.to', '2026-04-30')
            ->assertJsonPath('data.loans_in_period', 1)
            ->assertJsonPath('data.returns_in_period', 1)
            ->assertJsonPath('data.fines_collected_in_period', 5000);

        $this->getJson('/api/dashboard/stats?from=2026-04-30&to=2026-04-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['to']);
    }

    private function createUser(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'reader',
            'status' => 'active',
            'password_hash' => Hash::make('correct-password'),
            'unpaid_fine' => 0,
        ], $attributes));
    }

    private function createBook(Category $category, string $title): Book
    {
        return Book::create([
            'category_id' => $category->id,
            'title' => $title,
            'author' => 'API Management Test Author',
            'base_price' => 100000,
            'total_quantity' => 0,
            'available_quantity' => 0,
        ]);
    }

    private function createBorrowRecord(User $reader, User $librarian, $dueDate, string $status): BorrowRecord
    {
        return BorrowRecord::create([
            'user_id' => $reader->id,
            'librarian_id' => $librarian->id,
            'borrow_date' => now()->subDays(2),
            'due_date' => $dueDate,
            'status' => $status,
        ]);
    }
}

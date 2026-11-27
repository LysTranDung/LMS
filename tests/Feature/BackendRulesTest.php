<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BorrowRecord;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BackendRulesTest extends TestCase
{
    use RefreshDatabase;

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

        $this->actingAs($librarian, 'sanctum')
            ->postJson("/api/users/{$reader->id}/pay-fine")
            ->assertOk()
            ->assertJsonPath('data.payment.amount', '12500.00');

        $this->assertDatabaseHas('users', [
            'id' => $reader->id,
            'unpaid_fine' => 0,
        ]);
        $this->assertDatabaseHas('fine_payments', [
            'user_id' => $reader->id,
            'paid_by' => $librarian->id,
            'amount' => 12500,
        ]);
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
}

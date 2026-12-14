<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_book_and_category_endpoints_return_json_and_filter_books(): void
    {
        $category = Category::create(['name' => 'API Testing']);
        $otherCategory = Category::create(['name' => 'Other API Category']);
        $book = $this->createBook($category, 'API Search Match');
        $this->createBook($otherCategory, 'Unrelated Book');

        $this->getJson('/api/books?search=Search&category_id='.$category->id)
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.id', $book->id)
            ->assertJsonPath('data.data.0.title', 'API Search Match');

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.data.0.books_count', 1);
    }

    public function test_public_book_detail_returns_404_json_for_unknown_book(): void
    {
        $category = Category::create(['name' => 'API Book Detail']);
        $book = $this->createBook($category, 'API Detail Book');

        $this->getJson("/api/books/{$book->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $book->id)
            ->assertJsonPath('data.category.name', $category->name);

        $this->getJson('/api/books/999999')
            ->assertNotFound()
            ->assertJsonPath('status', 'error');
    }

    public function test_api_login_token_authenticates_and_logout_revokes_the_token(): void
    {
        $user = $this->createUser([
            'email' => 'api-reader@example.test',
            'password_hash' => Hash::make('correct-password'),
        ]);

        $login = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'correct-password',
        ])->assertOk()
            ->assertJsonPath('status', 'success');

        $token = $login->json('data.token');
        self::assertIsString($token);
        self::assertNotSame('', $token);

        $profile = $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);
        self::assertArrayNotHasKey('password_hash', $profile->json('data'));

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'auth_token',
        ]);
        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_api_login_rejects_invalid_credentials_and_reports_missing_fields(): void
    {
        $user = $this->createUser([
            'email' => 'api-invalid-login@example.test',
            'password_hash' => Hash::make('correct-password'),
        ]);

        $this->postJson('/api/auth/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertUnauthorized()
            ->assertJsonPath('status', 'error');
    }

    public function test_protected_api_requires_authentication_and_valid_borrow_input(): void
    {
        $this->getJson('/api/auth/me')
            ->assertUnauthorized()
            ->assertJsonStructure(['message']);

        $admin = $this->createUser(['role' => 'admin']);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/borrows', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['student_code', 'barcodes']);

        $this->postJson('/api/borrows/return', [
            'barcode' => 'API-INVALID-001',
            'condition_on_return' => 'not-a-valid-condition',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['condition_on_return']);
    }

    public function test_reader_cannot_access_staff_api_endpoints(): void
    {
        $reader = $this->createUser([
            'role' => 'reader',
            'card_expiration_date' => now()->addYear()->toDateString(),
        ]);

        $this->actingAs($reader, 'sanctum')
            ->getJson('/api/borrows')
            ->assertForbidden()
            ->assertJsonPath('status', 'error');

        $this->getJson('/api/dashboard/stats')->assertForbidden();
    }

    public function test_librarian_can_complete_borrow_and_return_through_api(): void
    {
        $librarian = $this->createUser(['role' => 'librarian']);
        $reader = $this->createUser([
            'role' => 'reader',
            'card_expiration_date' => now()->addYear()->toDateString(),
        ]);
        $category = Category::create(['name' => 'API Borrow Flow']);
        $book = $this->createBook($category, 'API Borrow Flow Book');
        $copy = BookCopy::create([
            'book_id' => $book->id,
            'barcode' => 'API-FLOW-001',
            'status' => 'available',
        ]);

        $checkout = $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/borrows', [
                'student_code' => $reader->student_code,
                'barcodes' => [$copy->barcode],
            ])
            ->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.details.0.book_copy.barcode', $copy->barcode);

        $borrowRecordId = $checkout->json('data.id');

        $this->getJson('/api/borrows?status=borrowing&search='.$reader->student_code)
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.id', $borrowRecordId);

        $this->getJson("/api/borrows/{$borrowRecordId}")
            ->assertOk()
            ->assertJsonPath('data.id', $borrowRecordId);

        $this->actingAs($reader, 'sanctum')
            ->getJson('/api/borrows/my-loans')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.id', $borrowRecordId);

        $this->actingAs($librarian, 'sanctum');
        $this->postJson('/api/borrows/return', [
            'barcode' => $copy->barcode,
            'condition_on_return' => 'slightly_damaged',
        ])->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.condition_on_return', 'slightly_damaged');

        $this->assertDatabaseHas('borrow_records', [
            'id' => $borrowRecordId,
            'status' => 'returned',
        ]);
        $this->assertDatabaseHas('borrow_details', [
            'borrow_record_id' => $borrowRecordId,
            'fine_amount' => 20000,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $reader->id,
            'unpaid_fine' => 20000,
        ]);
        $this->assertDatabaseHas('book_copies', [
            'id' => $copy->id,
            'status' => 'available',
        ]);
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
            'author' => 'API Test Author',
            'base_price' => 100000,
            'total_quantity' => 1,
            'available_quantity' => 1,
        ]);
    }
}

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

class WebAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_open_login_and_return_to_home(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('login.store'))
            ->assertSee(route('home'))
            ->assertSee('Về trang chủ');
    }

    public function test_login_form_uses_https_when_render_proxy_forwards_https(): void
    {
        $this->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'lms-60b8.onrender.com',
        ])->get('/login')
            ->assertOk()
            ->assertSee('https://lms-60b8.onrender.com/login', false);
    }

    public function test_active_user_can_log_in_by_email_and_reach_home(): void
    {
        $user = $this->createUser();

        $this->post(route('login.store'), [
            'identifier' => $user->email,
            'password' => 'correct-password',
        ])->assertRedirect('/books');

        $this->assertAuthenticatedAs($user);
        $this->get(route('home'))->assertOk()->assertSee($user->full_name);
    }

    public function test_legacy_bcrypt_hash_can_log_in_and_is_upgraded(): void
    {
        $user = $this->createUser();
        $legacyHash = '$2a$'.substr(password_hash('correct-password', PASSWORD_BCRYPT), 4);
        $user->update(['password_hash' => $legacyHash]);

        $this->post(route('login.store'), [
            'identifier' => $user->email,
            'password' => 'correct-password',
        ])->assertRedirect('/books');

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($legacyHash, $user->fresh()->password_hash);
        $this->assertTrue(Hash::check(
            'correct-password',
            $user->fresh()->password_hash
        ));
    }

    public function test_legacy_bcrypt_hash_can_authenticate_via_api(): void
    {
        $user = $this->createUser();
        $user->update([
            'password_hash' => '$2a$'.substr(password_hash('correct-password', PASSWORD_BCRYPT), 4),
        ]);

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'correct-password',
        ])->assertOk()->assertJsonPath('status', 'success');

        $this->assertNotSame($user->getOriginal('password_hash'), $user->fresh()->password_hash);
    }

    public function test_active_user_can_log_in_by_student_or_employee_code(): void
    {
        $student = $this->createUser([
            'email' => 'student@example.test',
            'student_code' => 'S-100',
        ]);
        $employee = $this->createUser([
            'email' => 'employee@example.test',
            'employee_code' => 'E-200',
        ]);

        $this->post(route('login.store'), [
            'identifier' => $student->student_code,
            'password' => 'correct-password',
        ])->assertRedirect('/books');
        $this->assertAuthenticatedAs($student);

        $this->post(route('logout'));

        $this->post(route('login.store'), [
            'identifier' => $employee->employee_code,
            'password' => 'correct-password',
        ])->assertRedirect('/books');
        $this->assertAuthenticatedAs($employee);
    }

    public function test_invalid_or_inactive_credentials_do_not_authenticate(): void
    {
        $this->createUser();

        $this->from(route('login'))->post(route('login.store'), [
            'identifier' => 'reader@example.test',
            'password' => 'wrong-password',
        ])->assertRedirect(route('login'))->assertSessionHasErrors('identifier');
        $this->assertGuest();

        $this->createUser([
            'email' => 'inactive@example.test',
            'status' => 'suspended',
        ]);

        $this->from(route('login'))->post(route('login.store'), [
            'identifier' => 'inactive@example.test',
            'password' => 'correct-password',
        ])->assertRedirect(route('login'))->assertSessionHasErrors('identifier');
        $this->assertGuest();
    }

    public function test_login_redirects_to_intended_page_and_logout_returns_home(): void
    {
        $user = $this->createUser();

        $user->update(['role' => 'librarian']);
        $this->get(route('books.create'))->assertRedirect(route('login'));

        $this->post(route('login.store'), [
            'identifier' => $user->email,
            'password' => 'correct-password',
        ])->assertRedirect(route('books.create'));

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get(route('login'))->assertOk();
    }

    public function test_reader_cannot_open_staff_borrow_page_and_api_auth_middleware_is_registered(): void
    {
        $reader = $this->createUser(['role' => 'reader']);

        $this->actingAs($reader)->get(route('borrows.index'))->assertForbidden();
        $this->actingAs($reader, 'sanctum')->getJson('/api/borrows')->assertForbidden();
    }

    public function test_librarian_can_open_borrow_desk_after_login(): void
    {
        $librarian = $this->createUser([
            'email' => 'desk-librarian@example.test',
            'role' => 'librarian',
        ]);

        $this->post(route('login.store'), [
            'identifier' => $librarian->email,
            'password' => 'correct-password',
        ])->assertRedirect(route('borrows.index'));

        $this->get(route('borrows.index'))
            ->assertOk()
            ->assertViewIs('borrows.index')
            ->assertSee('Quầy Xử Lý Mượn & Trả Sách');
    }

    public function test_librarian_created_borrow_is_visible_in_reader_interface(): void
    {
        $librarian = $this->createUser([
            'email' => 'librarian@example.test',
            'role' => 'librarian',
        ]);
        $reader = $this->createUser([
            'email' => 'loan-reader@example.test',
            'student_code' => 'S-500',
            'card_expiration_date' => now()->addYear()->toDateString(),
        ]);
        $category = Category::create(['name' => 'Testing']);
        $book = Book::create([
            'category_id' => $category->id,
            'title' => 'Test Library Book',
            'author' => 'Test Author',
            'base_price' => 100000,
            'total_quantity' => 1,
            'available_quantity' => 1,
        ]);
        BookCopy::create([
            'book_id' => $book->id,
            'barcode' => 'BAR-TEST-001',
            'status' => 'available',
        ]);

        $this->from(route('borrows.index'))->actingAs($librarian)
            ->post(route('borrows.store'), [
                'student_code' => $reader->student_code,
                'barcodes' => ['BAR-TEST-001', '', ''],
            ])
            ->assertRedirect(route('borrows.index'))
            ->assertSessionHas('success');

        $this->actingAs($reader)
            ->get(route('borrows.my_loans'))
            ->assertOk()
            ->assertSee('Đang mượn')
            ->assertSee('Test Library Book')
            ->assertSee('BAR-TEST-001');

        $record = BorrowRecord::firstOrFail();
        $this->from(route('borrows.index'))
            ->actingAs($librarian)
            ->post(route('borrows.return'), [
                'barcode' => 'BAR-TEST-001',
                'condition_on_return' => 'intact',
            ])
            ->assertRedirect(route('borrows.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('borrow_records', [
            'id' => $record->id,
            'status' => 'returned',
        ]);
        $this->assertDatabaseHas('borrow_details', [
            'borrow_record_id' => $record->id,
            'condition_on_return' => 'intact',
        ]);

        $this->actingAs($reader)
            ->get(route('borrows.my_loans'))
            ->assertOk()
            ->assertSee('Đã hoàn tất')
            ->assertSee('Đã trả');
    }

    private function createUser(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'full_name' => 'Test Reader',
            'role' => 'reader',
            'status' => 'active',
        ], $attributes, [
            'password_hash' => Hash::make('correct-password'),
        ]));
    }
}

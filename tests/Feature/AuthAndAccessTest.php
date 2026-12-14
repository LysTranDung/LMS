<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AuthAndAccessTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function user_can_view_login_page()
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertViewIs('auth.login');
    }

    #[Test]
    public function reader_can_login_and_is_redirected_to_books()
    {
        $reader = User::factory()->create([
            'email' => 'reader@test.com',
            'password_hash' => Hash::make('123456'),
            'role' => 'reader',
            'status' => 'active',
        ]);

        $response = $this->post('/login', [
            'email' => 'reader@test.com',
            'password' => '123456',
        ]);

        $this->assertAuthenticatedAs($reader);
        $response->assertRedirect('/books');
    }

    #[Test]
    public function librarian_is_redirected_to_borrows_after_login()
    {
        $librarian = User::factory()->create([
            'email' => 'librarian@test.com',
            'password_hash' => Hash::make('123456'),
            'role' => 'librarian',
            'status' => 'active',
        ]);

        $response = $this->post('/login', [
            'email' => 'librarian@test.com',
            'password' => '123456',
        ]);

        $this->assertAuthenticatedAs($librarian);
        $response->assertRedirect('/borrows');
    }

    #[Test]
    public function user_cannot_login_with_invalid_password()
    {
        $user = User::factory()->create([
            'email' => 'user@test.com',
            'password_hash' => Hash::make('correct_password'),
        ]);

        $response = $this->post('/login', [
            'email' => 'user@test.com',
            'password' => 'wrong_password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    #[Test]
    public function remember_me_cookie_is_set_when_checked()
    {
        $user = User::factory()->create([
            'email' => 'remember@test.com',
            'password_hash' => Hash::make('123456'),
            'role' => 'reader',
            'status' => 'active',
        ]);

        $response = $this->post('/login', [
            'email' => 'remember@test.com',
            'password' => '123456',
            'remember' => '1',
        ]);

        $this->assertAuthenticatedAs($user);
        $this->assertNotEmpty($user->fresh()->getRememberToken());
        $response->assertCookie(\Auth::guard()->getRecallerName());
    }

    #[Test]
    public function user_can_logout_successfully()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/login');
    }

    #[Test]
    public function reader_cannot_access_staff_only_borrows_page()
    {
        $reader = User::factory()->create(['role' => 'reader']);

        $response = $this->actingAs($reader)->get('/borrows');

        $response->assertStatus(403);
    }
}

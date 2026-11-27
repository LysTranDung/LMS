<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_reader_navigation_contains_reader_pages_but_not_staff_pages(): void
    {
        $reader = User::factory()->create(['role' => 'reader']);

        $this->actingAs($reader)
            ->get(route('books.index'))
            ->assertOk()
            ->assertSee(route('categories.index'))
            ->assertSee(route('bookshelves.index'))
            ->assertSee(route('borrows.my_loans'))
            ->assertDontSee(route('dashboard.index'))
            ->assertDontSee(route('users.index'))
            ->assertDontSee(route('books.create'));
    }

    public function test_librarian_navigation_includes_management_and_dashboard_pages(): void
    {
        $librarian = User::factory()->create(['role' => 'librarian']);

        $this->actingAs($librarian)
            ->get(route('borrows.index'))
            ->assertOk()
            ->assertSee(route('categories.index'))
            ->assertSee(route('users.index'))
            ->assertSee(route('users.create'))
            ->assertSee(route('books.create'))
            ->assertSee(route('dashboard.index'));

        $this->get(route('dashboard.index'))
            ->assertOk()
            ->assertViewIs('dashboard.index');
    }

    public function test_librarian_can_manage_categories_through_web_routes(): void
    {
        $librarian = User::factory()->create(['role' => 'librarian']);
        $category = Category::create(['name' => 'Librarian category']);

        $this->actingAs($librarian)
            ->get(route('categories.index'))
            ->assertOk()
            ->assertSee(route('web.categories.store'))
            ->assertSee(route('web.categories.destroy', $category->id));

        $this->from(route('categories.index'))
            ->post(route('web.categories.store'), [
                'name' => 'New web category',
                'description' => 'Created by librarian session',
            ])
            ->assertRedirect(route('categories.index'));

        $newCategory = Category::where('name', 'New web category')->firstOrFail();
        $this->from(route('categories.index'))
            ->delete(route('web.categories.destroy', $newCategory->id))
            ->assertRedirect(route('categories.index'));

        $this->assertSoftDeleted('categories', ['id' => $newCategory->id]);
    }

    public function test_reader_can_view_categories_without_category_management_actions(): void
    {
        $reader = User::factory()->create(['role' => 'reader']);

        $this->actingAs($reader)
            ->get(route('categories.index'))
            ->assertOk()
            ->assertDontSee(route('web.categories.store'));
    }
}

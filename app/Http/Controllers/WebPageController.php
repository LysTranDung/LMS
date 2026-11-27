<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Bookshelf;
use App\Models\BorrowRecord;
use App\Models\Category;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class WebPageController extends Controller
{
    public function booksIndex(Request $request)
    {
        $query = Book::with('category');

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($books) use ($search) {
                $books->where('title', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%");
            });
        }

        $books = $query->paginate(12);
        $categories = Category::all();

        return view('books.index', compact('books', 'categories'));
    }

    public function bookShow($id)
    {
        $book = Book::with('category')->findOrFail($id);

        return view('books.show', compact('book'));
    }

    public function categoriesIndex()
    {
        $categories = Category::withCount('books')->get();

        return view('categories.index', compact('categories'));
    }

    public function bookshelvesIndex()
    {
        $items = Bookshelf::with('book.category')->where('user_id', auth()->id())->get();

        return view('bookshelves.index', compact('items'));
    }

    public function myLoans()
    {
        $records = BorrowRecord::with('details.bookCopy.book')
            ->where('user_id', auth()->id())
            ->latest()
            ->get();

        return view('borrows.my_loans', compact('records'));
    }

    public function borrowShow($id)
    {
        $record = BorrowRecord::with(['reader', 'librarian', 'details.bookCopy.book'])->findOrFail($id);

        return view('borrows.show', compact('record'));
    }

    public function createBook()
    {
        return view('books.create', ['categories' => Category::all()]);
    }

    public function editBook($id)
    {
        return view('books.edit', [
            'book' => Book::findOrFail($id),
            'categories' => Category::all(),
        ]);
    }

    public function usersIndex(Request $request)
    {
        $query = User::query();
        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($users) use ($search) {
                $users->where('full_name', 'like', "%{$search}%")
                    ->orWhere('student_code', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(15);

        return view('users.index', compact('users'));
    }

    public function createUser()
    {
        return view('users.create');
    }

    public function userShow($id)
    {
        $user = User::with('borrowRecords.details.bookCopy.book')->findOrFail($id);
        $finePaymentsAvailable = Schema::hasTable('fine_payments');
        $finePayments = $finePaymentsAvailable
            ? $user->finePayments()->with('paidBy')->latest('paid_at')->get()
            : collect();

        return view('users.show', compact('user', 'finePayments', 'finePaymentsAvailable'));
    }

    public function dashboardStats()
    {
        $stats = [
            'total_books' => Book::count(),
            'total_copies' => BookCopy::count(),
            'active_loans' => BorrowRecord::where('status', 'borrowing')->count(),
            'total_unpaid_fines' => User::sum('unpaid_fine'),
        ];

        return view('dashboard.index', compact('stats'));
    }
}

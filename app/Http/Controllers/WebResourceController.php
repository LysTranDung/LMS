<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Bookshelf;
use App\Models\Category;
use App\Models\User;
use App\Services\BookCopyInventoryService;
use App\Services\FinePaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class WebResourceController extends Controller
{
    // ----------------------------------------------------
    // 1. QUẢN LÝ SÁCH (BOOKS)
    // ----------------------------------------------------
    public function storeBook(Request $request, BookCopyInventoryService $inventory)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'author' => 'required|string|max:150',
            'publisher' => 'nullable|string|max:150',
            'publish_year' => 'nullable|integer',
            'base_price' => 'required|numeric|min:0',
            'total_quantity' => 'required|integer|min:1',
            'summary' => 'nullable|string',
        ]);

        $quantity = (int) $validated['total_quantity'];
        $book = DB::transaction(function () use ($validated, $quantity, $inventory) {
            $validated['total_quantity'] = 0;
            $validated['available_quantity'] = 0;
            $book = Book::create($validated);
            $inventory->addCopies($book, $quantity);

            return $book->fresh();
        });

        return redirect()->route('books.show', $book->id)
            ->with('success', "Đã thêm đầu sách '{$book->title}' và khởi tạo {$book->total_quantity} mã vạch.");
    }

    public function updateBook(Request $request, $id)
    {
        $book = Book::findOrFail($id);
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'author' => 'required|string|max:150',
            'publisher' => 'nullable|string|max:150',
            'publish_year' => 'nullable|integer',
            'base_price' => 'required|numeric|min:0',
            'summary' => 'nullable|string',
        ]);

        $book->update($validated);

        return redirect()->route('books.show', $book->id)
            ->with('success', "Đã cập nhật đầu sách '{$book->title}'.");
    }

    // ----------------------------------------------------
    // 2. QUẢN LÝ THỂ LOẠI (CATEGORIES)
    // ----------------------------------------------------
    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:categories,name',
            'description' => 'nullable|string',
        ]);

        Category::create($validated);

        return redirect()->back()->with('success', 'Thêm thể loại sách mới thành công.');
    }

    public function destroyCategory($id)
    {
        $category = Category::withCount('books')->findOrFail($id);

        if ($category->books_count > 0) {
            return redirect()->back()->with('error', "Không thể xóa thể loại '{$category->name}' vì đang có {$category->books_count} đầu sách thuộc thể loại này.");
        }

        $category->delete();

        return redirect()->back()->with('success', 'Đã xóa thể loại sách.');
    }

    // ----------------------------------------------------
    // 3. QUẢN LÝ ĐỘC GIẢ / NGUỒN NHÂN LỰC (USERS)
    // ----------------------------------------------------
    public function storeUser(Request $request)
    {
        $currentUser = auth()->user();

        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => 'required|in:admin,librarian,reader',
            'student_code' => 'nullable|string|unique:users,student_code',
        ]);

        if ($validated['role'] === 'reader' && empty($validated['student_code'])) {
            return redirect()->back()->withInput()->with('error', 'Độc giả bắt buộc phải có mã sinh viên.');
        }

        if ($currentUser->hasPermission('users.create')
            && ! $currentUser->hasPermission('users.update')
            && $validated['role'] !== 'reader') {
            return redirect()->back()->with('error', 'Thủ thư chỉ được phép tạo tài khoản Độc giả.');
        }

        $validated['password_hash'] = Hash::make($validated['password']);
        $validated['card_expiration_date'] = now()->addYear()->toDateString();
        $validated['status'] = 'active';

        User::create($validated);

        return redirect()->route('users.index')->with('success', 'Tạo tài khoản người dùng thành công.');
    }

    public function payFine($id, FinePaymentService $finePaymentService)
    {
        $validated = request()->validate([
            'amount' => ['nullable', 'numeric', 'min:0.01'],
        ]);

        [$user, $payment] = $finePaymentService->settle(
            $id,
            auth()->id(),
            $validated['amount'] ?? null
        );

        return redirect()->route('users.fine_payments.show', [$user->id, $payment->id])->with(
            'success',
            'Đã thu '.number_format($payment->amount)." VNĐ tiền phạt của độc giả {$user->full_name}."
        );
    }

    public function renewCard($id)
    {
        $user = User::findOrFail($id);
        $updates = ['card_expiration_date' => now()->addYear()->toDateString()];
        if ($user->status === 'expired') {
            $updates['status'] = 'active';
        }
        $user->update($updates);

        return redirect()->back()->with('success', "Đã gia hạn thẻ cho độc giả {$user->full_name} thêm 1 năm.");
    }

    // ----------------------------------------------------
    // 4. KỆ SÁCH CÁ NHÂN (BOOKSHELVES)
    // ----------------------------------------------------
    public function storeBookshelf(Request $request)
    {
        $request->validate(['book_id' => 'required|exists:books,id']);

        $existing = Bookshelf::where('user_id', auth()->id())
            ->where('book_id', $request->book_id)
            ->exists();
        if ($existing) {
            return redirect()->route('bookshelves.index')->with('success', 'Sách đã có trên kệ cá nhân.');
        }

        $maxItems = config('library.max_bookshelf_items', 3);
        $count = Bookshelf::where('user_id', auth()->id())->count();
        if ($count >= $maxItems) {
            return redirect()->back()->with('error', "Kệ sách của bạn đã đạt giới hạn tối đa ({$maxItems} cuốn).");
        }

        Bookshelf::firstOrCreate([
            'user_id' => auth()->id(),
            'book_id' => $request->book_id,
        ]);

        return redirect()->route('bookshelves.index')->with('success', 'Đã lưu sách vào kệ cá nhân.');
    }

    public function destroyBookshelf($bookId)
    {
        Bookshelf::where('user_id', auth()->id())
            ->where('book_id', $bookId)
            ->delete();

        return redirect()->back()->with('success', 'Đã bỏ sách khỏi kệ cá nhân.');
    }
}

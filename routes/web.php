<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{WebAuthController, WebBorrowController, WebPageController, WebResourceController};

/*
|--------------------------------------------------------------------------
| Web Routes (Giao diện Blade & Xử lý Form Web Session)
|--------------------------------------------------------------------------
*/

// Trang chủ & Đăng nhập
Route::view('/', 'home')->name('home');

Route::controller(WebAuthController::class)->group(function () {
    Route::get('/login', 'showLoginForm')->name('login');
    Route::post('/login', 'login')->name('login.store');
    Route::post('/logout', 'logout')->name('logout');
});

// Tra cứu công khai Sách & Thể loại
Route::get('/books', [WebPageController::class, 'booksIndex'])->name('books.index');
Route::get('/books/{id}', [WebPageController::class, 'bookShow'])->whereNumber('id')->name('books.show');
Route::get('/categories', [WebPageController::class, 'categoriesIndex'])->name('categories.index');
Route::redirect('/genres', '/categories');

// WEB AUTHENTICATED ROUTES
Route::middleware('auth')->group(function () {

    // Kệ sách & Lịch sử mượn cá nhân
    Route::controller(WebResourceController::class)->group(function () {
        Route::post('/web/bookshelves', 'storeBookshelf')->name('web.bookshelves.store');
        Route::delete('/web/bookshelves/{bookId}', 'destroyBookshelf')->name('web.bookshelves.destroy');
    });

    Route::get('/bookshelves', [WebPageController::class, 'bookshelvesIndex'])->name('bookshelves.index');
    Route::get('/borrows/my-loans', [WebPageController::class, 'myLoans'])->name('borrows.my_loans');

    // QUẢN LÝ NGHIỆP VỤ (Thủ thư & Admin)
    Route::middleware('role:admin,librarian')->group(function () {

        // Quầy Mượn - Trả Sách Web
        Route::controller(WebBorrowController::class)->group(function () {
            Route::get('/borrows', 'index')->name('borrows.index');
            Route::post('/borrows', 'store')->name('borrows.store');
            Route::post('/borrows/return', 'returnBook')->name('borrows.return');
        });

        Route::get('/borrows/{id}', [WebPageController::class, 'borrowShow'])->whereNumber('id')->name('borrows.show');
        Route::redirect('/loans', '/borrows');

        // Form Views Sách
        Route::get('/books/create', [WebPageController::class, 'createBook'])->name('books.create');
        Route::get('/books/{id}/edit', [WebPageController::class, 'editBook'])->whereNumber('id')->name('books.edit');

        // Form Handlers (Sách, Thể loại, Độc giả)
        Route::controller(WebResourceController::class)->group(function () {
            Route::post('/web/books', 'storeBook')->name('web.books.store');
            Route::put('/web/books/{id}', 'updateBook')->whereNumber('id')->name('web.books.update');
            Route::post('/web/categories', 'storeCategory')->name('web.categories.store');
            Route::delete('/web/categories/{id}', 'destroyCategory')->name('web.categories.destroy');
            Route::post('/web/users', 'storeUser')->name('web.users.store');
            Route::post('/web/users/{id}/pay-fine', 'payFine')->name('web.users.pay_fine');
            Route::post('/web/users/{id}/renew-card', 'renewCard')->name('web.users.renew_card');
        });

        // Quản lý người dùng Views
        Route::get('/users', [WebPageController::class, 'usersIndex'])->name('users.index');
        Route::get('/users/create', [WebPageController::class, 'createUser'])->name('users.create');
        Route::get('/users/{id}', [WebPageController::class, 'userShow'])->whereNumber('id')->name('users.show');
    });

    // Dashboard Báo cáo Admin
    Route::get('/dashboard/stats', [WebPageController::class, 'dashboardStats'])
        ->middleware('role:admin,librarian')
        ->name('dashboard.index');
});
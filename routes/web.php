<?php

use App\Http\Controllers\WebAuthController;
use App\Http\Controllers\WebBorrowController;
use App\Http\Controllers\WebPageController;
use App\Http\Controllers\WebResourceController;
use Illuminate\Support\Facades\Route;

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
    Route::middleware('permission:loans.view')->group(function () {

        // Quầy Mượn - Trả Sách Web
        Route::controller(WebBorrowController::class)->group(function () {
            Route::get('/borrows', 'index')->name('borrows.index');
            Route::get('/borrows/checkout', 'checkout')->name('borrows.checkout');
            Route::get('/borrows/checkin', 'checkin')->name('borrows.checkin');
            Route::get('/borrows/returns', 'returnHistory')->name('borrows.returns');
            Route::post('/borrows', 'store')->middleware('permission:loans.create')->name('borrows.store');
            Route::post('/borrows/return', 'returnBook')->middleware('permission:loans.return')->name('borrows.return');
        });

        Route::get('/borrows/{id}', [WebPageController::class, 'borrowShow'])->whereNumber('id')->name('borrows.show');
        Route::redirect('/loans', '/borrows');

        // Form Views Sách
        Route::get('/books/create', [WebPageController::class, 'createBook'])->middleware('permission:books.create')->name('books.create');
        Route::get('/books/{id}/edit', [WebPageController::class, 'editBook'])->whereNumber('id')->middleware('permission:books.update')->name('books.edit');

        // Form Handlers (Sách, Thể loại, Độc giả)
        Route::controller(WebResourceController::class)->group(function () {
            Route::post('/web/books', 'storeBook')->middleware('permission:books.create')->name('web.books.store');
            Route::put('/web/books/{id}', 'updateBook')->whereNumber('id')->middleware('permission:books.update')->name('web.books.update');
            Route::post('/web/categories', 'storeCategory')->middleware('permission:categories.manage')->name('web.categories.store');
            Route::delete('/web/categories/{id}', 'destroyCategory')->whereNumber('id')->middleware('permission:categories.manage')->name('web.categories.destroy');
            Route::post('/web/users', 'storeUser')->middleware('permission:users.create')->name('web.users.store');
            Route::post('/web/users/{id}/pay-fine', 'payFine')->middleware('permission:fines.collect')->name('web.users.pay_fine');
            Route::post('/web/users/{id}/renew-card', 'renewCard')->middleware('permission:cards.renew')->name('web.users.renew_card');
        });

        // Quản lý người dùng Views
        Route::get('/users', [WebPageController::class, 'usersIndex'])
            ->middleware('permission:users.view')
            ->name('users.index');
        Route::get('/users/create', [WebPageController::class, 'createUser'])
            ->middleware('permission:users.create')
            ->name('users.create');
        Route::get('/users/{userId}/fine-payments/{paymentId}', [WebPageController::class, 'finePaymentShow'])
            ->whereNumber('userId')
            ->whereNumber('paymentId')
            ->name('users.fine_payments.show');
        Route::get('/users/{id}', [WebPageController::class, 'userShow'])
            ->whereNumber('id')
            ->middleware('permission:users.view')
            ->name('users.show');
    });

    // Dashboard Báo cáo Admin
    Route::get('/dashboard/stats/export', [WebPageController::class, 'exportDashboardStats'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard.export');
    Route::get('/dashboard/stats', [WebPageController::class, 'dashboardStats'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard.index');
});

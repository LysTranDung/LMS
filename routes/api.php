<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\BookCopyController;
use App\Http\Controllers\Api\BookshelfController;
use App\Http\Controllers\Api\BorrowController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes (Prefix: /api/...)
|--------------------------------------------------------------------------
*/

// 1. PUBLIC ROUTES
Route::middleware(['force.json', 'throttle:60,1'])->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::get('/books', [BookController::class, 'index']);
    Route::get('/books/{id}', [BookController::class, 'show'])->whereNumber('id');
    Route::get('/categories', [CategoryController::class, 'index']);
});

// 2. PROTECTED ROUTES (Yêu cầu Token Sanctum)
Route::middleware(['force.json', 'auth:sanctum'])->group(function () {

    // Auth & Profile cá nhân
    Route::controller(AuthController::class)->group(function () {
        Route::post('/auth/logout', 'logout');
        Route::get('/auth/me', 'me');
        Route::put('/auth/change-password', 'changePassword');
    });

    // Phân hệ Sinh viên / Độc giả
    Route::middleware('check.card')->group(function () {
        Route::controller(BookshelfController::class)->group(function () {
            Route::get('/bookshelves', 'index');
            Route::post('/bookshelves', 'store');
            Route::delete('/bookshelves/{bookId}', 'destroy')->whereNumber('bookId');
        });

        Route::controller(BorrowController::class)->group(function () {
            Route::get('/borrows/my-loans', 'myLoans');
            Route::post('/borrows/{id}/extend', 'extendLoan')->whereNumber('id')->middleware('permission:self_loans.extend');
        })->middleware('permission:self_loans.view');
    });

    // Phân hệ Thủ thư & Admin (Nghiệp vụ quầy & Quản lý)
    Route::middleware('permission:loans.view')->group(function () {
        Route::controller(BorrowController::class)->group(function () {
            Route::get('/borrows', 'index');
            Route::post('/borrows', 'store')->middleware('permission:loans.create');
            Route::post('/borrows/return', 'returnBook')->middleware('permission:loans.return');
            Route::get('/borrows/{id}', 'show')->whereNumber('id');
        });

        Route::controller(BookCopyController::class)->group(function () {
            Route::get('/book-copies', 'index');
            Route::get('/book-copies/{barcode}', 'showByBarcode');
            Route::post('/book-copies/generate', 'generateCopies');
            Route::patch('/book-copies/{id}/status', 'updateStatus')->whereNumber('id');
        });

        // Tự động tạo CRUD routes cho Books và Users bằng apiResource
        Route::apiResource('books', BookController::class)->except(['index', 'show']);
        Route::apiResource('users', UserController::class)
            ->only(['index', 'show'])
            ->names([
                'index' => 'api.users.index',
                'show' => 'api.users.show',
            ]);
        Route::post('/users', [UserController::class, 'store'])->middleware('permission:users.create');

        Route::controller(UserController::class)->group(function () {
            Route::post('/users/{id}/pay-fine', 'payFine')->whereNumber('id')->middleware('permission:fines.collect');
            Route::post('/users/{id}/renew-card', 'renewCard')->whereNumber('id')->middleware('permission:cards.renew');
        });
    });

    // Phân hệ Admin Only
    Route::middleware('permission:dashboard.view')->group(function () {
        Route::controller(DashboardController::class)->group(function () {
            Route::get('/dashboard/stats', 'stats');
            Route::get('/dashboard/overdue-list', 'overdueList');
        });

        Route::apiResource('users', UserController::class)->except(['index', 'show', 'store']);
        Route::apiResource('categories', CategoryController::class)->except(['index']);
    });
});

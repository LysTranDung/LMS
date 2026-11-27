<?php

namespace App\Http\Controllers;

use App\Services\BorrowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class WebBorrowController extends Controller
{
    public function index()
    {
        return view('borrows.index');
    }

    public function store(Request $request, BorrowService $borrowService): RedirectResponse
    {
        $barcodes = $request->input('barcodes', []);
        if (is_array($barcodes)) {
            $request->merge([
                'barcodes' => array_values(array_filter(
                    $barcodes,
                    static fn ($barcode) => $barcode !== null && $barcode !== ''
                )),
            ]);
        }

        $maxBorrowBooks = config('library.max_borrow_books', 3);
        $validated = $request->validate([
            'student_code' => ['required', 'string', 'exists:users,student_code'],
            'barcodes' => ['required', 'array', 'min:1', 'max:'.$maxBorrowBooks],
            'barcodes.*' => ['required', 'string'],
        ]);

        try {
            $borrowService->createBorrowRecord(
                $validated['student_code'],
                $validated['barcodes'],
                $request->user()->id
            );
        } catch (HttpExceptionInterface $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Lập phiếu mượn sách thành công.');
    }

    public function returnBook(Request $request, BorrowService $borrowService): RedirectResponse
    {
        $validated = $request->validate([
            'barcode' => ['required', 'string', 'exists:book_copies,barcode'],
            'condition_on_return' => ['required', 'in:intact,slightly_damaged,severely_damaged,lost'],
        ]);

        try {
            $detail = $borrowService->returnBookCopy(
                $validated['barcode'],
                $validated['condition_on_return']
            );
        } catch (HttpExceptionInterface $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with(
            'success',
            'Trả sách thành công. Tiền phạt: '.number_format($detail->fine_amount).' VNĐ.'
        );
    }
}

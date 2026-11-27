<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BorrowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'student_code' => 'required|exists:users,student_code',
            'barcodes' => 'required|array|min:1',
            'barcodes.*' => 'exists:book_copies,barcode',
        ];
    }

    public function messages(): array
    {
        return [
            'student_code.required' => 'Student code is required.',
            'student_code.exists' => 'Student code does not exist in system.',
            'barcodes.required' => 'At least one book barcode must be scanned.',
            'barcodes.*.exists' => 'One or more scanned barcodes are invalid.',
        ];
    }
}

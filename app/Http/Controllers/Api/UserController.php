<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\FinePaymentService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    /**
     * Lấy danh sách người dùng (Có lọc theo vai trò và tìm kiếm)
     */
    public function index(Request $request)
    {
        $query = User::query();

        // Lọc theo vai trò: admin, librarian, reader
        if ($request->has('role') && ! empty($request->role)) {
            $query->where('role', $request->role);
        }

        // Tìm kiếm đa tiêu chí: Tên, Mã sinh viên, Email
        if ($request->has('search') && ! empty($request->search)) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('student_code', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->orderBy('id', 'desc')->paginate(15);

        return response()->json([
            'status' => 'success',
            'data' => $users,
        ], 200);
    }

    /**
     * Tạo mới tài khoản người dùng (Phân quyền RBAC chặt chẽ)
     */
    public function store(Request $request)
    {
        $currentUser = $request->user();

        $validated = $request->validate([
            'full_name' => 'required|string|max:100',
            'email' => 'required|email|max:100|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => 'required|in:admin,librarian,reader',
            'student_code' => 'nullable|string|max:50|unique:users,student_code',
            'employee_code' => 'nullable|string|max:50|unique:users,employee_code',
            'phone' => 'nullable|string|max:20',
            'card_expiration_date' => 'nullable|date',
        ]);

        // RBAC CHECK: Thủ thư chỉ được phép tạo Độc giả (reader)
        if ($currentUser
            && $currentUser->hasPermission('users.create')
            && ! $currentUser->hasPermission('users.update')
            && $validated['role'] !== 'reader') {
            return response()->json([
                'status' => 'error',
                'message' => 'Thủ thư chỉ được phép tạo tài khoản Độc giả (reader).',
            ], 403);
        }

        // Kiểm tra độc giả sinh viên bắt buộc phải có student_code
        if ($validated['role'] === 'reader' && empty($validated['student_code'])) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tài khoản Độc giả yêu cầu phải có Mã sinh viên (student_code).',
            ], 422);
        }

        // Hash mật khẩu an toàn
        $validated['password_hash'] = Hash::make($request->password);

        // Tự động gia hạn thẻ 1 năm nếu không chỉ định ngày hết hạn
        if ($validated['role'] === 'reader' && empty($validated['card_expiration_date'])) {
            $validated['card_expiration_date'] = Carbon::now()->addYear()->toDateString();
        }

        $user = User::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Tạo tài khoản người dùng thành công.',
            'data' => $user,
        ], 201);
    }

    /**
     * Xem chi tiết thông tin và lịch sử mượn trả của người dùng
     */
    public function show($id)
    {
        $user = User::with(['borrowRecords.details.bookCopy.book'])->find($id);

        if (! $user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Không tìm thấy người dùng trong hệ thống.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $user,
        ], 200);
    }

    /**
     * Cập nhật thông tin người dùng
     */
    public function update(Request $request, $id)
    {
        $user = User::find($id);

        if (! $user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Không tìm thấy người dùng.',
            ], 404);
        }

        $validated = $request->validate([
            'full_name' => 'sometimes|string|max:100',
            'phone' => 'sometimes|nullable|string|max:20',
            'status' => 'sometimes|in:active,locked,expired',
            'card_expiration_date' => 'sometimes|nullable|date',
            'role' => 'sometimes|in:admin,librarian,reader',
        ]);

        if ($request->filled('password')) {
            $request->validate(['password' => 'string|min:6']);
            $validated['password_hash'] = Hash::make($request->password);
        }

        $user->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Cập nhật thông tin thành công.',
            'data' => $user,
        ], 200);
    }

    /**
     * Xóa mềm người dùng (Soft Delete) - Có kiểm tra ràng buộc mượn sách
     */
    public function destroy(Request $request, $id)
    {
        $user = User::find($id);

        if (! $user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Không tìm thấy người dùng.',
            ], 404);
        }

        if ((int) $request->user()->id === (int) $user->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Bạn không thể xóa tài khoản đang đăng nhập.',
            ], 409);
        }

        if ($user->unpaid_fine > 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'Không thể xóa người dùng còn nợ tiền phạt.',
            ], 409);
        }

        // Chặn xóa nếu độc giả chưa trả hết sách
        $hasActiveLoans = $user->borrowRecords()
            ->whereIn('status', ['borrowing', 'overdue'])
            ->exists();
        if ($hasActiveLoans) {
            return response()->json([
                'status' => 'error',
                'message' => 'Không thể xóa người dùng đang có phiếu mượn chưa hoàn tất.',
            ], 409);
        }

        $user->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Đã xóa người dùng thành công.',
        ], 200);
    }

    /**
     * Thanh toán / Trừ nợ tiền phạt cho Độc giả
     */
    public function payFine(Request $request, $id, FinePaymentService $finePaymentService)
    {
        $validated = $request->validate([
            'amount' => ['nullable', 'numeric', 'min:0.01'],
        ]);

        [$user, $payment] = $finePaymentService->settle(
            (int) $id,
            $request->user()->id,
            $validated['amount'] ?? null
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Fine payment recorded successfully.',
            'data' => [
                'user' => $user,
                'payment' => $payment,
            ],
        ], 200);
    }

    /**
     * Gia hạn thẻ thư viện cho Độc giả
     */
    public function renewCard(Request $request, $id)
    {
        $user = User::find($id);

        if (! $user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Không tìm thấy người dùng.',
            ], 404);
        }

        $newExpirationDate = Carbon::now()->addYear()->toDateString();
        $updates = ['card_expiration_date' => $newExpirationDate];
        if ($user->status === 'expired') {
            $updates['status'] = 'active';
        }
        $user->update($updates);

        return response()->json([
            'status' => 'success',
            'message' => "Gia hạn thẻ thư viện thành công đến ngày {$newExpirationDate}.",
            'data' => $user,
        ], 200);
    }
}

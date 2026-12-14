<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;

class CheckCardStatus
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && $user->hasPermission('self_loans.view')) {
            if ($user->status !== 'active') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Tài khoản độc giả đang bị khóa hoặc ngưng hoạt động.',
                ], 403);
            }

            if (! $user->card_expiration_date) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Độc giả chưa được cấp thẻ thư viện.',
                ], 403);
            }

            if (Carbon::parse($user->card_expiration_date)->endOfDay()->isPast()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Thẻ thư viện của bạn đã hết hạn. Vui lòng liên hệ Thủ thư để gia hạn!',
                ], 403);
            }
        }

        return $next($request);
    }
}

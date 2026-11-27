<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Carbon\Carbon;

class CheckCardStatus
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && $user->role === 'reader') {
            if ($user->status !== 'active') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Tài khoản độc giả đang bị khóa hoặc ngưng hoạt động.'
                ], 403);
            }

            if ($user->card_expiration_date && Carbon::parse($user->card_expiration_date)->isPast()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Thẻ thư viện của bạn đã hết hạn. Vui lòng liên hệ Thủ thư để gia hạn!'
                ], 403);
            }
        }

        return $next($request);
    }
}
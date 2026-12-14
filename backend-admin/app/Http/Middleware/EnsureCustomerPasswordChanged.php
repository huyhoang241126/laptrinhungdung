<?php

namespace App\Http\Middleware;

use App\Models\Customer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomerPasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $authenticated = $request->user();

        if ($authenticated instanceof Customer && $authenticated->mustChangePassword()) {
            return response()->json([
                'message' => 'Bạn cần đổi mật khẩu tạm trước khi tiếp tục sử dụng ứng dụng.',
                'code' => 'password_change_required',
            ], 428);
        }

        return $next($request);
    }
}


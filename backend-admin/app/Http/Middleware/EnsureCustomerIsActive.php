<?php

namespace App\Http\Middleware;

use App\Models\Customer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomerIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $authenticated = $request->user();

        if (! ($authenticated instanceof Customer)) {
            return response()->json([
                'message' => 'Tài khoản hiện tại không thuộc phân hệ Khách hàng thành viên.',
            ], 403);
        }

        if ($authenticated->trashed() || $authenticated->isLocked()) {
            $currentToken = $authenticated->currentAccessToken();
            if ($currentToken && method_exists($currentToken, 'delete')) {
                $currentToken->delete();
            }
            $authenticated->tokens()->delete();

            return response()->json([
                'message' => 'Tài khoản khách hàng của bạn đã bị khóa hoặc ngừng hoạt động. Vui lòng liên hệ nhân viên tại quầy.',
            ], 403);
        }

        return $next($request);
    }
}


<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chặn tài khoản không phải nhân sự (User) hoặc tài khoản bị khóa (status = locked).
 * API: 403 JSON. Web: đăng xuất và quay về trang đăng nhập.
 */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! ($user instanceof User)) {
            return response()->json([
                'message' => 'Tài khoản Khách hàng không được phép truy cập phân hệ Nhân viên / Quản trị.',
            ], 403);
        }

        if ($user && $user->isLocked()) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => 'Tài khoản của bạn đã bị khóa.'], 403);
            }

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')->withErrors(['email' => 'Tài khoản của bạn đã bị khóa.']);
        }

        return $next($request);
    }
}

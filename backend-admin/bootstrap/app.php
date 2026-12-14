<?php

use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\EnsureCustomerIsActive;
use App\Http\Middleware\EnsureCustomerPasswordChanged;
use App\Http\Middleware\EnsureIsAdmin;
use App\Http\Middleware\EnsureWebStaffOrAdmin;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => EnsureIsAdmin::class,
            'admin.only' => EnsureIsAdmin::class,
            'web.staff' => EnsureWebStaffOrAdmin::class,
            'active' => EnsureAccountActive::class,
            'customer.active' => EnsureCustomerIsActive::class,
            'customer.password_changed' => EnsureCustomerPasswordChanged::class,
        ]);

        // Trang web quản trị: chưa đăng nhập → /project/login (API trả 401 JSON).
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : route('admin.login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Mọi lỗi của /api/* đều trả JSON.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Không lộ chi tiết model/bản ghi khi không tìm thấy: luôn trả 404 chung.
        $exceptions->render(function (ModelNotFoundException|NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => 'Không tìm thấy dữ liệu.'], 404);
            }
        });
    })->create();

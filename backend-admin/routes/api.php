<?php

use App\Http\Controllers\Admin\MenuSuggestionController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Customer\CustomerAuthController;
use App\Http\Controllers\Api\Customer\CustomerCatalogController;
use App\Http\Controllers\Api\Customer\CustomerLoyaltyController;
use App\Http\Controllers\Api\Customer\CustomerOrderController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\HistoryController;
use App\Http\Controllers\Api\MeController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\TableController;
use Illuminate\Support\Facades\Route;

// ---- Public Endpoint kiểm tra kết nối Dynamic-IP ----
Route::get('ping', [CustomerCatalogController::class, 'ping']);

// =========================================================================
// PHÂN HỆ 1: MOBILE APP KHÁCH HÀNG (/api/customer/*)
// =========================================================================
Route::prefix('customer')->group(function () {
    // Đăng ký & Đăng nhập dành cho Khách hàng thành viên bằng SĐT (giới hạn tần suất chống brute-force)
    Route::post('register', [CustomerAuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('login', [CustomerAuthController::class, 'login'])->middleware('throttle:10,1');

    // Các route yêu cầu Bearer Token của Customer đang hoạt động ('customer.active')
    Route::middleware(['auth:sanctum', 'customer.active'])->group(function () {
        // Các route vẫn được phép khi must_change_password = true
        Route::post('logout', [CustomerAuthController::class, 'logout']);
        Route::get('profile', [CustomerAuthController::class, 'profile']);
        Route::post('change-password', [CustomerAuthController::class, 'changePassword'])
            ->middleware('throttle:5,1');

        // Toàn bộ các route nghiệp vụ còn lại yêu cầu đã đổi mật khẩu tạm (trả 428 nếu chưa đổi)
        Route::middleware('customer.password_changed')->group(function () {
            Route::put('profile', [CustomerAuthController::class, 'updateProfile']);

            // Quét QR Bàn & Thực đơn
            Route::get('tables/verify-qr', [CustomerCatalogController::class, 'verifyQr'])
                ->middleware('throttle:30,1');
            Route::get('categories', [CustomerCatalogController::class, 'categories']);
            Route::get('products', [CustomerCatalogController::class, 'products']);
            Route::get('products/{id}', [CustomerCatalogController::class, 'show'])->whereNumber('id');

            // Tích điểm, Hạng thành viên, Lịch sử điểm & Đổi Voucher
            Route::get('vouchers', [CustomerLoyaltyController::class, 'vouchers']);
            Route::post('vouchers/{id}/redeem', [CustomerLoyaltyController::class, 'redeem'])
                ->whereNumber('id')
                ->middleware('throttle:20,1');
            Route::get('my-vouchers', [CustomerLoyaltyController::class, 'myVouchers']);
            Route::get('point-transactions', [CustomerLoyaltyController::class, 'pointTransactions']);

            // Đặt món Trả trước (VietQR / Voucher 0đ) & Theo dõi tiến trình pha chế
            Route::get('orders', [CustomerOrderController::class, 'index']);
            Route::post('orders', [CustomerOrderController::class, 'store'])->middleware('throttle:30,1');
            Route::get('orders/{id}', [CustomerOrderController::class, 'show'])->whereNumber('id');
            Route::post('orders/{id}/confirm-transfer', [CustomerOrderController::class, 'confirmTransfer'])
                ->whereNumber('id')
                ->middleware('throttle:20,1');
            Route::post('orders/{id}/cancel', [CustomerOrderController::class, 'cancel'])->whereNumber('id');
        });
    });
});

// =========================================================================
// PHÂN HỆ 2: NHÂN VIÊN & QUẢN TRỊ VIÊN POS (GIỮ NGUYÊN 100% TƯƠNG THÍCH)
// =========================================================================
Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout']);

    Route::get('me', [MeController::class, 'show']);
    Route::put('me', [MeController::class, 'update']);
    Route::put('me/password', [MeController::class, 'updatePassword']);

    Route::get('categories', [MenuController::class, 'categories']);
    Route::get('products', [MenuController::class, 'products']);
    Route::get('tables', [TableController::class, 'index']);

    Route::get('orders', [OrderController::class, 'index']);
    Route::post('orders', [OrderController::class, 'store']);
    Route::get('orders/{id}', [OrderController::class, 'show'])->whereNumber('id');
    Route::post('orders/{id}/items', [OrderController::class, 'addItems'])->whereNumber('id');
    Route::patch('orders/{id}/items/{item_id}', [OrderController::class, 'updateItem'])->whereNumber(['id', 'item_id']);
    Route::delete('orders/{id}/items/{item_id}', [OrderController::class, 'removeItem'])->whereNumber(['id', 'item_id']);
    Route::put('orders/{id}/customer', [OrderController::class, 'attachCustomer'])->whereNumber('id');
    Route::post('orders/{id}/transfer', [OrderController::class, 'transfer'])->whereNumber('id');
    Route::post('orders/{id}/cancel', [OrderController::class, 'cancel'])->whereNumber('id');
    Route::post('orders/{id}/pay', [OrderController::class, 'pay'])->whereNumber('id');
    Route::post('orders/{id}/refund', [OrderController::class, 'refund'])->whereNumber('id');

    Route::get('customers', [CustomerController::class, 'index']);
    Route::post('customers', [CustomerController::class, 'store']);
    Route::put('customers/{id}', [CustomerController::class, 'update'])->whereNumber('id');

    Route::get('reservations', [ReservationController::class, 'index']);
    Route::post('reservations', [ReservationController::class, 'store']);
    Route::patch('reservations/{id}/status', [ReservationController::class, 'updateStatus'])->whereNumber('id');
    Route::put('reservations/{id}', [ReservationController::class, 'updateStatus'])->whereNumber('id');

    Route::get('history/today', [HistoryController::class, 'today']);

    // Gợi ý Món, Size, Tùy chọn & Topping chuẩn REST (dành cho Admin / Quản lý menu)
    Route::middleware('admin.only')->group(function () {
        Route::get('suggestions/dishes', [MenuSuggestionController::class, 'dishes']);
        Route::get('suggestions/toppings', [MenuSuggestionController::class, 'toppings']);
        Route::get('suggestions/sizes', [MenuSuggestionController::class, 'sizes']);
        Route::get('suggestions/options', [MenuSuggestionController::class, 'options']);
    });
});

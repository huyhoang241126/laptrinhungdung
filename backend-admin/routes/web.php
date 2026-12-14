<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BankSettingController;
use App\Http\Controllers\Admin\BaristaController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MenuSuggestionController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PosController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductOptionController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\TableController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VoucherController;
use App\Http\Controllers\PublicMenuController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Thực đơn công khai đặt tại quầy (hỗ trợ xem web & In A4 / Xuất PDF)
Route::get('/menu', [PublicMenuController::class, 'index'])->name('public.menu');

Route::get('/', function () {
    if (Auth::check() && Auth::user()?->isStaff()) {
        return redirect()->route('admin.barista.index');
    }

    return redirect()->route('admin.dashboard');
});

// Alias chuẩn REST ở root cho Service gợi ý món, size, tùy chọn & topping (yêu cầu đăng nhập Admin)
Route::middleware(['auth', 'active', 'admin.only'])->group(function () {
    Route::get('suggestions/dishes', [MenuSuggestionController::class, 'dishes'])->name('suggestions.dishes');
    Route::get('suggestions/toppings', [MenuSuggestionController::class, 'toppings'])->name('suggestions.toppings');
    Route::get('suggestions/sizes', [MenuSuggestionController::class, 'sizes'])->name('suggestions.sizes');
    Route::get('suggestions/options', [MenuSuggestionController::class, 'options'])->name('suggestions.options');
});

Route::prefix('project')->group(function () {
    // Đăng nhập Web Portal (cho phép cả Admin & Staff đang 'active')
    Route::get('login', [AuthController::class, 'showLogin'])->name('admin.login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('admin.login.submit');

    // =====================================================================
    // KHU VỰC DÀNH CHO CẢ ADMIN VÀ STAFF ('web.staff')
    // =====================================================================
    Route::middleware(['auth', 'active', 'web.staff'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('admin.logout');

        // Màn hình Bán tại quầy POS (cho phép cả Staff và Admin)
        Route::prefix('pos')->name('admin.pos.')->group(function () {
            Route::get('/', [PosController::class, 'index'])->name('index');
            Route::get('/customers/search', [PosController::class, 'searchCustomers'])->name('customers.search');
            Route::post('/orders', [PosController::class, 'store'])->name('orders.store');
        });

        // Màn hình Pha chế & Xác nhận VietQR / Tiền mặt gần thời gian thực (polling)
        Route::prefix('barista')->name('admin.barista.')->group(function () {
            Route::get('/', [BaristaController::class, 'index'])->name('index');
            Route::get('/feed', [BaristaController::class, 'feed'])->name('feed');
            Route::post('/orders/{order}/confirm-payment', [BaristaController::class, 'confirmPayment'])->whereNumber('order')->name('confirm-payment');
            Route::post('/orders/{order}/status', [BaristaController::class, 'updateStatus'])->whereNumber('order')->name('status');
            Route::post('/orders/{order}/cancel', [BaristaController::class, 'cancel'])->whereNumber('order')->name('cancel');
            Route::post('/orders/{order}/refund', [BaristaController::class, 'refund'])->whereNumber('order')->name('refund');
        });

        // In Bill Nhiệt 80mm, In Tem Dán Ly 50x30mm & Hoàn tiền đơn đã trả (cho cả Staff và Admin)
        Route::get('orders/{id}/print', [OrderController::class, 'print'])->whereNumber('id')->name('admin.orders.print');
        Route::get('orders/{id}/labels', [OrderController::class, 'labels'])->whereNumber('id')->name('admin.orders.labels');
        Route::post('orders/{id}/refund', [OrderController::class, 'refund'])->whereNumber('id')->name('admin.orders.refund');

        // Bàn ăn, In QR, Đổi QR chống spam & Trả bàn trống
        Route::prefix('tables')->name('admin.tables.')->group(function () {
            Route::get('/', [TableController::class, 'index'])->name('index');
            Route::get('/{id}/current-orders', [TableController::class, 'currentOrders'])->whereNumber('id')->name('current-orders');
            Route::get('/qr-print-all', [TableController::class, 'qrPrintAll'])->name('qr-print-all');
            Route::get('/{id}/qr-print', [TableController::class, 'qrPrint'])->whereNumber('id')->name('qr-print');
            Route::post('/{id}/regenerate-qr', [TableController::class, 'regenerateQr'])->whereNumber('id')->name('regenerate-qr');
            Route::post('/{id}/release', [TableController::class, 'release'])->whereNumber('id')->name('release');
            Route::post('/reservations', [TableController::class, 'storeReservation'])->name('reservations.store');
            Route::post('/reservations/{id}/status', [TableController::class, 'updateReservationStatus'])->whereNumber('id')->name('reservations.status');
        });
    });

    // =====================================================================
    // KHU VỰC QUẢN TRỊ CẤP CAO CHỈ DÀNH CHO ADMIN ('admin.only')
    // =====================================================================
    Route::middleware(['auth', 'active', 'admin.only'])->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('dashboard', [DashboardController::class, 'index'])->name('admin.dashboard.index');

        // Báo cáo doanh thu & Xuất CSV (chỉ Admin)
        Route::prefix('reports')->name('admin.reports.')->group(function () {
            Route::get('/', [ReportController::class, 'index'])->name('index');
            Route::get('/export', [ReportController::class, 'export'])->name('export');
        });

        // Thêm / Sửa / Xóa cấu trúc Bàn ăn (chỉ Admin)
        Route::prefix('tables')->name('admin.tables.')->group(function () {
            Route::post('/', [TableController::class, 'store'])->name('store');
            Route::put('/{id}', [TableController::class, 'update'])->whereNumber('id')->name('update');
            Route::delete('/{id}', [TableController::class, 'destroy'])->whereNumber('id')->name('destroy');
        });

        // Quản trị Nhân viên
        Route::prefix('users')->name('admin.users.')->group(function () {
            Route::get('/', [UserController::class, 'index'])->name('index');
            Route::get('/create', [UserController::class, 'create'])->name('create');
            Route::post('/', [UserController::class, 'store'])->name('store');
            Route::get('/{id}/edit', [UserController::class, 'edit'])->whereNumber('id')->name('edit');
            Route::put('/{id}', [UserController::class, 'update'])->whereNumber('id')->name('update');
            Route::delete('/{id}', [UserController::class, 'destroy'])->whereNumber('id')->name('destroy');
            Route::post('/{id}/toggle-lock', [UserController::class, 'toggleLock'])->whereNumber('id')->name('toggle-lock');
        });

        // Quản trị Danh mục
        Route::prefix('categories')->name('admin.categories.')->group(function () {
            Route::get('/', [CategoryController::class, 'index'])->name('index');
            Route::get('/trash', [CategoryController::class, 'trash'])->name('trash');
            Route::post('/{id}/restore', [CategoryController::class, 'restore'])->whereNumber('id')->name('restore');
            Route::delete('/{id}/force', [CategoryController::class, 'forceDestroy'])->whereNumber('id')->name('force-destroy');
            Route::post('/', [CategoryController::class, 'store'])->name('store');
            Route::put('/{id}', [CategoryController::class, 'update'])->whereNumber('id')->name('update');
            Route::delete('/{id}', [CategoryController::class, 'destroy'])->whereNumber('id')->name('destroy');
        });

        // Gợi ý Món, Size, Tùy chọn & Topping cho màn hình Tạo món
        Route::get('suggestions/dishes', [MenuSuggestionController::class, 'dishes'])->name('admin.suggestions.dishes');
        Route::get('suggestions/toppings', [MenuSuggestionController::class, 'toppings'])->name('admin.suggestions.toppings');
        Route::get('suggestions/sizes', [MenuSuggestionController::class, 'sizes'])->name('admin.suggestions.sizes');
        Route::get('suggestions/options', [MenuSuggestionController::class, 'options'])->name('admin.suggestions.options');

        // Quản trị Thực đơn (Đồ uống)
        Route::prefix('products')->name('admin.products.')->group(function () {
            Route::get('/', [ProductController::class, 'index'])->name('index');
            Route::get('/trash', [ProductController::class, 'trash'])->name('trash');
            Route::post('/{id}/restore', [ProductController::class, 'restore'])->whereNumber('id')->name('restore');
            Route::delete('/{id}/force', [ProductController::class, 'forceDestroy'])->whereNumber('id')->name('force-destroy');
            Route::get('/create', [ProductController::class, 'create'])->name('create');
            Route::post('/', [ProductController::class, 'store'])->name('store');
            Route::get('/{id}/edit', [ProductController::class, 'edit'])->whereNumber('id')->name('edit');
            Route::put('/{id}', [ProductController::class, 'update'])->whereNumber('id')->name('update');
            Route::post('/{id}/toggle-status', [ProductController::class, 'toggleStatus'])->whereNumber('id')->name('toggle-status');
            Route::delete('/{id}', [ProductController::class, 'destroy'])->whereNumber('id')->name('destroy');

            // Quản lý Nhóm tùy chọn & Tùy chọn con ngay trong trang Sửa món
            Route::post('/{product}/option-groups', [ProductOptionController::class, 'storeGroup'])->whereNumber('product')->name('option-groups.store');
            Route::put('/{product}/option-groups/{group}', [ProductOptionController::class, 'updateGroup'])->whereNumber(['product', 'group'])->name('option-groups.update');
            Route::post('/{product}/option-groups/{group}/toggle', [ProductOptionController::class, 'toggleGroup'])->whereNumber(['product', 'group'])->name('option-groups.toggle');
            Route::delete('/{product}/option-groups/{group}', [ProductOptionController::class, 'destroyGroup'])->whereNumber(['product', 'group'])->name('option-groups.destroy');

            Route::post('/{product}/option-groups/{group}/options', [ProductOptionController::class, 'storeOption'])->whereNumber(['product', 'group'])->name('options.store');
            Route::put('/{product}/options/{option}', [ProductOptionController::class, 'updateOption'])->whereNumber(['product', 'option'])->name('options.update');
            Route::post('/{product}/options/{option}/toggle', [ProductOptionController::class, 'toggleOption'])->whereNumber(['product', 'option'])->name('options.toggle');
            Route::delete('/{product}/options/{option}', [ProductOptionController::class, 'destroyOption'])->whereNumber(['product', 'option'])->name('options.destroy');
        });

        // Quản trị Voucher & Kho Đổi thưởng
        Route::prefix('vouchers')->name('admin.vouchers.')->group(function () {
            Route::get('/', [VoucherController::class, 'index'])->name('index');
            Route::get('/trash', [VoucherController::class, 'trash'])->name('trash');
            Route::post('/{id}/restore', [VoucherController::class, 'restore'])->whereNumber('id')->name('restore');
            Route::delete('/{id}/force', [VoucherController::class, 'forceDestroy'])->whereNumber('id')->name('force-destroy');
            Route::get('/create', [VoucherController::class, 'create'])->name('create');
            Route::post('/', [VoucherController::class, 'store'])->name('store');
            Route::get('/{id}/edit', [VoucherController::class, 'edit'])->whereNumber('id')->name('edit');
            Route::put('/{id}', [VoucherController::class, 'update'])->whereNumber('id')->name('update');
            Route::post('/{id}/toggle', [VoucherController::class, 'toggle'])->whereNumber('id')->name('toggle');
            Route::delete('/{id}', [VoucherController::class, 'destroy'])->whereNumber('id')->name('destroy');
        });

        // Cấu hình Ngân hàng VietQR
        Route::get('bank-settings', [BankSettingController::class, 'edit'])->name('admin.bank-settings.edit');
        Route::put('bank-settings', [BankSettingController::class, 'update'])->name('admin.bank-settings.update');

        // Quản trị Khách hàng thành viên & Lịch sử điểm Loyalty
        Route::prefix('customers')->name('admin.customers.')->group(function () {
            Route::get('/', [CustomerController::class, 'index'])->name('index');
            Route::get('/trash', [CustomerController::class, 'trash'])->name('trash');
            Route::post('/{id}/restore', [CustomerController::class, 'restore'])->whereNumber('id')->name('restore');
            Route::delete('/{id}/force', [CustomerController::class, 'forceDestroy'])->whereNumber('id')->name('force-destroy');
            Route::post('/', [CustomerController::class, 'store'])->name('store');
            Route::post('/loyalty-settings', [CustomerController::class, 'updateLoyaltySettings'])->name('loyalty-settings');
            Route::get('/{id}/points', [CustomerController::class, 'points'])->whereNumber('id')->name('points');
            Route::put('/{id}', [CustomerController::class, 'update'])->whereNumber('id')->name('update');
            Route::post('/{id}/temporary-password', [CustomerController::class, 'issueTemporaryPassword'])->whereNumber('id')->name('temporary-password');
            Route::post('/{id}/toggle-lock', [CustomerController::class, 'toggleLock'])->whereNumber('id')->name('toggle-lock');
            Route::delete('/{id}', [CustomerController::class, 'destroy'])->whereNumber('id')->name('destroy');
        });

        // Quản trị Lịch sử Đơn hàng
        Route::prefix('orders')->name('admin.orders.')->group(function () {
            Route::get('/', [OrderController::class, 'index'])->name('index');
            Route::get('/{id}', [OrderController::class, 'show'])->whereNumber('id')->name('show');
        });

        // Nhật ký thao tác quản trị (Audit Log — chỉ đọc, không có sửa/xóa)
        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('admin.audit-logs.index');
    });
});

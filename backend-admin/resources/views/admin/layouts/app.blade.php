<!DOCTYPE html>
<html lang="vi" data-theme="light" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Quản trị Hệ thống') - Coffee Shop CMS</title>
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('coffee_admin_theme');
                if (saved === 'dark' || saved === 'light') {
                    document.documentElement.setAttribute('data-theme', saved);
                    document.documentElement.setAttribute('data-bs-theme', saved);
                }
            } catch (e) {}
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --coffee-primary: #6F4E37;
            --coffee-primary-dark: #4A3222;
            --coffee-accent: #C87D55;
            --coffee-bg: #F8F5F2;
            --coffee-card: #FFFFFF;
            --coffee-text: #1E1B18;
            --coffee-border: #E6DEC8;
        }
        body {
            background-color: var(--coffee-bg);
            color: var(--coffee-text);
            font-family: 'Be Vietnam Pro', system-ui, -apple-system, sans-serif;
            font-size: 0.92rem;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .coffee-navbar {
            background: linear-gradient(135deg, #2C1E16 0%, #4A3222 100%);
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .navbar-brand {
            font-weight: 700;
            letter-spacing: 0.02em;
        }
        .brand-icon {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: linear-gradient(135deg, #C87D55 0%, #8D5B4C 100%);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #fff;
        }
        .nav-link {
            color: rgba(255,255,255,0.84) !important;
            border-radius: 999px;
            padding: 0.38rem 0.78rem !important;
            font-weight: 500;
            font-size: 0.85rem;
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .nav-link:hover {
            color: #fff !important;
            background-color: rgba(255,255,255,0.12);
        }
        .nav-link.active {
            color: #fff !important;
            background-color: #C87D55;
            font-weight: 600;
        }
        .nav-link-barista {
            border: 1px solid rgba(230, 161, 92, 0.55);
        }
        .card {
            background-color: var(--coffee-card);
            border: 1px solid var(--coffee-border);
            border-radius: 14px;
            box-shadow: 0 2px 10px rgba(44, 30, 22, 0.04);
        }
        .card-header {
            background-color: var(--coffee-card);
            border-bottom: 1px solid var(--coffee-border);
            font-weight: 600;
            padding: 0.85rem 1.2rem;
        }
        .btn-coffee {
            background-color: var(--coffee-primary);
            border-color: var(--coffee-primary);
            color: #fff;
            font-weight: 600;
        }
        .btn-coffee:hover {
            background-color: var(--coffee-primary-dark);
            border-color: var(--coffee-primary-dark);
            color: #fff;
        }
        .table thead th {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #6B5E53;
            background-color: #F4EFEA;
            border-bottom: 1px solid var(--coffee-border);
        }
        .coffee-footer {
            background-color: var(--coffee-card);
        }
        [data-bs-theme="dark"] {
            --coffee-bg: #181310;
            --coffee-card: #241C17;
            --coffee-text: #F3ECE5;
            --coffee-border: #3D3028;
        }
        [data-bs-theme="dark"] .table thead th {
            color: #D7C7B8;
            background-color: #2E241E;
        }
        [data-bs-theme="dark"] .bg-light,
        [data-bs-theme="dark"] .bg-light.text-dark {
            background-color: #332821 !important;
            color: #F3ECE5 !important;
            border-color: #4B3B31 !important;
        }
        [data-bs-theme="dark"] .text-dark:not(.bg-warning):not(.bg-info):not(.bg-white):not(.btn-warning):not(.btn-outline-warning) {
            color: #F3ECE5 !important;
        }
        [data-bs-theme="dark"] .bg-warning-subtle.text-dark {
            color: #FFD966 !important;
        }
        [data-bs-theme="dark"] .bg-secondary-subtle.text-dark,
        [data-bs-theme="dark"] .bg-dark-subtle.text-dark {
            background-color: #3A302A !important;
            color: #F3ECE5 !important;
            border: 1px solid #594A40 !important;
        }
        [data-bs-theme="dark"] .btn-outline-warning,
        [data-bs-theme="dark"] .btn-outline-warning.text-dark {
            color: #FFC107 !important;
            border-color: #FFC107;
        }
        [data-bs-theme="dark"] .btn-outline-warning:hover,
        [data-bs-theme="dark"] .btn-outline-warning.text-dark:hover {
            background-color: #FFC107;
            color: #1E1B18 !important;
        }
        [data-bs-theme="dark"] .btn-outline-dark {
            color: #F3ECE5;
            border-color: #6E5A4C;
        }
        [data-bs-theme="dark"] .btn-outline-dark:hover {
            background-color: #4A382D;
            color: #fff;
        }
    </style>
    @yield('styles')
</head>
<body>
    @php
        $currentUser = auth()->user();
        $isAdmin = $currentUser && $currentUser->isAdmin();
        $trashCounts = $isAdmin ? [
            'products' => \App\Models\Product::onlyTrashed()->count(),
            'categories' => \App\Models\Category::onlyTrashed()->count(),
            'vouchers' => \App\Models\Voucher::onlyTrashed()->count(),
            'customers' => \App\Models\Customer::onlyTrashed()->count(),
        ] : [];
        $trashTotal = array_sum($trashCounts);
        try {
            $isDemoAutoApprove = \App\Models\BankSetting::where('auto_approve_demo', true)->exists();
        } catch (\Throwable $e) {
            $isDemoAutoApprove = false;
        }
    @endphp
    <nav class="navbar navbar-expand-xl navbar-dark coffee-navbar sticky-top shadow-sm">
        <div class="container-fluid px-3 px-xxl-4">
            <a class="navbar-brand d-flex align-items-center gap-2" href="{{ $isAdmin ? route('admin.dashboard') : route('admin.barista.index') }}">
                <span class="brand-icon"><i class="bi bi-cup-hot-fill"></i></span>
                <span>COFFEE <span style="color: #E6A15C;">QR POS</span></span>
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#coffeeNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="coffeeNav">
                <ul class="navbar-nav me-auto mb-2 mb-xl-0 gap-1 align-items-xl-center">
                    @if($isAdmin)
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.dashboard*') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
                                <i class="bi bi-speedometer2 me-1"></i>Tổng quan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.reports*') ? 'active' : '' }}" href="{{ route('admin.reports.index') }}">
                                <i class="bi bi-bar-chart-line me-1"></i>Báo cáo
                            </a>
                        </li>
                    @endif

                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.pos*') ? 'active' : '' }}" href="{{ route('admin.pos.index') }}">
                            <i class="bi bi-shop me-1"></i>Bán tại quầy
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link nav-link-barista {{ request()->routeIs('admin.barista*') ? 'active' : '' }}" href="{{ route('admin.barista.index') }}">
                            <i class="bi bi-fire me-1 text-warning"></i>Pha chế & VietQR
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.tables*') ? 'active' : '' }}" href="{{ route('admin.tables.index') }}">
                            <i class="bi bi-qr-code-scan me-1"></i>Bàn & Mã QR
                        </a>
                    </li>

                    @if($isAdmin)
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.products*') ? 'active' : '' }}" href="{{ route('admin.products.index') }}">
                                <i class="bi bi-cup-straw me-1"></i>Thực đơn
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.orders*') ? 'active' : '' }}" href="{{ route('admin.orders.index') }}">
                                <i class="bi bi-receipt me-1"></i>Đơn hàng
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.customers*') ? 'active' : '' }}" href="{{ route('admin.customers.index') }}">
                                <i class="bi bi-person-badge me-1"></i>Khách hàng
                            </a>
                        </li>
                        @php
                            $manageGroupActive = request()->routeIs('admin.categories*')
                                || request()->routeIs('admin.vouchers*')
                                || request()->routeIs('admin.bank-settings*')
                                || request()->routeIs('admin.users*')
                                || request()->routeIs('admin.audit-logs*');
                        @endphp
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle {{ $manageGroupActive ? 'active' : '' }}" href="#" id="manageDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-grid me-1"></i>Quản trị
                            </a>
                            <ul class="dropdown-menu" aria-labelledby="manageDropdown">
                                <li>
                                    <a class="dropdown-item {{ request()->routeIs('admin.categories*') ? 'active' : '' }}" href="{{ route('admin.categories.index') }}">
                                        <i class="bi bi-tags me-2"></i>Danh mục
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item {{ request()->routeIs('admin.vouchers*') ? 'active' : '' }}" href="{{ route('admin.vouchers.index') }}">
                                        <i class="bi bi-ticket-perforated me-2"></i>Voucher & Đổi quà
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item {{ request()->routeIs('admin.bank-settings*') ? 'active' : '' }}" href="{{ route('admin.bank-settings.edit') }}">
                                        <i class="bi bi-bank me-2"></i>VietQR Bank
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item {{ request()->routeIs('admin.users*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">
                                        <i class="bi bi-people me-2"></i>Nhân viên
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item {{ request()->routeIs('admin.audit-logs*') ? 'active' : '' }}" href="{{ route('admin.audit-logs.index') }}">
                                        <i class="bi bi-journal-text me-2"></i>Nhật ký hệ thống
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle {{ request()->routeIs('admin.*.trash') ? 'active' : '' }}" href="#" id="trashDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false" data-testid="nav-trash">
                                <i class="bi bi-trash3 me-1"></i>Thùng rác
                                <span class="badge rounded-pill {{ $trashTotal > 0 ? 'bg-danger' : 'bg-secondary' }} ms-1" data-testid="nav-trash-count">{{ $trashTotal }}</span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="trashDropdown">
                                <li><a class="dropdown-item d-flex justify-content-between" href="{{ route('admin.products.trash') }}">Đồ uống <span class="badge bg-secondary ms-3">{{ $trashCounts['products'] }}</span></a></li>
                                <li><a class="dropdown-item d-flex justify-content-between" href="{{ route('admin.categories.trash') }}">Danh mục <span class="badge bg-secondary ms-3">{{ $trashCounts['categories'] }}</span></a></li>
                                <li><a class="dropdown-item d-flex justify-content-between" href="{{ route('admin.vouchers.trash') }}">Voucher <span class="badge bg-secondary ms-3">{{ $trashCounts['vouchers'] }}</span></a></li>
                                <li><a class="dropdown-item d-flex justify-content-between" href="{{ route('admin.customers.trash') }}">Khách hàng <span class="badge bg-secondary ms-3">{{ $trashCounts['customers'] }}</span></a></li>
                            </ul>
                        </li>
                    @endif
                </ul>
                <div class="d-flex align-items-center gap-2 text-white flex-shrink-0 ms-xl-2">
                    <button type="button" id="themeToggleBtn" class="btn btn-sm btn-outline-light rounded-pill px-2 flex-shrink-0" title="Đổi giao diện Sáng / Tối" aria-label="Đổi giao diện Sáng / Tối">
                        <i class="bi bi-moon-stars" id="themeToggleIcon"></i>
                    </button>
                    <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill flex-shrink-0">
                        {{ $isAdmin ? 'Admin' : 'Pha chế / Thu ngân' }}
                    </span>
                    <span class="small text-white-50 d-none d-xxl-inline text-nowrap">
                        {{ $currentUser?->name }}
                    </span>
                    <form method="POST" action="{{ route('admin.logout') }}" class="m-0 flex-shrink-0">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-danger rounded-pill px-3 text-nowrap flex-shrink-0">
                            <i class="bi bi-box-arrow-right me-1"></i>Đăng xuất
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </nav>

    <main class="container-xxl py-4 flex-grow-1">
        @if($isDemoAutoApprove)
            <div class="alert alert-warning border-warning shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-2" role="alert">
                <div>
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <strong>CẢNH BÁO CHẾ ĐỘ DEMO:</strong> Hệ thống đang bật <em>Tự động duyệt thanh toán VietQR</em>. Khách bấm &ldquo;Tôi đã chuyển khoản&rdquo; sẽ được duyệt đơn &amp; cộng điểm ngay mà không cần thu ngân đối soát.
                </div>
                @if($isAdmin)
                    <a href="{{ route('admin.bank-settings.edit') }}" class="btn btn-sm btn-warning fw-semibold border-dark-subtle">
                        Tắt trong Cấu hình VietQR
                    </a>
                @endif
            </div>
        @endif

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <div class="fw-bold mb-1"><i class="bi bi-x-circle-fill me-1"></i>Vui lòng kiểm tra lại dữ liệu:</div>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="text-center py-3 text-muted border-top coffee-footer mt-auto">
        <small>Hệ thống Đặt món QR, Thanh toán VietQR, Đổi thưởng Loyalty & Màn hình Pha chế gần thời gian thực (polling)</small>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            var btn = document.getElementById('themeToggleBtn');
            var icon = document.getElementById('themeToggleIcon');
            function applyTheme(mode) {
                document.documentElement.setAttribute('data-theme', mode);
                document.documentElement.setAttribute('data-bs-theme', mode);
                if (icon) {
                    icon.className = mode === 'dark' ? 'bi bi-sun-fill text-warning' : 'bi bi-moon-stars';
                }
            }
            var initial = document.documentElement.getAttribute('data-bs-theme') || 'light';
            applyTheme(initial);
            if (btn) {
                btn.addEventListener('click', function () {
                    var next = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
                    try { localStorage.setItem('coffee_admin_theme', next); } catch (e) {}
                    applyTheme(next);
                });
            }
        })();
    </script>
    @yield('scripts')
</body>
</html>

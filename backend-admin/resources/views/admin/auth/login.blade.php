<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập Hệ thống - Coffee Shop QR & Barista</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            background: radial-gradient(circle at top right, rgba(200, 125, 85, 0.25), transparent 50%),
                        linear-gradient(135deg, #1E140F 0%, #2C1E16 100%);
            color: #F8F5F2;
            min-height: 100vh;
            font-family: system-ui, -apple-system, sans-serif;
        }
        .login-card {
            background-color: #2D2018;
            border: 1px solid rgba(230, 161, 92, 0.25);
            border-radius: 20px;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.45);
        }
        .brand-badge {
            width: 50px;
            height: 50px;
            border-radius: 14px;
            background: linear-gradient(135deg, #C87D55 0%, #6F4E37 100%);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 1.5rem;
        }
        .form-control {
            background-color: #1B120C;
            border: 1px solid #4E3829;
            color: #fff;
            padding: 0.68rem 0.95rem;
            border-radius: 12px;
        }
        .form-control:focus {
            background-color: #1B120C;
            color: #fff;
            border-color: #E6A15C;
            box-shadow: 0 0 0 3px rgba(230, 161, 92, 0.25);
        }
        .btn-login {
            background: linear-gradient(135deg, #C87D55 0%, #8D5B4C 100%);
            border: none;
            color: #fff;
            font-weight: 600;
            padding: 0.72rem;
            border-radius: 999px;
        }
        .btn-login:hover {
            opacity: 0.95;
            color: #fff;
        }
    </style>
</head>
<body class="d-flex align-items-center py-4">
<div class="container" style="max-width: 450px;">
    <div class="login-card p-4 p-md-5">
        <div class="d-flex align-items-center gap-3 mb-4">
            <span class="brand-badge"><i class="bi bi-cup-hot-fill"></i></span>
            <div>
                <h1 class="h4 fw-bold mb-0 text-white">COFFEE SHOP <span style="color: #E6A15C;">PORTAL</span></h1>
                <p class="mb-0 small text-white-50">Quản trị viên & Quầy Pha chế / Thu ngân</p>
            </div>
        </div>

        @if($errors->any())
            <div class="alert alert-danger py-2 small">
                <i class="bi bi-exclamation-circle me-1"></i>{{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.submit') }}" novalidate>
            @csrf
            <div class="mb-3">
                <label for="email" class="form-label small fw-semibold">Email Đăng nhập</label>
                <input id="email" type="email" name="email" class="form-control" value="{{ old('email', config('cafe.show_demo_login') ? 'admin@coffee.test' : '') }}" autocomplete="username" required autofocus>
            </div>
            <div class="mb-4">
                <label for="password" class="form-label small fw-semibold">Mật khẩu</label>
                <input id="password" type="password" name="password" class="form-control" placeholder="••••••••" autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn btn-login w-100">
                <i class="bi bi-box-arrow-in-right me-1"></i>Đăng nhập Hệ thống
            </button>
        </form>

        @if(config('cafe.show_demo_login'))
            <div class="mt-4 pt-3 border-top border-secondary-subtle small text-white-50">
                <div><strong>Admin:</strong> <code>admin@coffee.test</code> / <code>Admin@123</code></div>
                <div><strong>Pha chế / Thu ngân:</strong> <code>staff1@coffee.test</code> / <code>Staff@123</code></div>
            </div>
        @endif
    </div>
</div>
</body>
</html>

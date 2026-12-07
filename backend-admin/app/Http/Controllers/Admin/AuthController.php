<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check() && ! Auth::user()->isLocked()) {
            return Auth::user()->isAdmin()
                ? redirect()->route('admin.dashboard')
                : redirect()->route('admin.barista.index');
        }

        return view('admin.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Vui lòng nhập địa chỉ email.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        // Cho phép cả Admin và Staff đang 'active' đăng nhập Web Portal
        $ok = Auth::attempt($credentials + ['status' => 'active']);

        if (! $ok || ! in_array(Auth::user()?->role, ['admin', 'staff'], true)) {
            Auth::guard('web')->logout();

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Sai thông tin đăng nhập hoặc tài khoản đã bị khóa.']);
        }

        $request->session()->regenerate();

        if (Auth::user()->isStaff()) {
            return redirect()->route('admin.barista.index');
        }

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}

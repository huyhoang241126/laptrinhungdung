<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * POST /api/auth/login
     * Nhân viên không tự đăng ký tài khoản; tài khoản do Admin tạo trên Web Admin.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Vui lòng nhập địa chỉ email.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Email hoặc mật khẩu không đúng.',
            ], 422);
        }

        if ($user->isLocked()) {
            return response()->json([
                'message' => 'Tài khoản của bạn đã bị khóa bởi quản trị viên.',
            ], 403);
        }

        $token = $user->createToken('coffee-pos-token')->plainTextToken;
        $userPayload = (new UserResource($user))->resolve();

        return response()->json([
            'message' => 'Đăng nhập thành công.',
            'token' => $token,
            'user' => $userPayload,
            'data' => [
                'token' => $token,
                'user' => $userPayload,
            ],
        ]);
    }

    /**
     * POST /api/auth/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Đã đăng xuất thành công.',
            'data' => null,
        ]);
    }
}

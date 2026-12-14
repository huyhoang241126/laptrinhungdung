<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLogService,
    ) {}

    public function index(Request $request): View
    {
        $query = User::query()->orderBy('role')->orderBy('id');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($role = $request->input('role')) {
            if (in_array($role, ['admin', 'staff'], true)) {
                $query->where('role', $role);
            }
        }

        if ($status = $request->input('status')) {
            if (in_array($status, ['active', 'locked'], true)) {
                $query->where('status', $status);
            }
        }

        $users = $query->paginate(15)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'max:255'],
            'role' => ['required', 'in:admin,staff'],
            'status' => ['required', 'in:active,locked'],
        ], [
            'name.required' => 'Vui lòng nhập họ tên nhân viên.',
            'email.required' => 'Vui lòng nhập địa chỉ email.',
            'email.unique' => 'Email này đã được sử dụng.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min' => 'Mật khẩu phải có ít nhất 6 ký tự.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'status' => $validated['status'],
        ]);

        return redirect()->route('admin.users.index')
            ->with('success', "Đã tạo tài khoản nhân sự \"{$user->name}\" thành công.");
    }

    public function edit(int $id): View
    {
        $user = User::findOrFail($id);

        return view('admin.users.form', compact('user'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6', 'max:255'],
            'role' => ['required', 'in:admin,staff'],
            'status' => ['required', 'in:active,locked'],
        ], [
            'name.required' => 'Vui lòng nhập họ tên nhân viên.',
            'email.required' => 'Vui lòng nhập địa chỉ email.',
            'email.unique' => 'Email này đã thuộc về tài khoản khác.',
            'password.min' => 'Mật khẩu phải có ít nhất 6 ký tự.',
        ]);

        if ($user->id === auth()->id() && $validated['status'] === 'locked') {
            return back()->withInput()->with('error', 'Bạn không thể tự khóa tài khoản của chính mình.');
        }

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'status' => $validated['status'],
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $oldStatus = (string) $user->status;

        DB::transaction(function () use ($request, $user, $data, $oldStatus) {
            $user->update($data);

            $revokedCount = 0;
            // Nếu chuyển sang trạng thái khóa, thu hồi toàn bộ Sanctum tokens hiện có của nhân viên đó
            if ($user->status === 'locked') {
                $revokedCount = (int) $user->tokens()->delete();
            }

            if ($oldStatus !== $user->status) {
                $this->auditLogService->record(
                    actor: $request->user(),
                    action: 'user.lock_toggled',
                    targetType: 'user',
                    targetId: (int) $user->id,
                    oldValues: ['name' => $user->name, 'email' => $user->email, 'status' => $oldStatus],
                    newValues: ['name' => $user->name, 'email' => $user->email, 'status' => $user->status, 'tokens_revoked' => $revokedCount],
                    note: ($user->status === 'locked' ? 'Khóa' : 'Mở khóa')." tài khoản nhân viên {$user->name}",
                    ipAddress: $request->ip(),
                );
            }
        });

        return redirect()->route('admin.users.index')
            ->with('success', "Đã cập nhật tài khoản \"{$user->name}\".");
    }

    /**
     * Khóa/Mở khóa tài khoản nhân viên.
     * Khi khóa, tự động thu hồi toàn bộ token Sanctum hiện có của nhân viên đó.
     */
    public function toggleLock(Request $request, int $id): RedirectResponse
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'Bạn không thể khóa tài khoản đang đăng nhập của chính mình.');
        }

        $oldStatus = (string) $user->status;

        $message = DB::transaction(function () use ($request, $user, $oldStatus) {
            if ($oldStatus === 'locked') {
                $user->update(['status' => 'active']);
                $revokedCount = 0;
                $message = "Đã mở khóa tài khoản \"{$user->name}\".";
                $note = "Mở khóa tài khoản nhân viên {$user->name}";
            } else {
                $user->update(['status' => 'locked']);
                $revokedCount = (int) $user->tokens()->delete();
                $message = "Đã khóa tài khoản \"{$user->name}\" và thu hồi toàn bộ phiên đăng nhập Mobile.";
                $note = "Khóa tài khoản nhân viên {$user->name}";
            }

            $this->auditLogService->record(
                actor: $request->user(),
                action: 'user.lock_toggled',
                targetType: 'user',
                targetId: (int) $user->id,
                oldValues: ['name' => $user->name, 'email' => $user->email, 'status' => $oldStatus],
                newValues: ['name' => $user->name, 'email' => $user->email, 'status' => $user->status, 'tokens_revoked' => $revokedCount],
                note: $note,
                ipAddress: $request->ip(),
            );

            return $message;
        });

        return back()->with('success', $message);
    }

    public function destroy(int $id): RedirectResponse
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'Bạn không thể xóa tài khoản đang đăng nhập của chính mình.');
        }

        if ($user->orders()->exists() || $user->payments()->exists()) {
            return back()->with('error', 'Không thể xóa nhân viên đã phát sinh đơn hàng/thanh toán. Hãy sử dụng tính năng Khóa tài khoản.');
        }

        $user->tokens()->delete();
        $name = $user->name;
        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', "Đã xóa tài khoản \"{$name}\".");
    }
}

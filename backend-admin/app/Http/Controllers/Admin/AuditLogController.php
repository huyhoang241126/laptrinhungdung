<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    /**
     * GET /project/audit-logs — Nhật ký thao tác quản trị (chỉ đọc, chỉ Admin).
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'action' => ['nullable', 'string', 'max:80'],
            'actor_user_id' => ['nullable', 'integer', 'min:1'],
        ], [
            'from.date_format' => 'Ngày bắt đầu phải đúng định dạng YYYY-MM-DD.',
            'to.date_format' => 'Ngày kết thúc phải đúng định dạng YYYY-MM-DD.',
            'to.after_or_equal' => 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.',
        ]);

        $filters = [
            'from' => (string) ($validated['from'] ?? ''),
            'to' => (string) ($validated['to'] ?? ''),
            'action' => (string) ($validated['action'] ?? ''),
            'actor_user_id' => isset($validated['actor_user_id']) ? (int) $validated['actor_user_id'] : null,
        ];

        $appTz = (string) config('app.timezone', ReportService::REPORT_TIMEZONE);
        $query = AuditLog::with(['actor:id,name,email,role'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($filters['from'] !== '') {
            $startAt = CarbonImmutable::createFromFormat('Y-m-d', $filters['from'], ReportService::REPORT_TIMEZONE)
                ->startOfDay()
                ->timezone($appTz)
                ->format('Y-m-d H:i:s');
            $query->where('created_at', '>=', $startAt);
        }

        if ($filters['to'] !== '') {
            $endAt = CarbonImmutable::createFromFormat('Y-m-d', $filters['to'], ReportService::REPORT_TIMEZONE)
                ->endOfDay()
                ->timezone($appTz)
                ->format('Y-m-d H:i:s');
            $query->where('created_at', '<=', $endAt);
        }

        if ($filters['action'] !== '') {
            $query->where('action', $filters['action']);
        }

        if ($filters['actor_user_id'] !== null) {
            $query->where('actor_user_id', $filters['actor_user_id']);
        }

        $logs = $query->paginate(20)->withQueryString();
        $actors = User::orderBy('name')->get(['id', 'name', 'email', 'role']);
        $actionLabels = AuditLog::ACTION_LABELS;

        return view('admin.audit_logs.index', compact(
            'logs',
            'actors',
            'actionLabels',
            'filters',
        ));
    }
}

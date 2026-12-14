<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportFilterRequest;
use App\Services\AuditLogService;
use App\Services\ReportService;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        protected ReportService $reportService,
        protected AuditLogService $auditLogService,
    ) {}

    /**
     * GET /project/reports — Trang báo cáo quản trị (chỉ Admin).
     */
    public function index(ReportFilterRequest $request): View
    {
        $filters = $request->resolvedFilters();
        $report = $this->reportService->buildReport($filters);

        return view('admin.reports.index', [
            'report' => $report,
            'filters' => $filters,
        ]);
    }

    /**
     * GET /project/reports/export — Xuất CSV UTF-8 có BOM, chống CSV injection và ghi audit_logs.
     */
    public function export(ReportFilterRequest $request): Response
    {
        $filters = $request->resolvedFilters();
        $report = $this->reportService->buildReport($filters);

        $this->auditLogService->record(
            actor: $request->user(),
            action: 'report.exported',
            targetType: 'report',
            targetId: null,
            oldValues: null,
            newValues: [
                'format' => 'csv',
                'from' => $filters['from'],
                'to' => $filters['to'],
                'payment_method' => $filters['payment_method'],
                'order_type' => $filters['order_type'],
                'orders_count' => $report['summary']['orders_count'],
                'total_revenue' => $report['summary']['total_revenue'],
            ],
            note: "Xuất báo cáo doanh thu CSV ({$filters['from']} đến {$filters['to']})",
            ipAddress: $request->ip(),
        );

        $filename = "bao-cao-doanh-thu-{$filters['from']}-den-{$filters['to']}.csv";

        $handle = fopen('php://temp', 'w+');
        $csvContent = '';
        if ($handle !== false) {
            $this->reportService->writeCsvReport($handle, $report);
            rewind($handle);
            $csvContent = (string) stream_get_contents($handle);
            fclose($handle);
        }

        return response($csvContent, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }
}


<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\Customer\CustomerVoucherResource;
use App\Http\Resources\Customer\PointTransactionResource;
use App\Http\Resources\Customer\VoucherResource;
use App\Models\Customer;
use App\Models\CustomerVoucher;
use App\Models\PointTransaction;
use App\Models\Voucher;
use App\Services\IdempotencyService;
use App\Services\LoyaltyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CustomerLoyaltyController extends Controller
{
    public function __construct(
        protected LoyaltyService $loyaltyService,
        protected IdempotencyService $idempotencyService
    ) {}

    /**
     * GET /api/customer/vouchers
     */
    public function vouchers(Request $request): AnonymousResourceCollection
    {
        $now = now();

        $vouchers = Voucher::with('freeProduct')
            ->withCount('customerVouchers')
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', $now))
            ->orderBy('points_required')
            ->orderBy('id')
            ->get();

        return VoucherResource::collection($vouchers);
    }

    /**
     * POST /api/customer/vouchers/{id}/redeem
     */
    public function redeem(Request $request, int $id): JsonResponse
    {
        /** @var Customer $customer */
        $customer = $request->user();
        $idempotencyKey = $request->header('Idempotency-Key') ?? $request->header('X-Idempotency-Key');

        return $this->idempotencyService->execute(
            $customer,
            $idempotencyKey,
            "POST /api/customer/vouchers/{$id}/redeem",
            ['voucher_id' => $id],
            function () use ($request, $customer, $id): array {
                $customerVoucher = $this->loyaltyService->redeemVoucher($customer, $id);
                $freshCustomer = $customer->fresh();
                $remainingPoints = (int) $freshCustomer->points;
                $cvPayload = (new CustomerVoucherResource($customerVoucher))->resolve($request);

                return [
                    'message' => 'Đổi điểm nhận voucher thành công!',
                    'customer_voucher' => $cvPayload,
                    'remaining_points' => $remainingPoints,
                    'data' => [
                        'customer_voucher' => $cvPayload,
                        'remaining_points' => $remainingPoints,
                    ],
                ];
            },
            201
        );
    }

    /**
     * GET /api/customer/my-vouchers?status=unused|used|expired
     */
    public function myVouchers(Request $request): AnonymousResourceCollection
    {
        /** @var Customer $customer */
        $customer = $request->user();
        $now = now();

        $query = CustomerVoucher::with('voucher.freeProduct')
            ->where('customer_id', $customer->id)
            ->orderByDesc('redeemed_at')
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $status = (string) $request->query('status');
            if ($status === 'unused') {
                $query->where('status', 'unused')
                    ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', $now));
            } elseif ($status === 'used') {
                $query->where('status', 'used');
            } elseif ($status === 'expired') {
                $query->where(function ($q) use ($now) {
                    $q->where('status', 'expired')
                        ->orWhere(function ($q2) use ($now) {
                            $q2->where('status', 'unused')
                                ->whereNotNull('expires_at')
                                ->where('expires_at', '<=', $now);
                        });
                });
            }
        }

        return CustomerVoucherResource::collection($query->get());
    }

    /**
     * GET /api/customer/point-transactions?type=earn|redeem|refund|admin_adjust|expire
     */
    public function pointTransactions(Request $request): JsonResponse
    {
        /** @var Customer $customer */
        $customer = $request->user();

        $query = PointTransaction::with(['order:id,order_code', 'voucher:id,code'])
            ->where('customer_id', $customer->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($request->filled('type')) {
            $type = (string) $request->query('type');
            if (in_array($type, LoyaltyService::ALLOWED_TYPES, true)) {
                $query->where('type', $type);
            }
        }

        $items = PointTransactionResource::collection($query->limit(100)->get())->resolve($request);
        $tierInfo = $this->loyaltyService->resolveTierInfo((int) $customer->lifetime_points);

        return response()->json([
            'data' => $items,
            'summary' => [
                'points' => (int) $customer->points,
                'lifetime_points' => (int) $customer->lifetime_points,
                'tier' => $tierInfo,
            ],
        ]);
    }
}

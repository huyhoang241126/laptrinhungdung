<?php

namespace App\Services;

use App\Models\BankSetting;
use App\Models\Customer;
use App\Models\CustomerVoucher;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemOption;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Refund;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PrepaidOrderService
{
    private const ORDER_RELATIONS = [
        'table',
        'user',
        'barista',
        'customer',
        'customerVoucher.voucher.freeProduct',
        'items.product',
        'items.options',
        'payment',
        'refund.staff',
    ];

    public function __construct(
        protected VietQrService $vietQrService,
        protected LoyaltyService $loyaltyService,
        protected ProductOptionService $productOptionService
    ) {}

    /**
     * Sinh mã đơn hàng tuần tự HDYYYYMMDD-XXXX an toàn với lockForUpdate().
     */
    public function generateOrderCode(?CarbonInterface $at = null): string
    {
        $now = $at ? Carbon::instance($at) : now();
        $datePrefix = $now->format('Ymd');
        $prefix = "HD{$datePrefix}-";

        $latestOrder = Order::where('order_code', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->orderByDesc('order_code')
            ->first();

        $nextNumber = 1;
        if ($latestOrder) {
            $parts = explode('-', $latestOrder->order_code);
            $lastSeq = (int) end($parts);
            $nextNumber = $lastSeq + 1;
        }

        return $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Sinh số thứ tự phục vụ trong ngày (queue_number), tự động reset về 1 mỗi ngày mới.
     */
    public function generateQueueNumber(?CarbonInterface $at = null): int
    {
        $targetDate = ($at ? Carbon::instance($at) : now())->toDateString();

        $maxQueue = Order::whereDate('order_date', $targetDate)
            ->lockForUpdate()
            ->max('queue_number');

        return ((int) $maxQueue) + 1;
    }

    /**
     * Tính thời điểm dự kiến hoàn tất pha chế dựa trên số đơn waiting/preparing phía trước x thời gian trung bình (settings).
     */
    public function calculateEstimatedReadyAt(
        ?CarbonInterface $from = null,
        ?int $excludeOrderId = null
    ): Carbon {
        $base = ($from ? Carbon::instance($from) : now())->copy();
        $avgMinutes = max(1, Setting::getInt('avg_prep_minutes_per_order', 4));

        $aheadQuery = Order::where('status', '!=', 'cancelled')
            ->where('payment_status', 'paid')
            ->whereIn('preparation_status', ['waiting', 'preparing']);

        if ($excludeOrderId !== null) {
            $aheadQuery->where('id', '!=', $excludeOrderId);
        }

        $aheadCount = (int) $aheadQuery->count();
        $effectiveSlots = max(1, $aheadCount);

        return $base->addMinutes($effectiveSlots * $avgMinutes);
    }

    /**
     * Tạo đơn đặt món cho khách hàng trên Mobile:
     * - Hỗ trợ dine_in (bắt buộc qr_token) và takeaway (table_id = null, không cần quét QR).
     * - Hỗ trợ thanh toán VietQR, tiền mặt tại quầy (pending_cash) hoặc đổi món Free 0đ (voucher).
     */
    public function createCustomerOrder(
        Customer $customer,
        ?string $qrToken,
        array $items,
        ?int $customerVoucherId = null,
        string $orderType = 'dine_in',
        string $paymentMethod = 'vietqr'
    ): array {
        return DB::transaction(function () use (
            $customer,
            $qrToken,
            $items,
            $customerVoucherId,
            $orderType,
            $paymentMethod
        ) {
            $normalizedOrderType = in_array($orderType, ['dine_in', 'takeaway'], true)
                ? $orderType
                : 'dine_in';

            $requestedPaymentMethod = in_array($paymentMethod, ['cash', 'pending_cash'], true)
                ? 'pending_cash'
                : 'vietqr';

            $table = null;
            if ($normalizedOrderType === 'dine_in') {
                $normalizedToken = trim((string) $qrToken);
                if (str_starts_with($normalizedToken, 'COFFEE_QR|')) {
                    $normalizedToken = trim(substr($normalizedToken, strlen('COFFEE_QR|')));
                }

                if ($normalizedToken === '') {
                    throw ValidationException::withMessages([
                        'qr_token' => ['Vui lòng quét mã QR tại bàn trước khi đặt món dùng tại quán.'],
                    ]);
                }

                $table = DiningTable::where('qr_token', $normalizedToken)
                    ->lockForUpdate()
                    ->first();

                if (! $table) {
                    throw ValidationException::withMessages([
                        'qr_token' => ['Mã QR bàn không hợp lệ hoặc đã hết hạn. Vui lòng quét lại mã QR tại bàn.'],
                    ]);
                }
            }

            $lockedVoucher = null;
            if ($customerVoucherId !== null) {
                $lockedVoucher = CustomerVoucher::with('voucher.freeProduct')
                    ->whereKey($customerVoucherId)
                    ->lockForUpdate()
                    ->first();

                if (! $lockedVoucher) {
                    throw ValidationException::withMessages([
                        'customer_voucher_id' => ['Không tìm thấy voucher đã chọn trong ví của bạn.'],
                    ]);
                }
            }

            $isFreeItemVoucherOnly = empty($items)
                && $lockedVoucher !== null
                && $lockedVoucher->voucher?->type === 'free_item';

            if (empty($items) && ! $isFreeItemVoucherOnly) {
                throw ValidationException::withMessages([
                    'items' => ['Giỏ hàng đang trống. Vui lòng chọn ít nhất một món đồ uống.'],
                ]);
            }

            $resolved = $this->resolveAndMergeOrderItems($items);
            $resolvedItems = $resolved['items'];
            $rawSubtotal = $resolved['subtotal'];

            $discountCalculation = $this->loyaltyService->calculateVoucherDiscount(
                $resolvedItems,
                $rawSubtotal,
                $customer,
                $lockedVoucher
            );

            if ($discountCalculation['extra_free_item'] !== null) {
                $resolvedItems[] = $discountCalculation['extra_free_item'];
            }

            $totalAmount = (int) $discountCalculation['subtotal'];
            $discountAmount = (int) $discountCalculation['discount_amount'];
            $finalAmount = (int) $discountCalculation['final_amount'];

            $now = now();
            $orderCode = $this->generateOrderCode($now);
            $queueNumber = $this->generateQueueNumber($now);
            $isZeroAmountOrder = ($finalAmount === 0);

            $storedPaymentMethod = $isZeroAmountOrder ? 'voucher' : $requestedPaymentMethod;
            $expireMinutes = $storedPaymentMethod === 'pending_cash'
                ? max(1, Setting::getInt('cash_order_expire_minutes', 60))
                : max(1, Setting::getInt('unpaid_order_expire_minutes', 10));
            $expiresAt = $isZeroAmountOrder ? null : $now->copy()->addMinutes($expireMinutes);
            $estimatedReadyAt = $this->calculateEstimatedReadyAt($now);
            $transferContent = (! $isZeroAmountOrder && $storedPaymentMethod === 'vietqr')
                ? $this->vietQrService->buildTransferContent($orderCode)
                : null;

            $order = Order::create([
                'order_code' => $orderCode,
                'order_type' => $normalizedOrderType,
                'queue_number' => $queueNumber,
                'user_id' => null,
                'barista_id' => null,
                'table_id' => $table?->id,
                'customer_id' => $customer->id,
                'customer_voucher_id' => $lockedVoucher?->id,
                'order_date' => $now,
                'expires_at' => $expiresAt,
                'estimated_ready_at' => $estimatedReadyAt,
                'status' => 'pending',
                'payment_status' => $isZeroAmountOrder ? 'paid' : 'unpaid',
                'payment_method' => $storedPaymentMethod,
                'preparation_status' => 'waiting',
                'total_amount' => $totalAmount,
                'discount_amount' => $discountAmount,
                'final_amount' => $finalAmount,
                'points_redeemed' => 0,
                'points_earned' => 0,
                'cancel_reason' => null,
                'transfer_content' => $transferContent,
            ]);

            $this->persistOrderItems($order, $resolvedItems);

            if ($lockedVoucher !== null) {
                $lockedVoucher->update([
                    'status' => 'used',
                    'used_at' => $now,
                    'order_id' => $order->id,
                ]);
            }

            if ($isZeroAmountOrder) {
                Payment::create([
                    'order_id' => $order->id,
                    'user_id' => null,
                    'payment_method' => 'voucher',
                    'amount' => 0,
                    'amount_received' => 0,
                    'change_amount' => 0,
                    'payment_time' => $now,
                ]);

                if ($table !== null) {
                    $table->markOccupied($now);
                }
                $vietQrData = null;
            } elseif ($storedPaymentMethod === 'vietqr') {
                $vietQrData = $this->vietQrService->generateQrData($order);
            } else {
                $vietQrData = null;
            }

            return [
                'order' => $order->fresh(self::ORDER_RELATIONS),
                'vietqr' => $vietQrData,
            ];
        });
    }

    /**
     * Tạo đơn bán trực tiếp tại quầy POS (/project/pos) bởi nhân viên hoặc quản trị viên:
     * - Dùng lại toàn bộ logic tính giá, chốt snapshot tùy chọn, số thứ tự và xác nhận thanh toán.
     * - Hỗ trợ chống bấm đúp theo client_request_id.
     */
    public function createCounterPosOrder(
        User $staff,
        array $items,
        string $orderType = 'dine_in',
        ?int $tableId = null,
        ?int $customerId = null,
        string $paymentMethod = 'cash',
        ?int $amountReceived = null,
        ?string $clientRequestId = null
    ): array {
        $normalizedClientRequestId = trim((string) ($clientRequestId ?? ''));

        $executeCreation = function () use (
            $staff,
            $items,
            $orderType,
            $tableId,
            $customerId,
            $paymentMethod,
            $amountReceived,
            $normalizedClientRequestId
        ) {
            if ($normalizedClientRequestId !== '') {
                $cachedOrderId = Cache::get("pos_order_done:{$staff->id}:{$normalizedClientRequestId}");
                if ($cachedOrderId) {
                    $existingOrder = Order::with(self::ORDER_RELATIONS)->find($cachedOrderId);
                    if ($existingOrder) {
                        $existingQr = ($existingOrder->payment_method === 'vietqr' && $existingOrder->payment_status === 'unpaid')
                            ? $this->vietQrService->generateQrData($existingOrder)
                            : null;

                        return [
                            'order' => $existingOrder,
                            'vietqr' => $existingQr,
                            'deduplicated' => true,
                        ];
                    }
                }
            }

            $result = DB::transaction(function () use (
                $staff,
                $items,
                $orderType,
                $tableId,
                $customerId,
                $paymentMethod,
                $amountReceived
            ) {
                if (empty($items)) {
                    throw ValidationException::withMessages([
                        'items' => ['Giỏ hàng tại quầy đang trống. Vui lòng chọn ít nhất một món.'],
                    ]);
                }

                $normalizedOrderType = in_array($orderType, ['dine_in', 'takeaway'], true)
                    ? $orderType
                    : 'dine_in';

                $normalizedPaymentMethod = $paymentMethod === 'vietqr' ? 'vietqr' : 'cash';

                $table = null;
                if ($normalizedOrderType === 'dine_in') {
                    if ($tableId === null || $tableId <= 0) {
                        throw ValidationException::withMessages([
                            'table_id' => ['Vui lòng chọn bàn phục vụ cho đơn dùng tại quán.'],
                        ]);
                    }

                    $table = DiningTable::whereKey($tableId)
                        ->lockForUpdate()
                        ->first();

                    if (! $table) {
                        throw ValidationException::withMessages([
                            'table_id' => ['Bàn được chọn không tồn tại trong hệ thống.'],
                        ]);
                    }
                }

                $customer = null;
                if ($customerId !== null) {
                    $customer = Customer::whereKey($customerId)->first();
                    if (! $customer) {
                        throw ValidationException::withMessages([
                            'customer_id' => ['Không tìm thấy thông tin khách hàng thành viên.'],
                        ]);
                    }
                    if ($customer->isLocked()) {
                        throw ValidationException::withMessages([
                            'customer_id' => ['Tài khoản khách hàng này đang bị khóa, không thể tích điểm.'],
                        ]);
                    }
                }

                $resolved = $this->resolveAndMergeOrderItems($items);
                $totalAmount = (int) $resolved['subtotal'];
                $discountAmount = 0;
                $finalAmount = $totalAmount;

                if ($normalizedPaymentMethod === 'cash') {
                    $received = $amountReceived !== null ? (int) $amountReceived : $finalAmount;
                    if ($received < $finalAmount) {
                        throw ValidationException::withMessages([
                            'amount_received' => ['Số tiền khách đưa không đủ để thanh toán hóa đơn.'],
                        ]);
                    }
                } else {
                    $received = null;
                }

                $now = now();
                $orderCode = $this->generateOrderCode($now);
                $queueNumber = $this->generateQueueNumber($now);
                $expireMinutes = max(1, Setting::getInt('unpaid_order_expire_minutes', 10));

                $order = Order::create([
                    'order_code' => $orderCode,
                    'order_type' => $normalizedOrderType,
                    'queue_number' => $queueNumber,
                    'user_id' => $staff->id,
                    'barista_id' => null,
                    'table_id' => $table?->id,
                    'customer_id' => $customer?->id,
                    'customer_voucher_id' => null,
                    'order_date' => $now,
                    'expires_at' => $normalizedPaymentMethod === 'vietqr' ? $now->copy()->addMinutes($expireMinutes) : null,
                    'estimated_ready_at' => $this->calculateEstimatedReadyAt($now),
                    'status' => 'pending',
                    'payment_status' => 'unpaid',
                    'payment_method' => $normalizedPaymentMethod === 'cash' ? 'pending_cash' : 'vietqr',
                    'preparation_status' => 'waiting',
                    'total_amount' => $totalAmount,
                    'discount_amount' => $discountAmount,
                    'final_amount' => $finalAmount,
                    'points_redeemed' => 0,
                    'points_earned' => 0,
                    'cancel_reason' => null,
                    'transfer_content' => $normalizedPaymentMethod === 'vietqr'
                        ? $this->vietQrService->buildTransferContent($orderCode)
                        : null,
                ]);

                $this->persistOrderItems($order, $resolved['items']);

                if ($normalizedPaymentMethod === 'cash') {
                    $paidOrder = $this->confirmPayment($order, $staff, $received);

                    return [
                        'order' => $paidOrder,
                        'vietqr' => null,
                        'deduplicated' => false,
                    ];
                }

                $freshOrder = $order->fresh(self::ORDER_RELATIONS);

                return [
                    'order' => $freshOrder,
                    'vietqr' => $this->vietQrService->generateQrData($freshOrder),
                    'deduplicated' => false,
                ];
            });

            if ($normalizedClientRequestId !== '' && isset($result['order'])) {
                Cache::put(
                    "pos_order_done:{$staff->id}:{$normalizedClientRequestId}",
                    $result['order']->id,
                    now()->addMinutes(5)
                );
            }

            return $result;
        };

        if ($normalizedClientRequestId !== '') {
            return Cache::lock("pos_order_lock:{$staff->id}:{$normalizedClientRequestId}", 15)
                ->block(5, $executeCreation);
        }

        return $executeCreation();
    }

    /**
     * Tra giá món từ DB, validate & chốt snapshot tùy chọn và gộp dòng trùng nhau.
     *
     * @return array{items: array<int, array<string, mixed>>, subtotal: int}
     */
    protected function resolveAndMergeOrderItems(array $items): array
    {
        $mergedItems = [];

        foreach ($items as $itemData) {
            $productId = (int) ($itemData['product_id'] ?? 0);
            $quantity = (int) ($itemData['quantity'] ?? 1);
            $rawNote = isset($itemData['note']) ? trim((string) $itemData['note']) : '';
            $note = $rawNote !== '' ? $rawNote : null;

            if ($quantity < 1) {
                throw ValidationException::withMessages([
                    'quantity' => ['Số lượng món đặt phải lớn hơn hoặc bằng 1.'],
                ]);
            }

            $product = Product::find($productId);
            if (! $product) {
                throw ValidationException::withMessages([
                    'product_id' => ['Món đồ uống được chọn không tồn tại trong thực đơn.'],
                ]);
            }

            if ($product->status === 'out_of_stock') {
                throw ValidationException::withMessages([
                    'product_id' => ["Món \"{$product->name}\" hiện đã hết hàng."],
                ]);
            }

            $optionKeyProvided = array_key_exists('option_ids', $itemData);
            $rawOptionIds = $optionKeyProvided ? (array) ($itemData['option_ids'] ?? []) : null;
            $resolvedOptions = $this->productOptionService->resolveOptionsForItem(
                $product,
                $rawOptionIds,
                $optionKeyProvided
            );

            $unitPrice = (int) $product->price + (int) $resolvedOptions['extra_price_total'];
            $mergeKey = $product->id.'|'.$resolvedOptions['signature'].'|'.($note ?? '');

            if (isset($mergedItems[$mergeKey])) {
                $mergedItems[$mergeKey]['quantity'] += $quantity;
                $mergedItems[$mergeKey]['amount'] = $mergedItems[$mergeKey]['quantity'] * $unitPrice;
            } else {
                $mergedItems[$mergeKey] = [
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'price' => $unitPrice,
                    'amount' => $quantity * $unitPrice,
                    'note' => $note,
                    'options' => $resolvedOptions['snapshots'],
                ];
            }
        }

        $resolvedItems = array_values($mergedItems);
        $subtotal = (int) array_sum(array_column($resolvedItems, 'amount'));

        return [
            'items' => $resolvedItems,
            'subtotal' => $subtotal,
        ];
    }

    /**
     * Lưu các dòng món và snapshot tùy chọn của đơn hàng vào DB.
     */
    protected function persistOrderItems(Order $order, array $resolvedItems): void
    {
        foreach ($resolvedItems as $line) {
            $createdItem = OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $line['product_id'],
                'quantity' => $line['quantity'],
                'price' => $line['price'],
                'amount' => $line['amount'],
                'note' => $line['note'],
            ]);

            foreach ($line['options'] ?? [] as $optSnapshot) {
                OrderItemOption::create([
                    'order_item_id' => $createdItem->id,
                    'option_id' => $optSnapshot['option_id'],
                    'group_name' => $optSnapshot['group_name'] ?? null,
                    'option_name' => $optSnapshot['option_name'],
                    'extra_price' => (int) $optSnapshot['extra_price'],
                ]);
            }
        }
    }

    /**
     * Khách hàng bấm "Tôi đã chuyển khoản" trên Mobile App.
     */
    public function markCustomerTransferred(Order $order, Customer $customer): Order
    {
        return DB::transaction(function () use ($order, $customer) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ((int) $lockedOrder->customer_id !== (int) $customer->id) {
                throw new HttpException(403, 'Bạn không có quyền thao tác trên đơn hàng của người khác.');
            }

            if ($lockedOrder->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'order' => ['Đơn hàng này đã bị hủy trước đó.'],
                ]);
            }

            if ($lockedOrder->payment_status === 'paid') {
                throw ValidationException::withMessages([
                    'order' => ['Đơn hàng này đã được xác nhận thanh toán.'],
                ]);
            }

            if ($lockedOrder->payment_method === 'pending_cash') {
                throw ValidationException::withMessages([
                    'order' => ['Đơn hàng này chọn trả tiền mặt tại quầy, vui lòng thanh toán trực tiếp với thu ngân.'],
                ]);
            }

            if (BankSetting::current()->auto_approve_demo) {
                return $this->confirmPayment($lockedOrder, null);
            }

            // Chuyển sang pending_verification và gỡ expires_at để scheduler không bao giờ hủy nhầm đơn đang đối soát CK
            $lockedOrder->update([
                'payment_status' => 'pending_verification',
                'expires_at' => null,
            ]);

            return $lockedOrder->fresh(self::ORDER_RELATIONS);
        });
    }

    /**
     * Thu ngân / Pha chế xác nhận đã nhận tiền (hỗ trợ cả VietQR và Tiền mặt tại quầy có tính tiền thừa).
     */
    public function confirmPayment(
        Order $order,
        ?User $staff = null,
        ?int $amountReceived = null
    ): Order {
        return DB::transaction(function () use ($order, $staff, $amountReceived) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'order' => ['Không thể xác nhận thanh toán cho đơn hàng đã hủy.'],
                ]);
            }

            if ($lockedOrder->payment_status === 'paid') {
                throw ValidationException::withMessages([
                    'order' => ['Đơn hàng này đã được xác nhận thanh toán trước đó.'],
                ]);
            }

            if ($lockedOrder->payment_status === 'refunded') {
                throw ValidationException::withMessages([
                    'order' => ['Đơn hàng này đã được hoàn tiền, không thể xác nhận lại.'],
                ]);
            }

            $finalAmount = (int) $lockedOrder->final_amount;
            $isCashOrder = in_array($lockedOrder->payment_method, ['pending_cash', 'cash'], true);
            $resolvedMethod = $isCashOrder ? 'cash' : 'vietqr';

            if ($isCashOrder) {
                $received = $amountReceived !== null ? (int) $amountReceived : $finalAmount;
                if ($received < $finalAmount) {
                    throw ValidationException::withMessages([
                        'amount_received' => ['Số tiền khách đưa không đủ để thanh toán hóa đơn.'],
                    ]);
                }
                $changeAmount = $received - $finalAmount;
            } else {
                $received = $finalAmount;
                $changeAmount = 0;
            }

            $now = now();
            $updatePayload = [
                'payment_status' => 'paid',
                'payment_method' => $resolvedMethod,
                'expires_at' => null,
                'estimated_ready_at' => $this->calculateEstimatedReadyAt($now, $lockedOrder->id),
            ];

            if ($staff !== null) {
                if ($lockedOrder->user_id === null) {
                    $updatePayload['user_id'] = $staff->id;
                }
                if ($lockedOrder->barista_id === null) {
                    $updatePayload['barista_id'] = $staff->id;
                }
            }

            $lockedOrder->update($updatePayload);

            Payment::create([
                'order_id' => $lockedOrder->id,
                'user_id' => $staff?->id,
                'payment_method' => $resolvedMethod,
                'amount' => $finalAmount,
                'amount_received' => $received,
                'change_amount' => $changeAmount,
                'payment_time' => $now,
            ]);

            if ($lockedOrder->table_id !== null) {
                $lockedTable = DiningTable::whereKey($lockedOrder->table_id)->lockForUpdate()->first();
                if ($lockedTable) {
                    $lockedTable->markOccupied($now);
                }
            }

            $this->loyaltyService->awardPoints($lockedOrder, $staff?->id);

            return $lockedOrder->fresh(self::ORDER_RELATIONS);
        });
    }

    /**
     * Chuyển trạng thái pha chế của đơn đã thanh toán: waiting -> preparing -> served.
     */
    public function updatePreparationStatus(Order $order, string $newStatus, User $staff): Order
    {
        return DB::transaction(function () use ($order, $newStatus, $staff) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status === 'cancelled' || $lockedOrder->preparation_status === 'cancelled') {
                throw ValidationException::withMessages([
                    'preparation_status' => ['Không thể pha chế đơn hàng đã bị hủy.'],
                ]);
            }

            if ($lockedOrder->payment_status !== 'paid') {
                throw ValidationException::withMessages([
                    'payment_status' => ['Chỉ được phép pha chế các đơn hàng đã xác nhận thanh toán.'],
                ]);
            }

            $allowedTransitions = [
                'waiting' => ['preparing', 'served'],
                'preparing' => ['served'],
                'served' => [],
            ];

            $currentStatus = (string) $lockedOrder->preparation_status;
            if (! isset($allowedTransitions[$currentStatus]) || ! in_array($newStatus, $allowedTransitions[$currentStatus], true)) {
                throw ValidationException::withMessages([
                    'preparation_status' => ['Trình tự chuyển trạng thái pha chế không hợp lệ.'],
                ]);
            }

            $updateData = [
                'barista_id' => $staff->id,
                'preparation_status' => $newStatus,
            ];

            if ($newStatus === 'served') {
                $updateData['status'] = 'completed';
            }

            $lockedOrder->update($updateData);

            return $lockedOrder->fresh(self::ORDER_RELATIONS);
        });
    }

    /**
     * Hủy đơn hàng chưa thanh toán, hoàn trả Voucher về 'unused' và giải phóng bàn nếu trống đơn.
     */
    public function cancelOrder(Order $order, string $reason, ?Customer $actingCustomer = null): Order
    {
        return DB::transaction(function () use ($order, $reason, $actingCustomer) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($actingCustomer !== null && (int) $lockedOrder->customer_id !== (int) $actingCustomer->id) {
                throw new HttpException(403, 'Bạn không có quyền hủy đơn hàng của khách hàng khác.');
            }

            if ($lockedOrder->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'order' => ['Đơn hàng này đã bị hủy trước đó.'],
                ]);
            }

            if ($lockedOrder->payment_status === 'paid' || $lockedOrder->status === 'completed') {
                throw ValidationException::withMessages([
                    'order' => ['Đơn hàng đã thanh toán không thể hủy trực tiếp. Vui lòng sử dụng nghiệp vụ Hoàn tiền.'],
                ]);
            }

            $this->restoreVoucherIfAttached($lockedOrder);

            $cleanReason = trim($reason) !== '' ? trim($reason) : 'Khách hàng hủy đơn';
            $tableId = $lockedOrder->table_id;

            $lockedOrder->update([
                'status' => 'cancelled',
                'preparation_status' => 'cancelled',
                'cancel_reason' => $cleanReason,
                'customer_voucher_id' => null,
                'expires_at' => null,
            ]);

            $this->releaseTableIfNoActiveOrders($tableId, $lockedOrder->id, $lockedOrder->order_date);

            return $lockedOrder->fresh(self::ORDER_RELATIONS);
        });
    }

    /**
     * Tự động hủy 1 đơn unpaid đã quá hạn (được gọi bởi command orders:expire-unpaid).
     * Bắt buộc kiểm tra lại bên trong transaction + lockForUpdate để tuyệt đối bỏ qua đơn vừa chuyển sang pending_verification hoặc paid.
     */
    public function expireSingleUnpaidOrder(int $orderId, ?CarbonInterface $now = null): bool
    {
        return DB::transaction(function () use ($orderId, $now) {
            $checkTime = $now ? Carbon::instance($now) : now();
            $lockedOrder = Order::whereKey($orderId)->lockForUpdate()->first();

            if (! $lockedOrder) {
                return false;
            }

            // Chống race condition: nếu khách vừa bấm "Tôi đã chuyển khoản" (pending_verification) hoặc vừa được duyệt paid thì bỏ qua ngay!
            if (
                $lockedOrder->status !== 'pending'
                || $lockedOrder->payment_status !== 'unpaid'
                || $lockedOrder->expires_at === null
                || $lockedOrder->expires_at->gt($checkTime)
            ) {
                return false;
            }

            $this->restoreVoucherIfAttached($lockedOrder);
            $tableId = $lockedOrder->table_id;

            $lockedOrder->update([
                'status' => 'cancelled',
                'preparation_status' => 'cancelled',
                'cancel_reason' => 'Quá hạn thanh toán',
                'customer_voucher_id' => null,
            ]);

            $this->releaseTableIfNoActiveOrders($tableId, $lockedOrder->id, $lockedOrder->order_date);

            return true;
        });
    }

    /**
     * Hoàn tiền khi hủy đơn ĐÃ thanh toán (chỉ dành cho Staff / Admin):
     * - Ghi bảng refunds (chống hoàn tiền 2 lần).
     * - Trừ lại điểm đã cộng (không để số dư âm, ghi nhận phần thiếu vào points_shortfall).
     * - Hoàn lại voucher nếu chưa dùng cho đơn khác.
     * - Đổi payment_status = 'refunded', status = 'cancelled', giải phóng bàn nếu không còn đơn mở.
     */
    public function refundPaidOrder(Order $order, User $staff, string $reason): Order
    {
        return DB::transaction(function () use ($order, $staff, $reason) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (
                $lockedOrder->payment_status === 'refunded'
                || Refund::where('order_id', $lockedOrder->id)->lockForUpdate()->exists()
            ) {
                throw ValidationException::withMessages([
                    'order' => ['Đơn hàng này đã được hoàn tiền trước đó.'],
                ]);
            }

            if ($lockedOrder->payment_status !== 'paid') {
                throw ValidationException::withMessages([
                    'order' => ['Chỉ có thể thực hiện hoàn tiền cho đơn hàng đã thanh toán.'],
                ]);
            }

            $clawbackResult = $this->loyaltyService->refundOrderPoints($lockedOrder, $staff);
            $pointsClawedBack = $clawbackResult['points_clawed_back'];
            $pointsShortfall = $clawbackResult['points_shortfall'];

            $this->restoreVoucherIfAttached($lockedOrder);

            $cleanReason = trim($reason) !== '' ? trim($reason) : 'Hoàn tiền hủy đơn tại quầy';
            $tableId = $lockedOrder->table_id;
            $oldStatus = $lockedOrder->status;
            $oldPaymentStatus = $lockedOrder->payment_status;

            Refund::create([
                'order_id' => $lockedOrder->id,
                'amount' => (int) $lockedOrder->final_amount,
                'points_clawed_back' => $pointsClawedBack,
                'points_shortfall' => $pointsShortfall,
                'reason' => $cleanReason,
                'refunded_by' => $staff->id,
                'created_at' => now(),
            ]);

            $lockedOrder->update([
                'status' => 'cancelled',
                'payment_status' => 'refunded',
                'preparation_status' => 'cancelled',
                'cancel_reason' => 'Hoàn tiền: '.$cleanReason,
                'customer_voucher_id' => null,
                'expires_at' => null,
            ]);

            app(AuditLogService::class)->record(
                actor: $staff,
                action: 'order.refunded',
                targetType: 'order',
                targetId: (int) $lockedOrder->id,
                oldValues: [
                    'order_code' => $lockedOrder->order_code,
                    'status' => $oldStatus,
                    'payment_status' => $oldPaymentStatus,
                ],
                newValues: [
                    'order_code' => $lockedOrder->order_code,
                    'status' => 'cancelled',
                    'payment_status' => 'refunded',
                    'refund_amount' => (int) $lockedOrder->final_amount,
                    'points_clawed_back' => $pointsClawedBack,
                    'points_shortfall' => $pointsShortfall,
                ],
                note: $cleanReason,
                ipAddress: request()?->ip(),
            );

            $this->releaseTableIfNoActiveOrders($tableId, $lockedOrder->id, $lockedOrder->order_date);

            return $lockedOrder->fresh(self::ORDER_RELATIONS);
        });
    }

    protected function restoreVoucherIfAttached(Order $lockedOrder): void
    {
        if ($lockedOrder->customer_voucher_id === null) {
            return;
        }

        $lockedCustomerVoucher = CustomerVoucher::whereKey($lockedOrder->customer_voucher_id)
            ->lockForUpdate()
            ->first();

        if (
            $lockedCustomerVoucher
            && ($lockedCustomerVoucher->order_id === null || (int) $lockedCustomerVoucher->order_id === (int) $lockedOrder->id)
        ) {
            $lockedCustomerVoucher->update([
                'status' => 'unused',
                'used_at' => null,
                'order_id' => null,
            ]);
        }
    }

    protected function releaseTableIfNoActiveOrders(
        ?int $tableId,
        int $closingOrderId,
        ?CarbonInterface $closingOrderDate = null
    ): void {
        if ($tableId === null) {
            return;
        }

        $lockedTable = DiningTable::whereKey($tableId)->lockForUpdate()->first();
        if (! $lockedTable || $lockedTable->status !== 'occupied') {
            return;
        }

        $occupiedAt = $lockedTable->occupied_at;

        // Bàn đã có khách ngồi sẵn từ trước thời điểm đơn đang đóng được tạo -> không trả bàn nhầm
        if ($occupiedAt !== null && $closingOrderDate !== null && $occupiedAt->lt($closingOrderDate)) {
            return;
        }

        $hasOtherActiveOrders = Order::where('table_id', $tableId)
            ->where('id', '!=', $closingOrderId)
            ->where(function ($query) use ($occupiedAt) {
                $query->where('status', 'pending')
                    ->orWhere(function ($completedQuery) use ($occupiedAt) {
                        $completedQuery->where('status', 'completed')
                            ->where('payment_status', 'paid');
                        if ($occupiedAt !== null) {
                            $completedQuery->where(function ($timeQuery) use ($occupiedAt) {
                                $timeQuery->where('updated_at', '>=', $occupiedAt)
                                    ->orWhere('order_date', '>=', $occupiedAt);
                            });
                        }
                    });
            })
            ->exists();

        if (! $hasOtherActiveOrders) {
            $lockedTable->markEmpty();
        }
    }
}

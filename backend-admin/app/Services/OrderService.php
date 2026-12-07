<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class OrderService
{
    public function __construct(
        protected CafeCalculator $calculator,
        protected LoyaltyService $loyaltyService
    ) {}

    /**
     * Sinh mã đơn hàng tuần tự HDYYYYMMDD-XXXX có khóa lockForUpdate chống trùng lặp đa nhân viên.
     */
    public function generateOrderCode(): string
    {
        $datePrefix = now()->format('Ymd');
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
     * Mở bàn mới: Đổi trạng thái bàn sang occupied và tạo đơn hàng pending.
     */
    public function open(DiningTable $table, User $user, ?int $customerId = null): Order
    {
        return DB::transaction(function () use ($table, $user, $customerId) {
            $lockedTable = DiningTable::whereKey($table->id)->lockForUpdate()->firstOrFail();

            $hasPendingOrder = Order::where('table_id', $lockedTable->id)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->exists();

            if ($lockedTable->status === 'occupied' || $hasPendingOrder) {
                throw new HttpException(409, 'Bàn này hiện đang có khách phục vụ.');
            }

            if ($customerId !== null) {
                Customer::findOrFail($customerId);
            }

            $lockedTable->update(['status' => 'occupied']);

            $now = now();
            $maxQueue = Order::whereDate('order_date', $now->toDateString())
                ->lockForUpdate()
                ->max('queue_number');

            $order = Order::create([
                'order_code' => $this->generateOrderCode(),
                'order_type' => 'dine_in',
                'queue_number' => ((int) $maxQueue) + 1,
                'user_id' => $user->id,
                'table_id' => $lockedTable->id,
                'customer_id' => $customerId,
                'order_date' => $now,
                'status' => 'pending',
                'payment_method' => 'cash',
                'total_amount' => 0,
                'discount_amount' => 0,
                'final_amount' => 0,
                'points_redeemed' => 0,
                'points_earned' => 0,
            ]);

            return $order->load(['table', 'user', 'customer', 'items.product', 'payment']);
        });
    }

    /**
     * Thêm danh sách món vào đơn hàng đang mở; cộng dồn nếu trùng món và cùng ghi chú.
     */
    public function addItems(Order $order, array $items): Order
    {
        return DB::transaction(function () use ($order, $items) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status !== 'pending') {
                throw new HttpException(409, 'Chỉ có thể thêm món vào đơn hàng đang phục vụ.');
            }

            foreach ($items as $itemData) {
                $productId = (int) ($itemData['product_id'] ?? 0);
                $quantity = (int) ($itemData['quantity'] ?? 1);
                $rawNote = isset($itemData['note']) ? trim((string) $itemData['note']) : '';
                $note = $rawNote !== '' ? $rawNote : null;

                if ($quantity < 1) {
                    throw ValidationException::withMessages([
                        'quantity' => ['Số lượng món gọi phải lớn hơn hoặc bằng 1.'],
                    ]);
                }

                $product = Product::findOrFail($productId);

                if ($product->status === 'out_of_stock') {
                    throw ValidationException::withMessages([
                        'product_id' => ["Món \"{$product->name}\" hiện đã hết hàng."],
                    ]);
                }

                $existingQuery = OrderItem::where('order_id', $lockedOrder->id)
                    ->where('product_id', $product->id);

                if ($note === null) {
                    $existingQuery->whereNull('note');
                } else {
                    $existingQuery->where('note', $note);
                }

                $existingItem = $existingQuery->lockForUpdate()->first();

                if ($existingItem) {
                    $newQuantity = $existingItem->quantity + $quantity;
                    $existingItem->update([
                        'quantity' => $newQuantity,
                        'amount' => $newQuantity * $existingItem->price,
                    ]);
                } else {
                    OrderItem::create([
                        'order_id' => $lockedOrder->id,
                        'product_id' => $product->id,
                        'quantity' => $quantity,
                        'price' => $product->price,
                        'amount' => $quantity * $product->price,
                        'note' => $note,
                    ]);
                }
            }

            $this->calculator->recalculate($lockedOrder);

            return $lockedOrder->fresh(['table', 'user', 'customer', 'items.product', 'payment']);
        });
    }

    /**
     * Cập nhật số lượng hoặc ghi chú của một món trong đơn.
     */
    public function updateItem(Order $order, OrderItem $item, array $data): Order
    {
        return DB::transaction(function () use ($order, $item, $data) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status !== 'pending') {
                throw new HttpException(409, 'Không thể chỉnh sửa món của đơn hàng đã đóng.');
            }

            if ($item->order_id !== $lockedOrder->id) {
                throw new HttpException(404, 'Món ăn không thuộc đơn hàng này.');
            }

            $quantity = array_key_exists('quantity', $data)
                ? (int) $data['quantity']
                : $item->quantity;

            if ($quantity <= 0) {
                $item->delete();
            } else {
                $note = array_key_exists('note', $data)
                    ? (trim((string) $data['note']) !== '' ? trim((string) $data['note']) : null)
                    : $item->note;

                $item->update([
                    'quantity' => $quantity,
                    'amount' => $quantity * $item->price,
                    'note' => $note,
                ]);
            }

            $this->calculator->recalculate($lockedOrder);

            return $lockedOrder->fresh(['table', 'user', 'customer', 'items.product', 'payment']);
        });
    }

    /**
     * Xóa món khỏi đơn hàng đang phục vụ.
     */
    public function removeItem(Order $order, OrderItem $item): Order
    {
        return DB::transaction(function () use ($order, $item) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status !== 'pending') {
                throw new HttpException(409, 'Không thể xóa món của đơn hàng đã đóng.');
            }

            if ($item->order_id !== $lockedOrder->id) {
                throw new HttpException(404, 'Món ăn không thuộc đơn hàng này.');
            }

            $item->delete();

            $this->calculator->recalculate($lockedOrder);

            return $lockedOrder->fresh(['table', 'user', 'customer', 'items.product', 'payment']);
        });
    }

    /**
     * Gắn hoặc gỡ thẻ khách hàng thành viên và thiết lập số điểm muốn dùng trên đơn.
     */
    public function attachCustomer(Order $order, ?Customer $customer, int $pointsToRedeem = 0): Order
    {
        return DB::transaction(function () use ($order, $customer, $pointsToRedeem) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status !== 'pending') {
                throw new HttpException(409, 'Chỉ có thể gắn khách hàng cho đơn hàng đang phục vụ.');
            }

            if ($customer === null) {
                $lockedOrder->customer_id = null;
                $lockedOrder->points_redeemed = 0;
            } else {
                $lockedCustomer = Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();

                if ($pointsToRedeem < 0) {
                    throw ValidationException::withMessages([
                        'points_redeemed' => ['Số điểm sử dụng không được nhỏ hơn 0.'],
                    ]);
                }

                if ($pointsToRedeem > $lockedCustomer->points) {
                    throw ValidationException::withMessages([
                        'points_redeemed' => ["Khách hàng chỉ có {$lockedCustomer->points} điểm tích lũy."],
                    ]);
                }

                $subtotal = (int) $lockedOrder->items()->sum('amount');
                $maxPoints = $this->calculator->maxRedeemablePoints($subtotal, $lockedCustomer->points);

                if ($pointsToRedeem > $maxPoints) {
                    throw ValidationException::withMessages([
                        'points_redeemed' => ["Số điểm tối đa được phép dùng cho đơn này là {$maxPoints} điểm (tối đa 50% giá trị đơn)."],
                    ]);
                }

                $lockedOrder->customer_id = $lockedCustomer->id;
                $lockedOrder->points_redeemed = $pointsToRedeem;
            }

            $this->calculator->recalculate($lockedOrder);

            return $lockedOrder->fresh(['table', 'user', 'customer', 'items.product', 'payment']);
        });
    }

    /**
     * Chuyển đơn hàng sang bàn mới đang trống; trả bàn cũ về trạng thái empty.
     */
    public function transferTable(Order $order, DiningTable $targetTable): Order
    {
        return DB::transaction(function () use ($order, $targetTable) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status !== 'pending') {
                throw new HttpException(409, 'Chỉ có thể chuyển bàn cho đơn hàng đang phục vụ.');
            }

            if ($lockedOrder->table_id === $targetTable->id) {
                throw ValidationException::withMessages([
                    'target_table_id' => ['Bàn chuyển đến trùng với bàn hiện tại.'],
                ]);
            }

            $oldTable = DiningTable::whereKey($lockedOrder->table_id)->lockForUpdate()->firstOrFail();
            $newTable = DiningTable::whereKey($targetTable->id)->lockForUpdate()->firstOrFail();

            $targetHasPending = Order::where('table_id', $newTable->id)
                ->where('status', 'pending')
                ->exists();

            if ($newTable->status !== 'empty' || $targetHasPending) {
                throw new HttpException(409, 'Bàn chuyển đến phải là bàn đang trống.');
            }

            $oldTable->update(['status' => 'empty']);
            $newTable->update(['status' => 'occupied']);
            $lockedOrder->update(['table_id' => $newTable->id]);

            return $lockedOrder->fresh(['table', 'user', 'customer', 'items.product', 'payment']);
        });
    }

    /**
     * Hủy đơn hàng đang mở và giải phóng bàn về empty.
     */
    public function cancel(Order $order, string $reason): Order
    {
        return DB::transaction(function () use ($order, $reason) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status !== 'pending') {
                throw new HttpException(409, 'Chỉ có thể hủy đơn hàng đang ở trạng thái chờ phục vụ.');
            }

            $lockedTable = DiningTable::whereKey($lockedOrder->table_id)->lockForUpdate()->first();

            $lockedOrder->update([
                'status' => 'cancelled',
                'cancel_reason' => trim($reason) !== '' ? trim($reason) : 'Khách hủy đơn',
                'points_redeemed' => 0,
                'points_earned' => 0,
                'discount_amount' => 0,
                'final_amount' => 0,
            ]);

            if ($lockedTable) {
                $lockedTable->update(['status' => 'empty']);
            }

            return $lockedOrder->fresh(['table', 'user', 'customer', 'items.product', 'payment']);
        });
    }

    /**
     * Thanh toán đơn hàng: trừ điểm đã dùng, cộng điểm tích lũy mới, lưu Payment, đóng đơn và trả bàn về empty.
     */
    public function pay(Order $order, User $user, array $payload): Order
    {
        return DB::transaction(function () use ($order, $user, $payload) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status !== 'pending') {
                throw new HttpException(409, 'Đơn hàng này đã được thanh toán hoặc đã hủy.');
            }

            $subtotal = (int) $lockedOrder->items()->sum('amount');
            if ($subtotal <= 0 || $lockedOrder->items()->count() === 0) {
                throw ValidationException::withMessages([
                    'items' => ['Đơn hàng chưa có món nào để thanh toán.'],
                ]);
            }

            if (array_key_exists('customer_id', $payload)) {
                $lockedOrder->customer_id = $payload['customer_id'] ? (int) $payload['customer_id'] : null;
            }

            if (array_key_exists('points_redeemed', $payload)) {
                $lockedOrder->points_redeemed = max(0, (int) $payload['points_redeemed']);
            }

            $lockedCustomer = null;
            if ($lockedOrder->customer_id) {
                $lockedCustomer = Customer::whereKey($lockedOrder->customer_id)->lockForUpdate()->firstOrFail();

                if ($lockedOrder->points_redeemed > $lockedCustomer->points) {
                    throw ValidationException::withMessages([
                        'points_redeemed' => ["Khách hàng chỉ có {$lockedCustomer->points} điểm tích lũy."],
                    ]);
                }

                $maxPoints = $this->calculator->maxRedeemablePoints($subtotal, $lockedCustomer->points);
                if ($lockedOrder->points_redeemed > $maxPoints) {
                    throw ValidationException::withMessages([
                        'points_redeemed' => ["Số điểm tối đa được áp dụng cho đơn này là {$maxPoints} điểm."],
                    ]);
                }
            } elseif ($lockedOrder->points_redeemed > 0) {
                throw ValidationException::withMessages([
                    'points_redeemed' => ['Vui lòng gắn khách hàng thành viên trước khi sử dụng điểm tích lũy.'],
                ]);
            }

            $this->calculator->recalculate($lockedOrder);

            // Đảm bảo final_amount không bao giờ âm
            $finalAmount = max(0, (int) $lockedOrder->final_amount);
            $paymentMethod = (string) ($payload['payment_method'] ?? 'cash');

            if (! in_array($paymentMethod, ['cash', 'transfer', 'card'], true)) {
                throw ValidationException::withMessages([
                    'payment_method' => ['Phương thức thanh toán không hợp lệ.'],
                ]);
            }

            $amountReceived = array_key_exists('amount_received', $payload) && $payload['amount_received'] !== null
                ? (int) $payload['amount_received']
                : $finalAmount;

            if ($amountReceived < $finalAmount) {
                throw ValidationException::withMessages([
                    'amount_received' => ['Số tiền khách đưa không đủ để thanh toán hóa đơn.'],
                ]);
            }

            $changeAmount = max(0, $amountReceived - $finalAmount);

            Payment::create([
                'order_id' => $lockedOrder->id,
                'user_id' => $user->id,
                'payment_method' => $paymentMethod,
                'amount' => $finalAmount,
                'amount_received' => $amountReceived,
                'change_amount' => $changeAmount,
                'payment_time' => now(),
            ]);

            if ($lockedCustomer) {
                if ((int) $lockedOrder->points_redeemed > 0) {
                    $this->loyaltyService->applyPointDelta(
                        $lockedCustomer,
                        'redeem',
                        -((int) $lockedOrder->points_redeemed),
                        "Sử dụng điểm giảm giá hóa đơn POS {$lockedOrder->order_code}",
                        $lockedOrder->id,
                        null,
                        $user->id
                    );
                }

                $tierInfo = $this->loyaltyService->resolveTierInfo((int) $lockedCustomer->lifetime_points);
                $earnedWithTier = (int) floor(((int) $lockedOrder->points_earned) * (float) $tierInfo['multiplier']);
                $lockedOrder->points_earned = $earnedWithTier;

                if ($earnedWithTier > 0) {
                    $this->loyaltyService->applyPointDelta(
                        $lockedCustomer,
                        'earn',
                        $earnedWithTier,
                        "Tích điểm hóa đơn POS {$lockedOrder->order_code} (Hạng {$tierInfo['name']} x{$tierInfo['multiplier']})",
                        $lockedOrder->id,
                        null,
                        $user->id
                    );
                }
            }

            $lockedOrder->update([
                'status' => 'completed',
                'payment_status' => 'paid',
                'payment_method' => $paymentMethod,
                'points_earned' => (int) $lockedOrder->points_earned,
            ]);

            $lockedTable = DiningTable::whereKey($lockedOrder->table_id)->lockForUpdate()->first();
            if ($lockedTable) {
                $lockedTable->update(['status' => 'empty']);
            }

            return $lockedOrder->fresh(['table', 'user', 'customer', 'items.product', 'payment']);
        });
    }

    /**
     * Đồng bộ Reservation -> completed: Tự động chuyển bàn sang occupied và mở đơn hàng mới cho bàn đó.
     */
    public function completeReservation(Reservation $reservation, User $user): array
    {
        return DB::transaction(function () use ($reservation, $user) {
            $lockedReservation = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            if ($lockedReservation->status === 'completed') {
                throw new HttpException(409, 'Đặt bàn này đã được nhận bàn trước đó.');
            }

            if ($lockedReservation->status === 'cancelled') {
                throw new HttpException(409, 'Không thể hoàn tất nhận bàn cho lịch đặt đã hủy.');
            }

            $table = DiningTable::findOrFail($lockedReservation->table_id);

            $customer = Customer::where('phone', $lockedReservation->customer_phone)->first();
            if (! $customer && $lockedReservation->customer_phone) {
                $customer = Customer::create([
                    'name' => $lockedReservation->customer_name,
                    'phone' => $lockedReservation->customer_phone,
                ]);
            }

            $order = $this->open($table, $user, $customer?->id);
            $lockedReservation->update(['status' => 'completed']);

            return [
                'reservation' => $lockedReservation->fresh('table'),
                'order' => $order,
            ];
        });
    }
}


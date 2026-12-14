<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerIdempotencyKey;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class IdempotencyService
{
    private const TTL_HOURS = 24;

    /**
     * Thực thi thao tác tạo đơn / đổi voucher theo cơ chế Idempotency-Key gắn theo khách hàng.
     *
     * @param  array<string, mixed>  $payloadForHash
     * @param  callable(): array<string, mixed>  $action
     */
    public function execute(
        Customer $customer,
        ?string $rawKey,
        string $endpoint,
        array $payloadForHash,
        callable $action,
        int $successStatus = 201
    ): JsonResponse {
        $key = trim((string) ($rawKey ?? ''));

        if ($key === '') {
            return response()->json($action(), $successStatus);
        }

        $key = mb_substr($key, 0, 100, 'UTF-8');
        $requestHash = $this->hashRequest($endpoint, $payloadForHash);

        return Cache::lock("customer_idempotency:{$customer->id}:{$key}", 15)
            ->block(5, function () use ($customer, $key, $endpoint, $requestHash, $action, $successStatus): JsonResponse {
                $existing = CustomerIdempotencyKey::where('customer_id', $customer->id)
                    ->where('idempotency_key', $key)
                    ->first();

                if ($existing !== null) {
                    if ($existing->expires_at && $existing->expires_at->isFuture()) {
                        return $this->replayOrConflict($existing, $requestHash);
                    }

                    $existing->delete();
                }

                $responsePayload = $action();

                // Chỉ lưu key khi thành công (2xx); nếu ngoại lệ 4xx/5xx được ném ra thì không lưu key và mở khóa cho phép thử lại
                if ($successStatus >= 200 && $successStatus < 300) {
                    try {
                        CustomerIdempotencyKey::create([
                            'customer_id' => $customer->id,
                            'idempotency_key' => $key,
                            'endpoint' => $endpoint,
                            'request_hash' => $requestHash,
                            'response_status' => $successStatus,
                            'response_body' => json_encode($responsePayload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                            'expires_at' => now()->addHours(self::TTL_HOURS),
                        ]);
                    } catch (QueryException $e) {
                        $raced = CustomerIdempotencyKey::where('customer_id', $customer->id)
                            ->where('idempotency_key', $key)
                            ->first();
                        if ($raced !== null) {
                            return $this->replayOrConflict($raced, $requestHash);
                        }
                        throw $e;
                    }
                }

                return response()->json($responsePayload, $successStatus);
            });
    }

    protected function replayOrConflict(CustomerIdempotencyKey $record, string $requestHash): JsonResponse
    {
        if (! hash_equals($record->request_hash, $requestHash)) {
            return response()->json([
                'message' => 'Idempotency-Key đã được sử dụng cho một yêu cầu khác.',
            ], 409);
        }

        $decoded = json_decode($record->response_body, true);

        return response()
            ->json(is_array($decoded) ? $decoded : [], (int) $record->response_status)
            ->header('X-Idempotency-Replayed', 'true');
    }

    /**
     * Chuẩn hóa thứ tự key trước khi băm SHA-256 để tránh sai lệch khi thứ tự field JSON thay đổi.
     *
     * @param  array<string, mixed>  $payload
     */
    protected function hashRequest(string $endpoint, array $payload): string
    {
        $normalized = $this->normalizeArray($payload);

        return hash('sha256', $endpoint.'|'.json_encode($normalized, JSON_UNESCAPED_UNICODE));
    }

    protected function normalizeArray(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (! array_is_list($value)) {
            ksort($value);
        }

        foreach ($value as $k => $v) {
            $value[$k] = $this->normalizeArray($v);
        }

        return $value;
    }
}

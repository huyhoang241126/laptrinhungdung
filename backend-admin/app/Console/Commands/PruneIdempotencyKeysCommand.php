<?php

namespace App\Console\Commands;

use App\Models\CustomerIdempotencyKey;
use Illuminate\Console\Command;

class PruneIdempotencyKeysCommand extends Command
{
    protected $signature = 'idempotency:prune';

    protected $description = 'Xóa các bản ghi Idempotency-Key của khách hàng đã quá hạn expires_at.';

    public function handle(): int
    {
        $deletedCount = CustomerIdempotencyKey::where('expires_at', '<=', now())->delete();

        $this->info("Đã dọn {$deletedCount} bản ghi Idempotency-Key hết hạn.");

        return self::SUCCESS;
    }
}

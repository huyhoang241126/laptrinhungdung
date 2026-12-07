<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DiningTableResource;
use App\Models\DiningTable;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TableController extends Controller
{
    /**
     * GET /api/tables
     * Lấy sơ đồ bàn kèm trạng thái trống/có khách và thông tin đơn hàng pending hiện hữu.
     */
    public function index(): AnonymousResourceCollection
    {
        $tables = DiningTable::with([
            'activeOrder.items.product',
            'activeOrder.customer',
            'activeOrder.user',
        ])
            ->orderBy('table_number')
            ->get();

        return DiningTableResource::collection($tables);
    }
}


@php
    $trashTabs = [
        ['route' => 'admin.products.trash', 'label' => 'Đồ uống', 'icon' => 'bi-cup-straw', 'count' => \App\Models\Product::onlyTrashed()->count()],
        ['route' => 'admin.categories.trash', 'label' => 'Danh mục', 'icon' => 'bi-tags', 'count' => \App\Models\Category::onlyTrashed()->count()],
        ['route' => 'admin.vouchers.trash', 'label' => 'Voucher', 'icon' => 'bi-ticket-perforated', 'count' => \App\Models\Voucher::onlyTrashed()->count()],
        ['route' => 'admin.customers.trash', 'label' => 'Khách hàng', 'icon' => 'bi-person-badge', 'count' => \App\Models\Customer::onlyTrashed()->count()],
    ];
@endphp
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h3 fw-bold mb-1"><i class="bi bi-trash3 me-2"></i>Thùng rác</h1>
        <p class="text-muted small mb-0">
            Bản ghi đã xóa mềm vẫn được giữ để hóa đơn, tem ly và sổ cái điểm cũ hiển thị đầy đủ.
            Chỉ được xóa vĩnh viễn khi không còn dữ liệu nào tham chiếu.
        </p>
    </div>
</div>
<ul class="nav nav-pills gap-2 mb-4">
    @foreach($trashTabs as $tab)
        <li class="nav-item">
            <a href="{{ route($tab['route']) }}"
               class="btn rounded-pill px-3 d-inline-flex align-items-center {{ request()->routeIs($tab['route']) ? 'btn-coffee' : 'btn-outline-secondary' }}"
               style="min-height: 44px;">
                <i class="bi {{ $tab['icon'] }} me-2"></i>{{ $tab['label'] }}
                <span class="badge rounded-pill ms-2 {{ request()->routeIs($tab['route']) ? 'bg-light text-dark' : 'bg-secondary' }}">{{ $tab['count'] }}</span>
            </a>
        </li>
    @endforeach
</ul>


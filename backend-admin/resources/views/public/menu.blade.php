<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $shopInfo['name'] !== '' ? $shopInfo['name'] . ' — Thực đơn tại quầy' : 'Thực đơn tại quầy' }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        :root {
            --menu-primary: #5c3d2e;
            --menu-primary-dark: #2c1e16;
            --menu-accent: #b86b43;
            --menu-bg: #f7f3ee;
            --menu-card: #ffffff;
            --menu-soft: #f2ebe3;
            --menu-border: #dfd3c3;
            --menu-text: #1e1b18;
            --menu-muted: #5f554c;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 20px 14px 40px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background-color: var(--menu-bg);
            color: var(--menu-text);
            line-height: 1.45;
        }

        .menu-sheet {
            max-width: 980px;
            margin: 0 auto;
            background: var(--menu-card);
            border: 1px solid var(--menu-border);
            border-radius: 16px;
            padding: 24px 26px 28px;
            box-shadow: 0 8px 28px rgba(44, 30, 22, 0.08);
        }

        /* Đầu trang menu */
        .menu-header {
            text-align: center;
            border-bottom: 2px solid var(--menu-primary-dark);
            padding-bottom: 14px;
            margin-bottom: 18px;
        }

        .menu-shop-name {
            margin: 0 0 4px;
            font-size: 26px;
            font-weight: 800;
            color: var(--menu-primary-dark);
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }

        .menu-title-sub {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
            color: var(--menu-accent);
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .menu-meta {
            margin: 8px 0 0;
            font-size: 13px;
            color: var(--menu-muted);
        }

        .menu-meta-sep {
            margin: 0 8px;
            color: var(--menu-border);
        }

        .menu-counter-guide {
            margin: 8px auto 0;
            display: inline-block;
            background: var(--menu-soft);
            border: 1px solid var(--menu-border);
            border-radius: 999px;
            padding: 4px 14px;
            font-size: 12.5px;
            color: var(--menu-primary-dark);
            font-weight: 500;
        }

        /* Thanh lọc & In (chỉ hiện trên màn hình) */
        .menu-toolbar {
            background: var(--menu-soft);
            border: 1px solid var(--menu-border);
            border-radius: 12px;
            padding: 12px 14px;
            margin-bottom: 18px;
        }

        .toolbar-top {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .search-wrap {
            flex: 1 1 260px;
            display: flex;
            gap: 6px;
            align-items: center;
        }

        .search-input {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #cbbba7;
            border-radius: 8px;
            font-size: 14px;
            background: #fff;
            color: var(--menu-text);
        }

        .search-input:focus {
            outline: 2px solid var(--menu-accent);
            border-color: var(--menu-accent);
        }

        .btn-clear {
            padding: 8px 12px;
            border: 1px solid #cbbba7;
            background: #fff;
            border-radius: 8px;
            font-size: 13px;
            cursor: pointer;
            color: var(--menu-text);
        }

        .btn-clear.is-hidden {
            display: none;
        }

        .toolbar-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .toolbar-count {
            font-size: 13px;
            color: var(--menu-muted);
        }

        .btn-print {
            padding: 9px 16px;
            border: none;
            border-radius: 999px;
            background: var(--menu-primary-dark);
            color: #fff;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-print:hover {
            background: var(--menu-primary);
        }

        .cat-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .cat-pill {
            padding: 5px 12px;
            border: 1px solid #cbbba7;
            background: #fff;
            color: var(--menu-primary-dark);
            border-radius: 999px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
        }

        .cat-pill.active {
            background: var(--menu-primary);
            border-color: var(--menu-primary);
            color: #fff;
        }

        /* Danh mục & lưới món */
        .menu-section {
            margin-bottom: 22px;
        }

        .menu-section:last-of-type {
            margin-bottom: 10px;
        }

        .menu-section.is-filtered-out {
            display: none;
        }

        .section-heading {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            border-bottom: 1.5px solid var(--menu-primary);
            padding-bottom: 5px;
            margin: 0 0 12px;
        }

        .section-heading h2 {
            margin: 0;
            font-size: 17px;
            font-weight: 800;
            color: var(--menu-primary-dark);
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .section-count {
            font-size: 12px;
            color: var(--menu-muted);
            font-weight: 500;
        }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 11px 14px;
        }

        .menu-item {
            display: flex;
            align-items: flex-start;
            gap: 11px;
            padding: 10px;
            border: 1px solid var(--menu-border);
            border-radius: 10px;
            background: #fff;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .menu-item.is-filtered-out {
            display: none;
        }

        .menu-item.is-out-of-stock {
            opacity: 0.65;
            background: #faf8f6;
            border-style: dashed;
        }

        .menu-thumb-wrap {
            flex: 0 0 70px;
            width: 70px;
            height: 70px;
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid var(--menu-border);
            background: var(--menu-soft);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        img.menu-thumb {
            display: block;
            width: 70px;
            height: 70px;
            object-fit: cover;
        }

        .menu-thumb-empty {
            font-size: 11px;
            color: var(--menu-muted);
            text-align: center;
            padding: 4px;
        }

        .menu-item-body {
            flex: 1 1 auto;
            min-width: 0;
        }

        .menu-item-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 8px;
        }

        .menu-item-name {
            margin: 0;
            font-size: 14.5px;
            font-weight: 700;
            color: var(--menu-text);
        }

        .menu-item-price {
            flex: 0 0 auto;
            font-size: 14.5px;
            font-weight: 800;
            color: var(--menu-primary);
            white-space: nowrap;
        }

        .badge-out-of-stock {
            display: inline-block;
            margin-left: 4px;
            padding: 1px 6px;
            font-size: 11px;
            font-weight: 700;
            color: #991b1b;
            background: #fee2e2;
            border: 1.5px solid #991b1b;
            border-radius: 4px;
            vertical-align: middle;
        }

        .menu-item-desc {
            margin: 4px 0 0;
            font-size: 12.2px;
            color: var(--menu-muted);
        }

        .product-custom-options {
            margin-top: 6px;
            padding-top: 5px;
            border-top: 1px dashed var(--menu-border);
            font-size: 11.8px;
            color: #3f362f;
        }

        .custom-opt-line {
            margin-top: 2px;
        }

        .custom-opt-excluded {
            margin-top: 2px;
            font-style: italic;
            color: var(--menu-muted);
        }

        /* Khung tùy chọn & phụ phí dùng chung theo danh mục */
        .category-shared-options {
            margin-top: 10px;
            padding: 9px 12px;
            background: var(--menu-soft);
            border: 1px solid var(--menu-border);
            border-radius: 9px;
            font-size: 12.3px;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .shared-title {
            font-weight: 700;
            color: var(--menu-primary-dark);
            margin-bottom: 4px;
        }

        .shared-note {
            font-weight: 500;
            color: var(--menu-muted);
        }

        .shared-row {
            margin-top: 3px;
            line-height: 1.5;
        }

        .shared-group-name {
            font-weight: 700;
            color: var(--menu-text);
        }

        .menu-empty-search {
            display: none;
            text-align: center;
            padding: 28px 14px;
            color: var(--menu-muted);
            border: 1px dashed var(--menu-border);
            border-radius: 10px;
            margin: 12px 0;
        }

        .menu-empty-search.is-visible {
            display: block;
        }

        .menu-footer {
            margin-top: 18px;
            padding-top: 10px;
            border-top: 1px solid var(--menu-border);
            text-align: center;
            font-size: 12px;
            color: var(--menu-muted);
        }

        /* ===== Quiz gợi ý món ===== */
        .btn-quiz {
            padding: 9px 16px;
            border: none;
            border-radius: 999px;
            background: var(--menu-accent);
            color: #fff;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 3px 10px rgba(184, 107, 67, 0.35);
        }

        .btn-quiz:hover {
            background: #a35a35;
        }

        .quiz-banner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            background: linear-gradient(135deg, #fff4ea, #f2e2d2);
            border: 1px solid #e7c9ad;
            border-radius: 12px;
            padding: 12px 16px;
            margin-bottom: 18px;
        }

        .quiz-banner-text strong {
            display: block;
            font-size: 15px;
            color: var(--menu-primary-dark);
        }

        .quiz-banner-text span {
            font-size: 12.5px;
            color: var(--menu-muted);
        }

        .menu-item.is-quiz-highlight {
            border-color: var(--menu-accent);
            box-shadow: 0 0 0 3px rgba(184, 107, 67, 0.35);
            transition: box-shadow 0.3s;
        }

        @media (max-width: 680px) {
            body {
                padding: 10px 8px 28px;
            }
            .menu-sheet {
                padding: 16px 14px 20px;
            }
            .menu-grid {
                grid-template-columns: 1fr;
            }
        }

        @media print {
            body {
                background: #fff !important;
                padding: 0 !important;
                color: #000 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .menu-sheet {
                max-width: 100% !important;
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                padding: 0 !important;
            }

            .no-print {
                display: none !important;
            }

            /* Bản in luôn hiện đủ thực đơn bất kể đang lọc hay tìm kiếm trên màn hình */
            .menu-section.is-filtered-out {
                display: block !important;
            }

            .menu-item.is-filtered-out {
                display: flex !important;
            }

            .menu-empty-search {
                display: none !important;
            }

            .menu-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
                gap: 8px 11px !important;
            }

            .menu-section {
                margin-bottom: 14px !important;
            }

            .section-heading {
                break-after: avoid;
                page-break-after: avoid;
            }

            .menu-item {
                padding: 7px 8px !important;
                border-color: #666 !important;
                break-inside: avoid;
                page-break-inside: avoid;
            }

            .menu-thumb-wrap,
            img.menu-thumb {
                display: block !important;
                visibility: visible !important;
                opacity: 1 !important;
                width: 62px !important;
                height: 62px !important;
                flex: 0 0 62px !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            /* Đảm bảo món tạm hết và nhãn "Tạm hết" đọc rõ kể cả khi in đen trắng */
            .menu-item.is-out-of-stock {
                opacity: 1 !important;
                background: #fff !important;
                border: 1.5px dashed #000 !important;
            }

            .badge-out-of-stock {
                color: #000 !important;
                background: #fff !important;
                border: 2px solid #000 !important;
                font-weight: 800 !important;
                text-transform: uppercase;
                letter-spacing: 0.3px;
            }

            .category-shared-options {
                background: #f5f5f5 !important;
                border-color: #666 !important;
                break-inside: avoid;
                page-break-inside: avoid;
            }

            .menu-item-price,
            .section-heading h2,
            .menu-shop-name {
                color: #000 !important;
            }
        }
    </style>
</head>
<body>
    <main class="menu-sheet">
        <header class="menu-header">
            @if($shopInfo['name'] !== '')
                <h1 class="menu-shop-name">{{ $shopInfo['name'] }}</h1>
                <p class="menu-title-sub">Thực đơn tại quầy</p>
            @else
                <h1 class="menu-shop-name">Thực đơn tại quầy</h1>
            @endif

            @if($shopInfo['address'] !== '' || $shopInfo['phone'] !== '')
                <p class="menu-meta">
                    @if($shopInfo['address'] !== '')
                        <span>Địa chỉ: {{ $shopInfo['address'] }}</span>
                    @endif
                    @if($shopInfo['address'] !== '' && $shopInfo['phone'] !== '')
                        <span class="menu-meta-sep">|</span>
                    @endif
                    @if($shopInfo['phone'] !== '')
                        <span>Hotline: {{ $shopInfo['phone'] }}</span>
                    @endif
                </p>
            @endif

            <p class="menu-counter-guide">
                Chọn món tại quầy · Thanh toán Tiền mặt hoặc VietQR · Đọc SĐT để tích điểm thành viên
            </p>
        </header>

        @if($menuSections->isNotEmpty())
            <section class="menu-toolbar no-print" aria-label="Công cụ lọc và in thực đơn">
                <div class="toolbar-top">
                    <div class="search-wrap">
                        <input
                            type="text"
                            id="menuSearchInput"
                            class="search-input"
                            placeholder="Tìm nhanh tên món trên màn hình (khi in vẫn đủ toàn bộ thực đơn)..."
                        >
                        <button type="button" id="menuClearBtn" class="btn-clear is-hidden">Xóa</button>
                    </div>

                    <div class="toolbar-actions">
                        <button type="button" class="btn-quiz" data-quiz-open>
                            🎯 Gợi ý món cho bạn
                        </button>
                        <span class="toolbar-count">
                            Đang hiển thị <strong id="menuVisibleCount">{{ $totalProducts }}</strong> / {{ $totalProducts }} món
                            (Còn phục vụ: {{ $availableProducts }})
                        </span>
                        <button type="button" class="btn-print" onclick="window.print()">
                            In thực đơn A4 / Xuất PDF
                        </button>
                    </div>
                </div>

                <div class="cat-pills" id="menuCategoryBar">
                    <button type="button" class="cat-pill active" data-category-id="">Tất cả danh mục</button>
                    @foreach($menuSections as $section)
                        <button type="button" class="cat-pill" data-category-id="{{ $section['category']->id }}">
                            {{ $section['category']->name }}
                        </button>
                    @endforeach
                </div>
            </section>
        @endif

        @if($availableProducts > 0)
            <section class="quiz-banner no-print" aria-label="Quiz gợi ý món">
                <div class="quiz-banner-text">
                    <strong>Chưa biết hôm nay uống gì?</strong>
                    <span>Trả lời 5 câu hỏi nhanh — quán sẽ gợi ý món hợp khẩu vị bạn nhất.</span>
                </div>
                <button type="button" class="btn-quiz" data-quiz-open>Làm quiz ngay</button>
            </section>
        @endif

        <div id="menuEmptySearch" class="menu-empty-search no-print">
            Không tìm thấy món phù hợp với từ khóa đang lọc. Nhấn "Xóa" hoặc chọn "Tất cả danh mục" để xem lại toàn bộ thực đơn.
        </div>

        @forelse($menuSections as $section)
            @php
                /** @var \App\Models\Category $category */
                $category = $section['category'];
            @endphp
            <section class="menu-section" data-category-id="{{ $category->id }}">
                <div class="section-heading">
                    <h2>{{ $category->name }}</h2>
                    <span class="section-count">{{ count($section['products']) }} món</span>
                </div>

                <div class="menu-grid">
                    @foreach($section['products'] as $item)
                        @php
                            /** @var \App\Models\Product $product */
                            $product = $item['model'];
                            $searchHaystack = mb_strtolower(
                                trim($product->name . ' ' . ($product->description ?? '') . ' ' . $category->name),
                                'UTF-8'
                            );
                        @endphp
                        <article
                            class="menu-item {{ $item['is_out_of_stock'] ? 'is-out-of-stock' : '' }}"
                            data-product-id="{{ $product->id }}"
                            data-category-id="{{ $category->id }}"
                            data-search="{{ $searchHaystack }}"
                            data-name="{{ $product->name }}"
                            data-desc="{{ $product->description }}"
                            data-category-name="{{ $category->name }}"
                            data-price="{{ (int) $product->price }}"
                            data-image="{{ $item['image_url'] }}"
                            data-out-of-stock="{{ $item['is_out_of_stock'] ? '1' : '0' }}"
                        >
                            <div class="menu-thumb-wrap">
                                @if($item['image_url'])
                                    <img
                                        src="{{ $item['image_url'] }}"
                                        alt="{{ $product->name }}"
                                        class="menu-thumb"
                                        loading="eager"
                                        decoding="sync"
                                    >
                                @else
                                    <span class="menu-thumb-empty">Không có ảnh</span>
                                @endif
                            </div>

                            <div class="menu-item-body">
                                <div class="menu-item-top">
                                    <h3 class="menu-item-name">
                                        {{ $product->name }}
                                        @if($item['is_out_of_stock'])
                                            <span class="badge-out-of-stock">Tạm hết</span>
                                        @endif
                                    </h3>
                                    <span class="menu-item-price">{{ number_format($product->price, 0, ',', '.') }}đ</span>
                                </div>

                                @if(filled($product->description))
                                    <p class="menu-item-desc">{{ $product->description }}</p>
                                @endif

                                @if(!empty($item['custom_option_groups']) || !empty($item['excluded_group_names']))
                                    <div class="product-custom-options" data-product-custom-options="{{ $product->id }}">
                                        @foreach($item['custom_option_groups'] as $customGroup)
                                            <div class="custom-opt-line">
                                                <strong>{{ $customGroup['name'] }}:</strong>
                                                @foreach($customGroup['options'] as $opt)
                                                    <span>{{ $opt['name'] }}@if($opt['extra_price'] > 0) (+{{ number_format($opt['extra_price'], 0, ',', '.') }}đ)@elseif($customGroup['has_extra_price']) (+0đ)@endif</span>@if(!$loop->last) · @endif
                                                @endforeach
                                            </div>
                                        @endforeach

                                        @if(!empty($item['excluded_group_names']))
                                            <div class="custom-opt-excluded">
                                                Không áp dụng: {{ implode(', ', $item['excluded_group_names']) }}
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>

                @if(!empty($section['shared_option_groups']))
                    <div class="category-shared-options" data-category-shared-options="{{ $category->id }}">
                        <div class="shared-title">
                            Tùy chọn &amp; phụ phí áp dụng chung cho {{ $category->name }}
                            @if($section['has_any_option_exceptions'])
                                <span class="shared-note">(trừ món có ghi chú riêng bên trên)</span>
                            @endif
                        </div>
                        @foreach($section['shared_option_groups'] as $group)
                            <div class="shared-row">
                                <span class="shared-group-name">{{ $group['name'] }}:</span>
                                @foreach($group['options'] as $opt)
                                    <span>{{ $opt['name'] }}@if($opt['extra_price'] > 0) (+{{ number_format($opt['extra_price'], 0, ',', '.') }}đ)@elseif($group['has_extra_price']) (+0đ)@endif</span>@if(!$loop->last) · @endif
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @empty
            <div class="menu-empty-search is-visible">
                Hiện chưa có món nào trong thực đơn.
            </div>
        @endforelse

        <footer class="menu-footer">
            Giá đã bao gồm tại quầy · Dữ liệu đồng bộ trực tiếp từ hệ thống thực đơn quán.
        </footer>
    </main>

    <script src="{{ asset('js/drink-quiz.js') }}?v={{ filemtime(public_path('js/drink-quiz.js')) }}"></script>
    <script>
        (function () {
            const searchInput = document.getElementById('menuSearchInput');
            const clearBtn = document.getElementById('menuClearBtn');
            const catButtons = Array.from(document.querySelectorAll('#menuCategoryBar .cat-pill'));
            const sections = Array.from(document.querySelectorAll('.menu-section[data-category-id]'));
            const items = Array.from(document.querySelectorAll('.menu-item[data-product-id]'));
            const visibleCountEl = document.getElementById('menuVisibleCount');
            const emptySearchEl = document.getElementById('menuEmptySearch');

            if (!searchInput || !sections.length) {
                return;
            }

            let selectedCategoryId = '';

            function normalizeText(value) {
                return String(value || '')
                    .toLowerCase()
                    .normalize('NFD')
                    .replace(/[\u0300-\u036f]/g, '')
                    .replace(/đ/g, 'd')
                    .trim();
            }

            function applyFilters() {
                const rawQuery = searchInput.value || '';
                const query = normalizeText(rawQuery);
                let visibleItems = 0;

                if (clearBtn) {
                    clearBtn.classList.toggle('is-hidden', rawQuery.trim() === '');
                }

                items.forEach(function (item) {
                    const catId = item.getAttribute('data-category-id') || '';
                    const haystack = normalizeText(item.getAttribute('data-search') || '');
                    const matchCat = selectedCategoryId === '' || catId === selectedCategoryId;
                    const matchQuery = query === '' || haystack.includes(query);
                    const matched = matchCat && matchQuery;

                    item.classList.toggle('is-filtered-out', !matched);
                    if (matched) {
                        visibleItems++;
                    }
                });

                sections.forEach(function (section) {
                    const visibleInSection = section.querySelectorAll('.menu-item:not(.is-filtered-out)').length;
                    section.classList.toggle('is-filtered-out', visibleInSection === 0);
                });

                if (visibleCountEl) {
                    visibleCountEl.textContent = String(visibleItems);
                }

                if (emptySearchEl) {
                    emptySearchEl.classList.toggle('is-visible', visibleItems === 0);
                }
            }

            catButtons.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    selectedCategoryId = btn.getAttribute('data-category-id') || '';
                    catButtons.forEach(function (b) {
                        b.classList.toggle('active', b === btn);
                    });
                    applyFilters();
                });
            });

            searchInput.addEventListener('input', applyFilters);

            if (clearBtn) {
                clearBtn.addEventListener('click', function () {
                    searchInput.value = '';
                    applyFilters();
                    searchInput.focus();
                });
            }
        })();

        /* ===== Quiz gợi ý món: dùng chung file public/js/drink-quiz.js với trang POS ===== */
        (function () {
            const openBtns = Array.from(document.querySelectorAll('[data-quiz-open]'));
            if (!openBtns.length) {
                return;
            }

            function readProducts() {
                return Array.from(document.querySelectorAll('.menu-item[data-product-id]')).map(function (el) {
                    return {
                        id: el.getAttribute('data-product-id'),
                        el: el,
                        name: el.getAttribute('data-name') || '',
                        description: el.getAttribute('data-desc') || '',
                        category_name: el.getAttribute('data-category-name') || '',
                        price: parseInt(el.getAttribute('data-price') || '0', 10),
                        image_url: el.getAttribute('data-image') || null,
                        available: el.getAttribute('data-out-of-stock') !== '1'
                    };
                });
            }

            function showInMenu(product) {
                const el = product.el;
                const search = document.getElementById('menuSearchInput');
                if (search && search.value) {
                    search.value = '';
                    search.dispatchEvent(new Event('input'));
                }
                const allBtn = document.querySelector('#menuCategoryBar .cat-pill[data-category-id=""]');
                if (allBtn && !allBtn.classList.contains('active')) {
                    allBtn.click();
                }
                el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                el.classList.add('is-quiz-highlight');
                setTimeout(function () { el.classList.remove('is-quiz-highlight'); }, 2600);
            }

            openBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (!window.DrinkQuiz) {
                        return;
                    }
                    window.DrinkQuiz.open({
                        products: readProducts,
                        onPick: showInMenu,
                        pickLabel: 'Xem trên thực đơn →',
                        resultSubtitle: 'Dựa trên các câu trả lời của bạn. Gọi món tại quầy nhé!'
                    });
                });
            });
        })();
    </script>
</body>
</html>


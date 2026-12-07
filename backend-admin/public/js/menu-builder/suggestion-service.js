/**
 * SuggestionService
 * Giao tiếp với REST API /project/suggestions/{dishes,toppings,sizes,options}.
 * Hỗ trợ debounce ~300ms, hủy request cũ bằng AbortController, chuẩn hóa tiếng Việt không dấu,
 * và cung cấp bộ dữ liệu fallback offline cho Size & Tùy chọn Đường/Đá khi mất mạng.
 */
(function (global) {
    'use strict';

    const ns = (global.MenuBuilder = global.MenuBuilder || {});

    function normalizeText(value) {
        if (!value) {
            return '';
        }

        return String(value)
            .replace(/[ĐĐ]/g, 'D')
            .replace(/đ/g, 'd')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .replace(/\s+/g, ' ')
            .trim();
    }

    function formatCurrency(amount) {
        const num = Math.max(0, Number.parseInt(amount, 10) || 0);
        return `${num.toLocaleString('vi-VN')} đ`;
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function debounce(fn, waitMs) {
        let timer = null;
        return function debounced(...args) {
            const ctx = this;
            if (timer) {
                clearTimeout(timer);
            }
            timer = setTimeout(() => fn.apply(ctx, args), waitMs);
        };
    }

    function inferCategoryGroup(categoryName = '', dishName = '') {
        const probe = normalizeText(categoryName) || normalizeText(dishName);
        if (!probe) {
            return 'drink';
        }

        const foodKeywords = ['mon an', 'do an', 'com', 'pho', 'bun', 'mi y', 'mi cay', 'xoi', 'banh mi', 'an vat', 'ga ran', 'pizza', 'burger', 'salad'];
        if (foodKeywords.some((kw) => probe.includes(kw))) {
            return 'food';
        }

        const bakeryKeywords = ['banh ngot', 'banh kem', 'banh bong lan', 'tiramisu', 'croissant', 'mousse', 'su kem', 'pastry', 'cake', 'banh'];
        if (bakeryKeywords.some((kw) => probe.includes(kw))) {
            return 'bakery';
        }

        return 'drink';
    }

    function getOfflineSizeSuggestions(categoryName = '', dishName = '', search = '') {
        const group = inferCategoryGroup(categoryName, dishName);
        const presets = {
            drink: [
                { name: 'Size S', extraPrice: 0, reason: 'Phổ biến với Đồ uống (offline)', popularity: 82, sizeRank: 1, source: 'offline' },
                { name: 'Size M', extraPrice: 5000, reason: 'Phổ biến với Đồ uống (offline)', popularity: 98, sizeRank: 2, source: 'offline' },
                { name: 'Size L', extraPrice: 10000, reason: 'Phổ biến với Đồ uống (offline)', popularity: 95, sizeRank: 3, source: 'offline' },
            ],
            bakery: [
                { name: 'Miếng', extraPrice: 0, reason: 'Phổ biến với Bánh ngọt (offline)', popularity: 96, sizeRank: 1, source: 'offline' },
                { name: 'Hộp 4 miếng', extraPrice: 90000, reason: 'Phổ biến với Bánh ngọt (offline)', popularity: 85, sizeRank: 2, source: 'offline' },
                { name: 'Nguyên cái', extraPrice: 180000, reason: 'Phổ biến với Bánh ngọt (offline)', popularity: 90, sizeRank: 3, source: 'offline' },
            ],
            food: [
                { name: 'Phần thường', extraPrice: 0, reason: 'Phổ biến với Món ăn (offline)', popularity: 95, sizeRank: 1, source: 'offline' },
                { name: 'Phần lớn', extraPrice: 15000, reason: 'Phổ biến với Món ăn (offline)', popularity: 90, sizeRank: 2, source: 'offline' },
                { name: 'Thêm trứng', extraPrice: 8000, reason: 'Phổ biến với Món ăn (offline)', popularity: 86, sizeRank: 3, source: 'offline' },
                { name: 'Thêm thịt', extraPrice: 18000, reason: 'Phổ biến với Món ăn (offline)', popularity: 88, sizeRank: 4, source: 'offline' },
            ],
        };

        let list = presets[group] || presets.drink;
        const normQ = normalizeText(search);
        if (normQ) {
            list = list.filter((s) => normalizeText(s.name).includes(normQ));
        }

        return {
            data: list,
            meta: {
                category: categoryName,
                categoryGroup: group,
                averageStep: group === 'drink' ? 5000 : 0,
                hasHistoricalPricing: false,
                offlineFallback: true,
            },
        };
    }

    function getOfflineOptionSuggestions(categoryName = '', dishName = '') {
        const group = inferCategoryGroup(categoryName, dishName);
        const isDrink = group === 'drink';
        const reason = group === 'bakery'
            ? 'Bánh ngọt thường bán nguyên bản, tự động tắt tùy chọn Đường & Đá.'
            : (group === 'food'
                ? 'Món ăn thường không dùng mức Đường & Đá, tự động tắt.'
                : 'Đồ uống thường cho phép khách chọn Mức đường & Mức đá.');

        return {
            sugarIce: isDrink,
            reason,
            category: categoryName,
            categoryGroup: group,
            levels: [
                { name: '100% đường', shortLabel: '100%', isDefault: true },
                { name: '70% đường', shortLabel: '70%', isDefault: false },
                { name: '50% đường', shortLabel: '50%', isDefault: false },
                { name: '0% đường', shortLabel: '0%', isDefault: false },
            ],
            iceLevels: [
                { name: 'Có đá', shortLabel: 'Có đá', isDefault: true },
                { name: 'Ít đá', shortLabel: 'Ít đá', isDefault: false },
                { name: 'Không đá', shortLabel: 'Không đá', isDefault: false },
                { name: 'Đá riêng', shortLabel: 'Đá riêng', isDefault: false },
            ],
            offlineFallback: true,
        };
    }

    class SuggestionService {
        constructor(config = {}) {
            this.dishesEndpoint = config.dishesEndpoint || '/project/suggestions/dishes';
            this.toppingsEndpoint = config.toppingsEndpoint || '/project/suggestions/toppings';
            this.sizesEndpoint = config.sizesEndpoint || '/project/suggestions/sizes';
            this.optionsEndpoint = config.optionsEndpoint || '/project/suggestions/options';
        }

        async fetchDishes(query, signal) {
            const url = new URL(this.dishesEndpoint, window.location.origin);
            if (query && String(query).trim() !== '') {
                url.searchParams.set('q', String(query).trim());
            }

            const response = await fetch(url.toString(), {
                method: 'GET',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal,
            });

            if (!response.ok) {
                throw new Error(`Không thể tải gợi ý món (HTTP ${response.status}).`);
            }

            return response.json();
        }

        async fetchToppings({ dish = '', category = '', search = '', exclude = [] } = {}, signal) {
            const url = new URL(this.toppingsEndpoint, window.location.origin);
            if (dish && String(dish).trim() !== '') {
                url.searchParams.set('dish', String(dish).trim());
            }
            if (category && String(category).trim() !== '') {
                url.searchParams.set('category', String(category).trim());
            }
            if (search && String(search).trim() !== '') {
                url.searchParams.set('q', String(search).trim());
            }
            if (Array.isArray(exclude) && exclude.length > 0) {
                url.searchParams.set('exclude', exclude.join(','));
            }

            const response = await fetch(url.toString(), {
                method: 'GET',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal,
            });

            if (!response.ok) {
                throw new Error(`Không thể tải gợi ý topping (HTTP ${response.status}).`);
            }

            return response.json();
        }

        async fetchSizes({ category = '', dish = '', search = '' } = {}, signal) {
            const url = new URL(this.sizesEndpoint, window.location.origin);
            if (category && String(category).trim() !== '') {
                url.searchParams.set('category', String(category).trim());
            }
            if (dish && String(dish).trim() !== '') {
                url.searchParams.set('dish', String(dish).trim());
            }
            if (search && String(search).trim() !== '') {
                url.searchParams.set('q', String(search).trim());
            }

            const response = await fetch(url.toString(), {
                method: 'GET',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal,
            });

            if (!response.ok) {
                throw new Error(`Không thể tải gợi ý size (HTTP ${response.status}).`);
            }

            return response.json();
        }

        async fetchOptions({ category = '', dish = '' } = {}, signal) {
            const url = new URL(this.optionsEndpoint, window.location.origin);
            if (category && String(category).trim() !== '') {
                url.searchParams.set('category', String(category).trim());
            }
            if (dish && String(dish).trim() !== '') {
                url.searchParams.set('dish', String(dish).trim());
            }

            const response = await fetch(url.toString(), {
                method: 'GET',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal,
            });

            if (!response.ok) {
                throw new Error(`Không thể tải gợi ý tùy chọn Đường & Đá (HTTP ${response.status}).`);
            }

            return response.json();
        }
    }

    ns.normalizeText = normalizeText;
    ns.formatCurrency = formatCurrency;
    ns.escapeHtml = escapeHtml;
    ns.debounce = debounce;
    ns.inferCategoryGroup = inferCategoryGroup;
    ns.getOfflineSizeSuggestions = getOfflineSizeSuggestions;
    ns.getOfflineOptionSuggestions = getOfflineOptionSuggestions;
    ns.SuggestionService = SuggestionService;
})(window);

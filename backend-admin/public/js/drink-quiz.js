/**
 * Quiz gợi ý món (dùng chung cho trang POS và trang /menu).
 *
 * Chạy hoàn toàn trên trình duyệt, chấm điểm dựa vào dữ liệu có sẵn của món:
 * tên danh mục, tên món, mô tả và giá — không cần thay đổi database.
 *
 * Lưu ý: bộ câu hỏi & thuật toán chấm điểm được giữ đồng bộ với
 * mobile-app/src/utils/drinkQuiz.js (bản dành cho App khách hàng).
 *
 * Cách dùng:
 *   DrinkQuiz.open({
 *     products: [{ id, name, description, category_name, price, available, image_url }],
 *     onPick: function (product) { ... },   // khi bấm nút trên thẻ kết quả
 *     pickLabel: 'Thêm vào đơn',
 *     subtitle: '...'
 *   });
 */
(function (global) {
    'use strict';

    /* ================== ENGINE ================== */

    var CAKE_CAT = ['bánh'];
    var COFFEE_KW = ['cà phê', 'espresso', 'cold brew', 'americano', 'latte', 'robusta', 'arabica'];

    // Mỗi lựa chọn: cats = từ khóa tên danh mục, kw = từ khóa tên/mô tả,
    // onlyCats/excludeCats = lọc mạnh theo danh mục, excludeNameWords = loại nguyên từ có dấu theo tên món,
    // price = [min, max] ngân sách.
    var QUESTIONS = [
        {
            key: 'type',
            q: 'Bạn đang thèm loại nào nhất?',
            options: [
                { icon: '☕', label: 'Cà phê', hint: 'Tỉnh táo, đậm vị', reason: 'Hợp gu cà phê', cats: ['cà phê'], kw: COFFEE_KW, excludeCats: CAKE_CAT },
                { icon: '🍑', label: 'Trà trái cây', hint: 'Thanh mát, nhẹ nhàng', reason: 'Trà thanh mát', cats: ['trà trái cây'], kw: [], excludeCats: CAKE_CAT.concat(['trà sữa']) },
                { icon: '🧋', label: 'Trà sữa / sữa', hint: 'Béo ngậy, dễ uống', reason: 'Béo ngậy êm dịu', cats: ['trà sữa', 'matcha'], kw: ['sữa', 'béo', 'kem'], excludeCats: CAKE_CAT },
                { icon: '🥤', label: 'Sinh tố / nước ép', hint: 'Trái cây tươi', reason: 'Trái cây tươi', cats: ['sinh tố', 'nước ép'], kw: ['tươi', 'vitamin'], excludeCats: CAKE_CAT },
                { icon: '🍰', label: 'Bánh ngọt', hint: 'Ăn nhẹ kèm đồ uống', reason: 'Món bánh', cats: CAKE_CAT, kw: [], onlyCats: CAKE_CAT },
                { icon: '🎲', label: 'Gì cũng được', hint: 'Để quán chọn giúp', reason: null, cats: [], kw: [] }
            ]
        },
        {
            key: 'taste',
            q: 'Khẩu vị bạn thích?',
            options: [
                { icon: '🖤', label: 'Đậm đà, hơi đắng', reason: 'Vị đậm đà', kw: ['đậm', 'đắng', 'robusta', 'espresso', 'socola đen', 'nguyên chất', 'rang'] },
                { icon: '🍯', label: 'Ngọt ngào', reason: 'Ngọt ngào', kw: ['ngọt lịm', 'caramel', 'đường đen', 'socola', 'mật ong', 'sữa đặc', 'oreo', 'pudding', 'ngọt'] },
                { icon: '🍋', label: 'Chua ngọt thanh', reason: 'Chua ngọt thanh', kw: ['chua', 'thanh', 'chanh', 'cam', 'dâu', 'việt quất', 'ổi', 'dứa'] },
                { icon: '🧂', label: 'Mặn béo lạ miệng', reason: 'Lạ miệng', kw: ['muối', 'mặn', 'trứng', 'cheese', 'phô mai', 'macchiato', 'cốt dừa', 'ớt'] }
            ]
        },
        {
            key: 'temp',
            q: 'Bạn muốn dùng kiểu nào?',
            skipForCake: true,
            options: [
                { icon: '🧊', label: 'Mát lạnh với đá', reason: 'Mát lạnh', kw: ['đá', 'lạnh', 'mát', 'ủ lạnh'], excludeNameWords: ['nóng'] },
                { icon: '🍨', label: 'Đá xay mịn', reason: 'Đá xay mát lạnh', cats: ['đá xay'], kw: ['đá xay', 'xay', 'tuyết', 'kem tươi'], excludeNameWords: ['nóng'] },
                { icon: '🔥', label: 'Nóng ấm', reason: 'Dùng nóng', kw: ['nóng', 'nướng', 'trứng'], excludeNameWords: ['đá', 'đá xay', 'lạnh'] },
                { icon: '👌', label: 'Sao cũng được', reason: null, kw: [] }
            ]
        },
        {
            key: 'mood',
            q: 'Hôm nay bạn cần gì nhất?',
            options: [
                { icon: '⚡', label: 'Tỉnh táo làm việc', reason: 'Giúp tỉnh táo', kw: COFFEE_KW.concat(['matcha', 'hồng trà', 'trà đen']) },
                { icon: '🌊', label: 'Giải nhiệt', reason: 'Giải nhiệt', kw: ['giải nhiệt', 'giải khát', 'sảng khoái', 'mát', 'lạnh', 'bạc hà', 'dưa'] },
                { icon: '🥗', label: 'Healthy, ít ngọt', reason: 'Healthy', kw: ['vitamin', 'thanh lọc', 'dinh dưỡng', 'oxy hóa', 'nguyên chất', 'ít ngọt', 'tự nhiên', 'cần tây'] },
                { icon: '🎁', label: 'Thưởng cho bản thân', reason: 'Xứng đáng tự thưởng', kw: ['kem', 'socola', 'caramel', 'béo', 'pudding', 'oreo', 'trân châu', 'mascarpone'] }
            ]
        },
        {
            key: 'budget',
            q: 'Ngân sách cho món này?',
            options: [
                { icon: '💵', label: 'Dưới 36.000đ', reason: 'Vừa túi tiền', price: [0, 36000] },
                { icon: '💳', label: '36.000đ – 45.000đ', reason: 'Đúng ngân sách', price: [36000, 45000] },
                { icon: '💎', label: 'Trên 45.000đ cũng được', reason: null, price: [0, Infinity] },
                { icon: '🤷', label: 'Không quan trọng', reason: null, price: null }
            ]
        }
    ];

    function lower(value) {
        return String(value || '').normalize('NFC').toLowerCase();
    }

    function escapeRegex(value) {
        return value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }

    function matchWholeWord(text, word) {
        var normalizedText = lower(text);
        var normalizedWord = lower(word).trim();
        if (!normalizedWord) {
            return false;
        }
        var pattern = '(^|[^\\p{L}\\p{N}])' + escapeRegex(normalizedWord).replace(/\s+/g, '\\s+') + '(?=$|[^\\p{L}\\p{N}])';
        return new RegExp(pattern, 'u').test(normalizedText);
    }

    function matchAnyWholeWord(text, words) {
        return (words || []).some(function (w) { return matchWholeWord(text, w); });
    }

    function matchAny(haystack, keywords) {
        return (keywords || []).some(function (k) { return haystack.indexOf(lower(k)) !== -1; });
    }

    function countHits(haystack, keywords) {
        return (keywords || []).reduce(function (n, k) { return n + (haystack.indexOf(lower(k)) !== -1 ? 1 : 0); }, 0);
    }

    function isCake(product) {
        return matchAny(lower(product.category_name), CAKE_CAT);
    }

    function scoreProduct(product, answers) {
        var cat = lower(product.category_name);
        var text = lower((product.name || '') + ' ' + (product.description || ''));
        var price = Number(product.price || 0);
        var score = 0;
        var reasons = [];

        answers.forEach(function (opt) {
            if (!opt) {
                return;
            }
            if (opt.onlyCats && !matchAny(cat, opt.onlyCats)) {
                score -= 100;
                return;
            }
            if (opt.excludeCats && matchAny(cat, opt.excludeCats)) {
                score -= 100;
                return;
            }
            if (opt.excludeNameWords && matchAnyWholeWord(product.name, opt.excludeNameWords)) {
                score -= 100;
                return;
            }

            var gained = 0;
            if (opt.cats && opt.cats.length && matchAny(cat, opt.cats)) {
                gained += 6;
            }
            if (opt.kw && opt.kw.length) {
                gained += Math.min(countHits(text, opt.kw), 3) * 1.5;
            }
            if (opt.price) {
                var min = opt.price[0];
                var max = opt.price[1];
                if (price >= min && price <= max) {
                    gained += max === Infinity ? 0 : 2;
                } else {
                    var gap = price > max ? price - max : min - price;
                    score -= 2 + gap / 3000;
                }
            }

            score += gained;
            if (gained > 0 && opt.reason && reasons.indexOf(opt.reason) === -1) {
                reasons.push(opt.reason);
            }
        });

        return { score: score, reasons: reasons };
    }

    /**
     * @returns {{ results: Array<{product, score, reasons}>, pairing: object|null }}
     */
    function recommend(products, answers, limit) {
        var available = (products || []).filter(function (p) { return p && p.available !== false && p.status !== 'out_of_stock'; });
        var ranked = available
            .map(function (p) {
                var r = scoreProduct(p, answers);
                // cộng nhiễu rất nhỏ để các món bằng điểm được xáo trộn tự nhiên
                return { product: p, score: r.score + Math.random() * 0.3, reasons: r.reasons.slice(0, 4) };
            })
            .filter(function (e) { return e.score > -50; })
            .sort(function (a, b) { return b.score - a.score; });

        var results = ranked.slice(0, limit || 3);
        var pairing = null;

        if (results.length && !isCake(results[0].product)) {
            var shownIds = results.map(function (e) { return String(e.product.id); });
            var tasteKw = answers[1] && answers[1].kw ? answers[1].kw : [];
            var cakes = available.filter(function (p) {
                return isCake(p) && shownIds.indexOf(String(p.id)) === -1;
            });
            cakes.sort(function (a, b) {
                var ta = lower(a.name + ' ' + (a.description || ''));
                var tb = lower(b.name + ' ' + (b.description || ''));
                return (countHits(tb, tasteKw) - countHits(ta, tasteKw)) || (Math.random() - 0.5);
            });
            pairing = cakes[0] || null;
        }

        return { results: results, pairing: pairing };
    }

    /* ================== UI (web) ================== */

    var CSS = '' +
        '.dq-overlay{position:fixed;inset:0;z-index:2000;background:rgba(30,20,14,.55);display:flex;align-items:center;justify-content:center;padding:14px}' +
        '.dq-overlay[hidden]{display:none}' +
        '.dq-dialog{position:relative;width:100%;max-width:580px;max-height:calc(100vh - 28px);overflow-y:auto;background:var(--coffee-card,#fff);color:var(--coffee-text,#1e1b18);border:1px solid var(--coffee-border,#dfd3c3);border-radius:16px;padding:22px 22px 18px;box-shadow:0 18px 50px rgba(0,0,0,.3);font-family:inherit;line-height:1.45}' +
        '.dq-close{position:absolute;top:8px;right:12px;border:none;background:transparent;font-size:28px;line-height:1;color:inherit;opacity:.6;cursor:pointer}' +
        '.dq-title{margin:0 0 4px;font-size:20px;font-weight:800}' +
        '.dq-sub{margin:0 0 12px;font-size:13px;opacity:.75}' +
        '.dq-progress{height:6px;background:rgba(200,125,85,.15);border-radius:999px;overflow:hidden;margin-bottom:16px}' +
        '.dq-progress span{display:block;height:100%;width:0;background:var(--coffee-accent,#b86b43);transition:width .25s ease}' +
        '.dq-question{margin:0 0 12px;font-size:16.5px;font-weight:700}' +
        '.dq-options{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}' +
        '.dq-option{text-align:left;padding:11px 12px;border:1.5px solid var(--coffee-border,#dfd3c3);border-radius:11px;background:transparent;color:inherit;cursor:pointer;font-size:14px;transition:border-color .15s,background .15s}' +
        '.dq-option:hover,.dq-option.is-selected{border-color:var(--coffee-accent,#b86b43);background:rgba(200,125,85,.12)}' +
        '.dq-option-icon{display:block;font-size:20px;margin-bottom:2px}' +
        '.dq-option-hint{display:block;font-size:11.5px;opacity:.7;margin-top:2px}' +
        '.dq-foot{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:16px}' +
        '.dq-step{font-size:12.5px;opacity:.7}' +
        '.dq-btn{border:1px solid var(--coffee-border,#cbbba7);background:transparent;color:inherit;border-radius:999px;padding:7px 14px;font-size:13px;cursor:pointer}' +
        '.dq-btn[disabled]{opacity:.4;cursor:default}' +
        '.dq-btn-primary{border:none;background:var(--coffee-accent,#b86b43);color:#fff;font-weight:700;padding:9px 16px}' +
        '.dq-results{display:flex;flex-direction:column;gap:10px}' +
        '.dq-result{display:flex;gap:11px;padding:10px;border:1px solid var(--coffee-border,#dfd3c3);border-radius:12px}' +
        '.dq-result.is-top{border:2px solid var(--coffee-accent,#b86b43);background:rgba(200,125,85,.08)}' +
        '.dq-thumb{flex:0 0 64px;width:64px;height:64px;border-radius:9px;object-fit:cover;background:rgba(200,125,85,.12)}' +
        '.dq-body{flex:1 1 auto;min-width:0}' +
        '.dq-rank{font-size:11px;font-weight:800;color:var(--coffee-accent,#b86b43);text-transform:uppercase;letter-spacing:.4px}' +
        '.dq-top{display:flex;justify-content:space-between;gap:8px;align-items:baseline}' +
        '.dq-name{margin:0;font-size:15px;font-weight:700;color:inherit}' +
        '.dq-price{font-weight:800;color:var(--coffee-accent,#b86b43);white-space:nowrap}' +
        '.dq-desc{margin:3px 0 0;font-size:12.3px;opacity:.75}' +
        '.dq-reasons{margin-top:5px;display:flex;flex-wrap:wrap;gap:4px}' +
        '.dq-reason{font-size:11px;padding:2px 8px;border-radius:999px;background:rgba(200,125,85,.14);border:1px solid var(--coffee-border,#dfd3c3)}' +
        '.dq-pick{margin-top:7px;border:none;border-radius:999px;padding:5px 12px;font-size:12.5px;font-weight:700;background:var(--coffee-accent,#b86b43);color:#fff;cursor:pointer}' +
        '.dq-pairing{padding:9px 12px;border-radius:10px;background:rgba(200,125,85,.12);font-size:13px;display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap}' +
        '.dq-empty{padding:16px;text-align:center;opacity:.75}' +
        '@media (max-width:600px){.dq-options{grid-template-columns:1fr}}' +
        '@media print{.dq-overlay{display:none!important}}';

    var els = null;
    var state = { step: 0, answers: [], config: null };

    function formatPrice(value) {
        return Number(value || 0).toLocaleString('vi-VN') + 'đ';
    }

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (text != null) {
            node.textContent = text;
        }
        return node;
    }

    function ensureDom() {
        if (els) {
            return;
        }
        var style = el('style');
        style.textContent = CSS;
        document.head.appendChild(style);

        var overlay = el('div', 'dq-overlay');
        overlay.hidden = true;
        var dialog = el('div', 'dq-dialog');
        dialog.setAttribute('role', 'dialog');
        dialog.setAttribute('aria-modal', 'true');

        var close = el('button', 'dq-close', '×');
        close.type = 'button';
        close.setAttribute('aria-label', 'Đóng');
        var title = el('h2', 'dq-title');
        var sub = el('p', 'dq-sub');
        var progress = el('div', 'dq-progress');
        var bar = el('span');
        progress.appendChild(bar);
        var body = el('div');
        var foot = el('div', 'dq-foot');
        var back = el('button', 'dq-btn', '← Quay lại');
        back.type = 'button';
        var step = el('span', 'dq-step');
        foot.appendChild(back);
        foot.appendChild(step);

        [close, title, sub, progress, body, foot].forEach(function (n) { dialog.appendChild(n); });
        overlay.appendChild(dialog);
        document.body.appendChild(overlay);

        close.addEventListener('click', closeQuiz);
        back.addEventListener('click', goBack);
        overlay.addEventListener('click', function (e) {
            if (e.target === overlay) {
                closeQuiz();
            }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !overlay.hidden) {
                closeQuiz();
            }
        });

        els = { overlay: overlay, title: title, sub: sub, bar: bar, body: body, back: back, step: step };
    }

    function isCakeFlow() {
        return !!(state.answers[0] && state.answers[0].onlyCats);
    }

    function openQuiz(config) {
        ensureDom();
        state = { step: 0, answers: [], config: config || {} };
        els.overlay.hidden = false;
        document.body.style.overflow = 'hidden';
        renderQuestion();
    }

    function closeQuiz() {
        if (!els) {
            return;
        }
        els.overlay.hidden = true;
        document.body.style.overflow = '';
    }

    function renderQuestion() {
        var item = QUESTIONS[state.step];
        els.title.textContent = state.config.title || 'Hôm nay uống gì?';
        els.sub.textContent = state.config.subtitle || 'Chọn đáp án gần với bạn nhất, không có đúng hay sai 😉';
        els.bar.style.width = ((state.step / QUESTIONS.length) * 100) + '%';
        els.step.textContent = 'Câu ' + (state.step + 1) + ' / ' + QUESTIONS.length;
        els.back.disabled = state.step === 0;
        els.back.textContent = '← Quay lại';

        els.body.innerHTML = '';
        els.body.appendChild(el('p', 'dq-question', item.q));

        var grid = el('div', 'dq-options');
        item.options.forEach(function (opt) {
            var btn = el('button', 'dq-option' + (state.answers[state.step] === opt ? ' is-selected' : ''));
            btn.type = 'button';
            btn.appendChild(el('span', 'dq-option-icon', opt.icon));
            btn.appendChild(document.createTextNode(opt.label));
            if (opt.hint) {
                btn.appendChild(el('span', 'dq-option-hint', opt.hint));
            }
            btn.addEventListener('click', function () {
                state.answers[state.step] = opt;
                if (state.step === 0 && opt.onlyCats) {
                    state.answers[2] = null;
                }
                goNext();
            });
            grid.appendChild(btn);
        });
        els.body.appendChild(grid);
    }

    function goNext() {
        state.step++;
        if (QUESTIONS[state.step] && QUESTIONS[state.step].skipForCake && isCakeFlow()) {
            state.step++;
        }
        if (state.step >= QUESTIONS.length) {
            renderResults();
        } else {
            renderQuestion();
        }
    }

    function goBack() {
        if (state.step >= QUESTIONS.length) {
            state.step = QUESTIONS.length - 1;
        } else if (state.step > 0) {
            state.step--;
            if (QUESTIONS[state.step].skipForCake && isCakeFlow()) {
                state.step--;
            }
        }
        renderQuestion();
    }

    function pick(product) {
        closeQuiz();
        if (typeof state.config.onPick === 'function') {
            state.config.onPick(product);
        }
    }

    function buildCard(entry, rankLabel, isTop) {
        var p = entry.product;
        var card = el('div', 'dq-result' + (isTop ? ' is-top' : ''));
        if (p.image_url) {
            var img = el('img', 'dq-thumb');
            img.src = p.image_url;
            img.alt = p.name;
            card.appendChild(img);
        }
        var b = el('div', 'dq-body');
        b.appendChild(el('div', 'dq-rank', rankLabel));
        var top = el('div', 'dq-top');
        top.appendChild(el('h3', 'dq-name', p.name));
        top.appendChild(el('span', 'dq-price', formatPrice(p.price)));
        b.appendChild(top);
        if (p.description) {
            b.appendChild(el('p', 'dq-desc', p.description));
        }
        if (entry.reasons.length) {
            var wrap = el('div', 'dq-reasons');
            entry.reasons.forEach(function (r) { wrap.appendChild(el('span', 'dq-reason', '✓ ' + r)); });
            b.appendChild(wrap);
        }
        if (typeof state.config.onPick === 'function') {
            var btn = el('button', 'dq-pick', state.config.pickLabel || 'Chọn món này');
            btn.type = 'button';
            btn.addEventListener('click', function () { pick(p); });
            b.appendChild(btn);
        }
        card.appendChild(b);
        return card;
    }

    function renderResults() {
        var products = typeof state.config.products === 'function' ? state.config.products() : state.config.products;
        var rec = recommend(products, state.answers, 3);

        els.title.textContent = 'Món dành cho bạn ✨';
        els.sub.textContent = state.config.resultSubtitle || 'Dựa trên các câu trả lời của bạn.';
        els.bar.style.width = '100%';
        els.step.textContent = '';
        els.back.disabled = false;
        els.back.textContent = '← Sửa câu trả lời';
        els.body.innerHTML = '';

        if (!rec.results.length) {
            els.body.appendChild(el('div', 'dq-empty', 'Hiện chưa có món phù hợp đang phục vụ. Thử đổi câu trả lời nhé!'));
        } else {
            var list = el('div', 'dq-results');
            rec.results.forEach(function (entry, i) {
                list.appendChild(buildCard(entry, i === 0 ? '🏆 Hợp nhất với bạn' : 'Lựa chọn #' + (i + 1), i === 0));
            });
            if (rec.pairing) {
                var pair = el('div', 'dq-pairing');
                pair.appendChild(el('span', null, '🍰 Dùng kèm: ' + rec.pairing.name + ' (' + formatPrice(rec.pairing.price) + ')'));
                if (typeof state.config.onPick === 'function') {
                    var pb = el('button', 'dq-pick', state.config.pickLabel || 'Chọn món này');
                    pb.type = 'button';
                    pb.style.marginTop = '0';
                    pb.addEventListener('click', function () { pick(rec.pairing); });
                    pair.appendChild(pb);
                }
                list.appendChild(pair);
            }
            els.body.appendChild(list);
        }

        var again = el('div', 'dq-foot');
        var restart = el('button', 'dq-btn dq-btn-primary', '🔁 Làm lại quiz');
        restart.type = 'button';
        restart.addEventListener('click', function () { openQuiz(state.config); });
        again.appendChild(restart);
        els.body.appendChild(again);
    }

    global.DrinkQuiz = {
        QUESTIONS: QUESTIONS,
        recommend: recommend,
        open: openQuiz,
        close: closeQuiz
    };
})(window);

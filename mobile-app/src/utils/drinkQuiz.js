/**
 * Quiz gợi ý món cho App khách hàng.
*
 * Chấm điểm dựa vào dữ liệu có sẵn của món (tên danh mục, tên, mô tả, giá).
 * Bộ câu hỏi & thuật toán được giữ đồng bộ với bản web:
 * backend-admin/public/js/drink-quiz.js (trang POS và /menu).
*
 * Sản phẩm truyền vào: { id, name, description, category_name, price, available }
 */
const CAKE_CAT = ['bánh'];
const COFFEE_KW = ['cà phê', 'espresso', 'cold brew', 'americano', 'latte', 'robusta', 'arabica'];

// Mỗi lựa chọn: cats = từ khóa tên danh mục, kw = từ khóa tên/mô tả,
// onlyCats/excludeCats = lọc mạnh theo danh mục, excludeNameWords = loại nguyên từ có dấu theo tên món,
// price = [min, max] ngân sách.
export const QUESTIONS = [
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
  let normalizedText = lower(text);
  let normalizedWord = lower(word).trim();
  if (!normalizedWord) {
    return false;
  }
  let pattern = '(^|[^\\p{L}\\p{N}])' + escapeRegex(normalizedWord).replace(/\s+/g, '\\s+') + '(?=$|[^\\p{L}\\p{N}])';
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
  let cat = lower(product.category_name);
  let text = lower((product.name || '') + ' ' + (product.description || ''));
  let price = Number(product.price || 0);
  let score = 0;
  let reasons = [];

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

    let gained = 0;
    if (opt.cats && opt.cats.length && matchAny(cat, opt.cats)) {
      gained += 6;
    }
    if (opt.kw && opt.kw.length) {
      gained += Math.min(countHits(text, opt.kw), 3) * 1.5;
    }
    if (opt.price) {
      let min = opt.price[0];
      let max = opt.price[1];
      if (price >= min && price <= max) {
        gained += max === Infinity ? 0 : 2;
      } else {
        let gap = price > max ? price - max : min - price;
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
export function recommend(products, answers, limit) {
  let available = (products || []).filter(function (p) { return p && p.available !== false && p.status !== 'out_of_stock'; });
  let ranked = available
    .map(function (p) {
      let r = scoreProduct(p, answers);
      // cộng nhiễu rất nhỏ để các món bằng điểm được xáo trộn tự nhiên
      return { product: p, score: r.score + Math.random() * 0.3, reasons: r.reasons.slice(0, 4) };
    })
    .filter(function (e) { return e.score > -50; })
    .sort(function (a, b) { return b.score - a.score; });

  let results = ranked.slice(0, limit || 3);
  let pairing = null;

  if (results.length && !isCake(results[0].product)) {
    let shownIds = results.map(function (e) { return String(e.product.id); });
    let tasteKw = answers[1] && answers[1].kw ? answers[1].kw : [];
    let cakes = available.filter(function (p) {
      return isCake(p) && shownIds.indexOf(String(p.id)) === -1;
    });
    cakes.sort(function (a, b) {
      let ta = lower(a.name + ' ' + (a.description || ''));
      let tb = lower(b.name + ' ' + (b.description || ''));
      return (countHits(tb, tasteKw) - countHits(ta, tasteKw)) || (Math.random() - 0.5);
    });
    pairing = cakes[0] || null;
  }

  return { results: results, pairing: pairing };
}

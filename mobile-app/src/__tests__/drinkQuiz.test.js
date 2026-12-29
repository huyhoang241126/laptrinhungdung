import { QUESTIONS, recommend } from '../utils/drinkQuiz';

const products = [
  { id: 1, name: 'Cà phê đen đá', category_name: 'Cà phê', price: 25000, status: 'available', description: 'Cà phê phin Robusta đậm vị, dùng lạnh cùng đá viên.' },
  { id: 2, name: 'Espresso nóng', category_name: 'Cà phê', price: 30000, status: 'available', description: 'Chiết xuất nguyên chất, rang vừa.' },
  { id: 3, name: 'Trà chanh dây mật ong', category_name: 'Trà trái cây', price: 35000, status: 'available', description: 'Chanh dây tươi, mật ong giải nhiệt.' },
  { id: 4, name: 'Trà sữa Thái đỏ', category_name: 'Trà sữa', price: 35000, status: 'available', description: 'Trà Thái mát lạnh sảng khoái.' },
  { id: 5, name: 'Bánh Tiramisu cacao', category_name: 'Bánh ngọt', price: 39000, status: 'available', description: 'Kem mascarpone béo nhẹ.' },
  { id: 6, name: 'Cà phê muối Huế', category_name: 'Cà phê', price: 39000, status: 'out_of_stock', description: 'Kem muối mặn béo.' },
];

const opt = (qIndex, label) => QUESTIONS[qIndex].options.find((o) => o.label.startsWith(label));

describe('drinkQuiz.recommend', () => {
  it('gợi ý cà phê đậm, rẻ khi chọn cà phê + đậm đà + dưới 36k', () => {
    const answers = [opt(0, 'Cà phê'), opt(1, 'Đậm đà'), opt(2, 'Nóng'), opt(3, 'Tỉnh táo'), opt(4, 'Dưới')];
    const { results, pairing } = recommend(products, answers, 3);
    expect(['Cà phê đen đá', 'Espresso nóng']).toContain(results[0].product.name);
    expect(results.every((r) => r.product.category_name !== 'Bánh ngọt')).toBe(true);
    expect(pairing?.name).toBe('Bánh Tiramisu cacao');
  });

  it('không bao giờ gợi ý món hết hàng', () => {
    const answers = [opt(0, 'Gì cũng'), opt(1, 'Mặn béo'), opt(2, 'Sao cũng'), opt(3, 'Thưởng'), opt(4, 'Không quan')];
    const { results } = recommend(products, answers, 10);
    expect(results.find((r) => r.product.id === 6)).toBeUndefined();
  });

  it('chọn bánh ngọt thì chỉ trả về bánh và không gợi ý món kèm', () => {
    const answers = [opt(0, 'Bánh'), opt(1, 'Ngọt'), null, opt(3, 'Thưởng'), opt(4, 'Không quan')];
    const { results, pairing } = recommend(products, answers, 3);
    expect(results.map((r) => r.product.id)).toEqual([5]);
    expect(pairing).toBeNull();
  });

  it('trà trái cây không lẫn trà sữa', () => {
    const answers = [opt(0, 'Trà trái'), opt(1, 'Chua'), opt(2, 'Mát'), opt(3, 'Giải nhiệt'), opt(4, 'Không quan')];
    const { results } = recommend(products, answers, 3);
    expect(results[0].product.name).toBe('Trà chanh dây mật ong');
    expect(results.find((r) => r.product.category_name === 'Trà sữa')).toBeUndefined();
  });

  it('chọn Mát lạnh với đá hoặc Đá xay mịn sẽ loại món tên ghi "nóng" (tình huống tái hiện Espresso nóng)', () => {
    const coffeeMenu = [
      { id: 1, name: 'Cà phê đen đá', category_name: 'Cà phê', price: 25000, status: 'available', description: 'Cà phê phin Robusta rang mộc đậm vị, thơm nồng hậu ngọt, dùng lạnh cùng đá viên.' },
      { id: 2, name: 'Espresso nóng', category_name: 'Cà phê', price: 30000, status: 'available', description: 'Chiết xuất nguyên chất từ hạt Arabica và Robusta rang vừa với lớp crema dày.' },
      { id: 3, name: 'Americano đá', category_name: 'Cà phê', price: 35000, status: 'available', description: 'Espresso pha cùng nước lọc tinh khiết và đá viên, hậu vị thanh dịu ít đắng.' },
      { id: 4, name: 'Cà phê trứng Hà Nội', category_name: 'Cà phê', price: 35000, status: 'available', description: 'Cà phê đen nóng thơm nồng phủ lớp kem trứng đánh bông mịn béo ngậy.' },
      { id: 5, name: 'Cà phê cốt dừa đá xay', category_name: 'Matcha & Đá xay', price: 35000, status: 'available', description: 'Đá xay cốt dừa thơm ngậy kết hợp cà phê phin đậm vị.' },
    ];

    // Tình huống tái hiện: Cà phê → Đậm đà → Mát lạnh với đá → Tỉnh táo → Dưới 36.000đ
    const icedAnswers = [opt(0, 'Cà phê'), opt(1, 'Đậm đà'), opt(2, 'Mát lạnh'), opt(3, 'Tỉnh táo'), opt(4, 'Dưới')];
    const iced = recommend(coffeeMenu, icedAnswers, 5);
    const icedNames = iced.results.map((r) => r.product.name);
    expect(icedNames).not.toContain('Espresso nóng');
    expect(iced.results[0].product.name).toBe('Cà phê đen đá');
    // Chỉ xét tên món, không xét mô tả -> Cà phê trứng Hà Nội (mô tả có "nóng", tên không có) vẫn được xét
    expect(icedNames).toContain('Cà phê trứng Hà Nội');

    // Chọn Đá xay mịn cũng loại Espresso nóng
    const blendedAnswers = [opt(0, 'Cà phê'), opt(1, 'Đậm đà'), opt(2, 'Đá xay'), opt(3, 'Tỉnh táo'), opt(4, 'Dưới')];
    const blended = recommend(coffeeMenu, blendedAnswers, 5);
    expect(blended.results.map((r) => r.product.name)).not.toContain('Espresso nóng');
  });

  it('chọn Nóng ấm sẽ loại món tên ghi "đá", "đá xay" hoặc "lạnh" (so khớp nguyên từ có dấu) và vẫn giữ món không ghi nóng/lạnh', () => {
    const hotMenu = [
      { id: 1, name: 'Cà phê đen đá', category_name: 'Cà phê', price: 25000, status: 'available', description: 'Cà phê phin Robusta đậm vị, dùng lạnh cùng đá viên.' },
      { id: 2, name: 'Espresso nóng', category_name: 'Cà phê', price: 30000, status: 'available', description: 'Chiết xuất nguyên chất từ hạt Arabica và Robusta rang vừa.' },
      { id: 3, name: 'Cà phê cốt dừa đá xay', category_name: 'Cà phê', price: 35000, status: 'available', description: 'Đá xay cốt dừa kết hợp cà phê phin đậm vị.' },
      { id: 4, name: 'Cà phê ủ lạnh', category_name: 'Cà phê', price: 35000, status: 'available', description: 'Cà phê ủ lạnh thanh mát.' },
      { id: 5, name: 'Latte nghệ thuật', category_name: 'Cà phê', price: 35000, status: 'available', description: 'Espresso quyện bọt mịn, có thể dùng lạnh hoặc nóng.' },
      { id: 6, name: 'Cà phê đáng thử', category_name: 'Cà phê', price: 35000, status: 'available', description: 'Robusta đậm vị.' },
    ];

    const hotAnswers = [opt(0, 'Cà phê'), opt(1, 'Đậm đà'), opt(2, 'Nóng'), opt(3, 'Tỉnh táo'), opt(4, 'Dưới')];
    const hot = recommend(hotMenu, hotAnswers, 10);
    const hotNames = hot.results.map((r) => r.product.name);
    expect(hot.results[0].product.name).toBe('Espresso nóng');
    expect(hotNames).not.toContain('Cà phê đen đá');
    expect(hotNames).not.toContain('Cà phê cốt dừa đá xay');
    expect(hotNames).not.toContain('Cà phê ủ lạnh');
    // Món không ghi nóng/lạnh (dù mô tả có "lạnh") vẫn được xét
    expect(hotNames).toContain('Latte nghệ thuật');
    // So khớp nguyên từ có dấu: "đáng" không bị nhận nhầm là "đá"
    expect(hotNames).toContain('Cà phê đáng thử');

    // "Sao cũng được" giữ nguyên cả món nóng lẫn món đá/lạnh
    const anyAnswers = [opt(0, 'Cà phê'), opt(1, 'Đậm đà'), opt(2, 'Sao cũng'), opt(3, 'Tỉnh táo'), opt(4, 'Dưới')];
    const anyRes = recommend(hotMenu, anyAnswers, 10);
    const anyNames = anyRes.results.map((r) => r.product.name);
    expect(anyNames).toContain('Espresso nóng');
    expect(anyNames).toContain('Cà phê đen đá');
    expect(anyNames).toContain('Cà phê ủ lạnh');
  });
});


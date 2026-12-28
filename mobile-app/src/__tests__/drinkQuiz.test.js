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
});


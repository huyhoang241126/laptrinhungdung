import React from 'react';
import { fireEvent, render, screen } from '@testing-library/react-native';
import DrinkQuizModal from '../components/DrinkQuizModal';

jest.mock('@react-native-async-storage/async-storage', () => ({
  getItem: jest.fn(async () => null),
  setItem: jest.fn(async () => {}),
  removeItem: jest.fn(async () => {}),
}));

jest.mock('expo-secure-store', () => ({
  getItemAsync: jest.fn(async () => null),
  setItemAsync: jest.fn(async () => {}),
  deleteItemAsync: jest.fn(async () => {}),
}));

jest.mock('@expo/vector-icons', () => ({ Ionicons: () => null }));

const products = [
  { id: 1, name: 'Cà phê đen đá', category_name: 'Cà phê', price: 25000, status: 'available', description: 'Robusta đậm vị, dùng lạnh cùng đá.' },
  { id: 2, name: 'Trà chanh dây mật ong', category_name: 'Trà trái cây', price: 35000, status: 'available', description: 'Chanh dây giải nhiệt.' },
  { id: 3, name: 'Bánh Tiramisu cacao', category_name: 'Bánh ngọt', price: 39000, status: 'available', description: 'Kem mascarpone.' },
];

describe('DrinkQuizModal', () => {
  it('đi hết 5 câu, hiện kết quả và gọi onPick khi chọn món', async () => {
    const onPick = jest.fn();
    await render(<DrinkQuizModal visible products={products} serverUrl="http://x" onPick={onPick} onClose={() => {}} />);

    await fireEvent.press(screen.getByText('Cà phê'));
    await fireEvent.press(screen.getByText('Đậm đà, hơi đắng'));
    await fireEvent.press(screen.getByText('Mát lạnh với đá'));
    await fireEvent.press(screen.getByText('Tỉnh táo làm việc'));
    await fireEvent.press(screen.getByText('Dưới 36.000đ'));

    expect(screen.getByText('Món dành cho bạn ✨')).toBeTruthy();
    expect(screen.getByText('Cà phê đen đá')).toBeTruthy();

    await fireEvent.press(screen.getAllByText('Chọn món này')[0]);
    expect(onPick).toHaveBeenCalledWith(expect.objectContaining({ id: 1 }));
  });

  it('chọn bánh ngọt thì bỏ qua câu hỏi nóng/lạnh', async () => {
    await render(<DrinkQuizModal visible products={products} serverUrl="http://x" onClose={() => {}} />);
    await fireEvent.press(screen.getByText('Bánh ngọt'));
    await fireEvent.press(screen.getByText('Ngọt ngào'));
    expect(screen.queryByText('Bạn muốn dùng kiểu nào?')).toBeNull();
    expect(screen.getByText('Hôm nay bạn cần gì nhất?')).toBeTruthy();
  });
});

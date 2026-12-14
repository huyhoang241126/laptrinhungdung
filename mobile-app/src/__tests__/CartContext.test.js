import React from 'react';
import { Pressable, Text, View } from 'react-native';
import { fireEvent, render, screen } from '@testing-library/react-native';
import { CartProvider, useCart } from '../context/CartContext';

const sampleCoffee = {
  id: 4,
  name: 'Cold Brew cam sả',
  price: 45000,
  option_groups: [
    {
      id: 1,
      name: 'Chọn Size',
      type: 'single',
      is_active: true,
      options: [
        { id: 10, name: 'Size M', extra_price: 0, is_default: true, is_active: true },
        { id: 11, name: 'Size L', extra_price: 7000, is_default: false, is_active: true },
      ],
    },
    {
      id: 2,
      name: 'Topping thêm',
      type: 'multiple',
      is_active: true,
      options: [
        { id: 20, name: 'Trân châu đen', extra_price: 5000, is_default: false, is_active: true },
      ],
    },
  ],
};

function CartHarness() {
  const {
    items,
    totalQuantity,
    subtotal,
    orderType,
    activeTable,
    addItem,
    updateQuantity,
    removeItem,
    clearCart,
    setActiveTable,
    resetAllCartState,
  } = useCart();

  const optSizeL = { id: 11, group_id: 1, group_name: 'Chọn Size', name: 'Size L', extra_price: 7000 };
  const optPearl = { id: 20, group_id: 2, group_name: 'Topping thêm', name: 'Trân châu đen', extra_price: 5000 };
  const optSizeM = { id: 10, group_id: 1, group_name: 'Chọn Size', name: 'Size M', extra_price: 0 };

  return (
    <View>
      <Text testID="line-count">{String(items.length)}</Text>
      <Text testID="total-qty">{String(totalQuantity)}</Text>
      <Text testID="subtotal">{String(subtotal)}</Text>
      <Text testID="order-type">{orderType}</Text>
      <Text testID="table-no">{activeTable ? String(activeTable.table_number) : 'none'}</Text>
      <Text testID="first-unit">{items[0] ? String(items[0].unitPrice) : '0'}</Text>

      <Pressable
        testID="add-l-pearl-a"
        onPress={() => addItem(sampleCoffee, 1, '  Ít Đá  ', [optSizeL, optPearl])}
      />
      <Pressable
        testID="add-l-pearl-b"
        onPress={() => addItem(sampleCoffee, 2, 'ít đá', [optPearl, optSizeL])}
      />
      <Pressable
        testID="add-m-note-diff"
        onPress={() => addItem(sampleCoffee, 1, 'Ít đường', [optSizeM])}
      />
      <Pressable
        testID="add-default"
        onPress={() => addItem(sampleCoffee, 1, '')}
      />
      <Pressable
        testID="dec-first-to-zero"
        onPress={() => items[0] && updateQuantity(items[0].key, 0)}
      />
      <Pressable
        testID="remove-first"
        onPress={() => items[0] && removeItem(items[0].key)}
      />
      <Pressable
        testID="set-table"
        onPress={() => setActiveTable({ id: 3, table_number: 3, capacity: 4, qr_token: 'TBL03' })}
      />
      <Pressable testID="clear-cart" onPress={clearCart} />
      <Pressable testID="reset-all" onPress={resetAllCartState} />
    </View>
  );
}

describe('CartContext', () => {
  test('gộp dòng khi cùng món + cùng bộ tùy chọn (không phụ thuộc thứ tự) + cùng ghi chú, và tính tổng tiền chính xác', async () => {
    await render(
      <CartProvider>
        <CartHarness />
      </CartProvider>
    );

    // 45.000 + 7.000 (Size L) + 5.000 (Trân châu) = 57.000 / ly
    await fireEvent.press(screen.getByTestId('add-l-pearl-a'));
    expect(screen.getByTestId('line-count').props.children).toBe('1');
    expect(screen.getByTestId('total-qty').props.children).toBe('1');
    expect(screen.getByTestId('first-unit').props.children).toBe('57000');
    expect(screen.getByTestId('subtotal').props.children).toBe('57000');

    // Thêm 2 ly cùng option (khác thứ tự mảng) và cùng note (khác hoa/thường & khoảng trắng) -> phải gộp thành 1 dòng 3 ly
    await fireEvent.press(screen.getByTestId('add-l-pearl-b'));
    expect(screen.getByTestId('line-count').props.children).toBe('1');
    expect(screen.getByTestId('total-qty').props.children).toBe('3');
    expect(screen.getByTestId('subtotal').props.children).toBe(String(3 * 57000));

    // Thêm 1 ly khác option/note -> tách thành dòng thứ 2 (+45.000)
    await fireEvent.press(screen.getByTestId('add-m-note-diff'));
    expect(screen.getByTestId('line-count').props.children).toBe('2');
    expect(screen.getByTestId('total-qty').props.children).toBe('4');
    expect(screen.getByTestId('subtotal').props.children).toBe(String(3 * 57000 + 45000));
  });

  test('tự chọn option mặc định khi selectedOptions = null và xử lý updateQuantity/remove/resetAll', async () => {
    await render(
      <CartProvider>
        <CartHarness />
      </CartProvider>
    );

    await fireEvent.press(screen.getByTestId('set-table'));
    expect(screen.getByTestId('table-no').props.children).toBe('3');

    await fireEvent.press(screen.getByTestId('add-default'));
    expect(screen.getByTestId('line-count').props.children).toBe('1');
    expect(screen.getByTestId('subtotal').props.children).toBe('45000');

    await fireEvent.press(screen.getByTestId('dec-first-to-zero'));
    expect(screen.getByTestId('line-count').props.children).toBe('0');
    expect(screen.getByTestId('subtotal').props.children).toBe('0');

    await fireEvent.press(screen.getByTestId('add-l-pearl-a'));
    expect(screen.getByTestId('line-count').props.children).toBe('1');
    await fireEvent.press(screen.getByTestId('clear-cart'));
    expect(screen.getByTestId('line-count').props.children).toBe('0');
    expect(screen.getByTestId('table-no').props.children).toBe('3');

    await fireEvent.press(screen.getByTestId('reset-all'));
    expect(screen.getByTestId('table-no').props.children).toBe('none');
  });
});

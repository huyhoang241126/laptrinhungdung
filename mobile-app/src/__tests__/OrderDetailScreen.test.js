import React from 'react';
import { act, render, screen, waitFor } from '@testing-library/react-native';
import OrderDetailScreen, { getPaymentMethodStamp } from '../screens/OrderDetailScreen';
import api from '../services/api';

let mockFocusEffectCallbacks = [];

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

jest.mock('@react-navigation/native', () => {
  const ReactLib = require('react');
  return {
    useFocusEffect: (cb) => {
      mockFocusEffectCallbacks.push(cb);
      ReactLib.useEffect(() => cb(), [cb]);
    },
  };
});

jest.mock('../context/AuthContext', () => ({
  useAuth: () => ({ refreshProfile: jest.fn(async () => {}) }),
}));

jest.mock('../services/api', () => ({
  __esModule: true,
  default: {
    get: jest.fn(),
    post: jest.fn(),
  },
}));

const baseOrder = {
  id: 5,
  order_code: 'HD20261228-0001',
  queue_number: 1,
  order_type: 'takeaway',
  order_date: '2026-12-28T11:20:00+07:00',
  status: 'pending',
  preparation_status: 'pending',
  payment_status: 'unpaid',
  payment_method: 'vietqr',
  total_amount: 74000,
  discount_amount: 0,
  final_amount: 74000,
  points_earned: 0,
  items: [
    {
      id: 10,
      product_name: 'Cà phê đen đá',
      quantity: 2,
      amount: 74000,
      options: [],
      note: '',
    },
  ],
};

describe('OrderDetailScreen & getPaymentMethodStamp', () => {
  beforeEach(() => {
    jest.clearAllMocks();
    mockFocusEffectCallbacks = [];
  });

  const makeNavigation = () => ({
    canGoBack: jest.fn(() => true),
    goBack: jest.fn(),
    navigate: jest.fn(),
    replace: jest.fn(),
  });

  it('trả đúng nhãn trạng thái cho pending_verification và giữ nguyên paid/refunded/unpaid', () => {
    expect(getPaymentMethodStamp({ ...baseOrder, payment_status: 'pending_verification' })).toBe(
      'ĐANG CHỜ DUYỆT VIETQR'
    );
    expect(getPaymentMethodStamp({ ...baseOrder, payment_status: 'unpaid' })).toBe(
      'CHỜ THANH TOÁN VIETQR'
    );
    expect(getPaymentMethodStamp({ ...baseOrder, payment_status: 'paid' })).toBe(
      'ĐÃ THANH TOÁN VIETQR'
    );
    expect(getPaymentMethodStamp({ ...baseOrder, payment_status: 'refunded' })).toBe(
      'ĐÃ HOÀN TIỀN'
    );
  });

  it('hiện "ĐANG CHỜ DUYỆT VIETQR" và ẩn nút mở mã VietQR khi payment_status = pending_verification', async () => {
    api.get.mockResolvedValueOnce({
      data: { data: { ...baseOrder, payment_status: 'pending_verification' } },
    });

    await render(
      <OrderDetailScreen route={{ params: { orderId: 5 } }} navigation={makeNavigation()} />
    );

    await waitFor(() => {
      expect(screen.getByText('ĐANG CHỜ DUYỆT VIETQR')).toBeTruthy();
    });

    expect(screen.queryByText('CHỜ THANH TOÁN VIETQR')).toBeNull();
    expect(screen.queryByText('Mở Mã VietQR Để Thanh Toán')).toBeNull();
    expect(screen.getByText(/không cần chuyển khoản lại/i)).toBeTruthy();
    expect(screen.getByText('Hủy đơn hàng này')).toBeTruthy();
  });

  it('cập nhật trạng thái mới ngay khi màn được focus lại từ PaymentQr', async () => {
    api.get
      .mockResolvedValueOnce({
        data: { data: { ...baseOrder, payment_status: 'unpaid' } },
      })
      .mockResolvedValueOnce({
        data: { data: { ...baseOrder, payment_status: 'pending_verification' } },
      });

    await render(
      <OrderDetailScreen route={{ params: { orderId: 5 } }} navigation={makeNavigation()} />
    );

    await waitFor(() => {
      expect(screen.getByText('CHỜ THANH TOÁN VIETQR')).toBeTruthy();
      expect(screen.getByText('Mở Mã VietQR Để Thanh Toán')).toBeTruthy();
    });

    // Giả lập sự kiện focus lại khi quay về từ màn PaymentQr sau khi đã bấm báo chuyển khoản
    const latestFocusCb = mockFocusEffectCallbacks[mockFocusEffectCallbacks.length - 1];
    await act(async () => {
      latestFocusCb();
    });

    await waitFor(() => {
      expect(screen.getByText('ĐANG CHỜ DUYỆT VIETQR')).toBeTruthy();
    });
    expect(screen.queryByText('Mở Mã VietQR Để Thanh Toán')).toBeNull();
  });

  it('giữ nguyên hiển thị cho đơn đã hủy, đã hoàn tiền và đã thanh toán', async () => {
    api.get.mockResolvedValueOnce({
      data: {
        data: {
          ...baseOrder,
          status: 'cancelled',
          payment_status: 'refunded',
          cancel_reason: 'Khách đổi ý',
        },
      },
    });

    await render(
      <OrderDetailScreen route={{ params: { orderId: 5 } }} navigation={makeNavigation()} />
    );

    await waitFor(() => {
      expect(screen.getByText('Đơn hàng đã hủy & hoàn tiền')).toBeTruthy();
      expect(screen.getByText('ĐÃ HOÀN TIỀN')).toBeTruthy();
    });
    expect(screen.queryByText('Mở Mã VietQR Để Thanh Toán')).toBeNull();
    expect(screen.queryByText('Hủy đơn hàng này')).toBeNull();
  });
});

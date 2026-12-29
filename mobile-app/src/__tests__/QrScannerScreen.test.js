import React from 'react';
import { Alert, Linking, Platform } from 'react-native';
import { act, fireEvent, render, screen, waitFor } from '@testing-library/react-native';
import QrScannerScreen from '../screens/QrScannerScreen';
import api from '../services/api';

let mockIsFocused = true;
let mockPermission = { granted: true, canAskAgain: true };
const mockRequestPermission = jest.fn();
let mockCartState = {
  activeTable: null,
  items: [],
  totalQuantity: 0,
  setActiveTable: jest.fn(),
  setOrderType: jest.fn(),
};
let lastCameraProps = null;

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

jest.mock('@react-navigation/native', () => ({
  useIsFocused: () => mockIsFocused,
}));

jest.mock('expo-camera', () => {
  const ReactLib = require('react');
  const { View: RNView } = require('react-native');
  return {
    useCameraPermissions: () => [mockPermission, mockRequestPermission],
    CameraView: (props) => {
      lastCameraProps = props;
      return ReactLib.createElement(RNView, { testID: props.testID || 'qr-camera-view' });
    },
  };
});

jest.mock('../context/CartContext', () => ({
  useCart: () => mockCartState,
}));

jest.mock('../services/api', () => ({
  __esModule: true,
  default: {
    get: jest.fn(),
  },
}));

describe('QrScannerScreen', () => {
  const originalEnv = process.env.EXPO_PUBLIC_ALLOW_MANUAL_TABLE;
  const originalPlatformOs = Platform.OS;

  beforeEach(() => {
    jest.clearAllMocks();
    mockIsFocused = true;
    mockPermission = { granted: true, canAskAgain: true };
    lastCameraProps = null;
    process.env.EXPO_PUBLIC_ALLOW_MANUAL_TABLE = 'false';
    Object.defineProperty(Platform, 'OS', { value: 'android', configurable: true });
    mockCartState = {
      activeTable: null,
      items: [],
      totalQuantity: 0,
      setActiveTable: jest.fn(),
      setOrderType: jest.fn(),
    };
  });

  afterAll(() => {
    if (originalEnv === undefined) {
      delete process.env.EXPO_PUBLIC_ALLOW_MANUAL_TABLE;
    } else {
      process.env.EXPO_PUBLIC_ALLOW_MANUAL_TABLE = originalEnv;
    }
    Object.defineProperty(Platform, 'OS', { value: originalPlatformOs, configurable: true });
  });

  const makeNavigation = () => ({
    goBack: jest.fn(),
    navigate: jest.fn(),
    popTo: jest.fn(),
  });

  it('báo lỗi ngay và không gọi API khi QR sai định dạng (không bắt đầu bằng COFFEE_QR|)', async () => {
    const navigation = makeNavigation();
    await render(<QrScannerScreen navigation={navigation} />);

    // Không hiển thị chuỗi tiền tố nội bộ trên hướng dẫn
    expect(screen.queryByText(/COFFEE_QR\|/)).toBeNull();

    await act(async () => {
      lastCameraProps.onBarcodeScanned({ data: 'https://google.com/not-a-table' });
    });

    expect(api.get).not.toHaveBeenCalled();
    expect(screen.getByText(/Mã QR không thuộc hệ thống quán/i)).toBeTruthy();
    expect(screen.queryByText(/COFFEE_QR\|/)).toBeNull();
  });

  it('chặn quét trùng khi onBarcodeScanned bắn liên tiếp nhiều lần', async () => {
    const navigation = makeNavigation();
    let resolveApi;
    api.get.mockImplementation(
      () =>
        new Promise((resolve) => {
          resolveApi = resolve;
        })
    );

    await render(<QrScannerScreen navigation={navigation} />);

    await act(async () => {
      lastCameraProps.onBarcodeScanned({ data: 'COFFEE_QR|TOKEN_BAN_01' });
      lastCameraProps.onBarcodeScanned({ data: 'COFFEE_QR|TOKEN_BAN_01' });
      lastCameraProps.onBarcodeScanned({ data: 'COFFEE_QR|TOKEN_BAN_02' });
    });

    expect(api.get).toHaveBeenCalledTimes(1);
    expect(api.get).toHaveBeenCalledWith('/customer/tables/verify-qr', {
      params: { token: 'COFFEE_QR|TOKEN_BAN_01' },
    });

    await act(async () => {
      resolveApi({
        data: {
          data: { table_id: 1, table_number: 1, capacity: 4, qr_token: 'TOKEN_BAN_01' },
        },
      });
    });

    expect(mockCartState.setActiveTable).toHaveBeenCalledTimes(1);
    expect(navigation.popTo).toHaveBeenCalledWith('MainTabs', { screen: 'Menu' });
  });

  it('quét thành công gọi verify-qr, cập nhật bàn và quay về MainTabs/Menu bằng popTo', async () => {
    const navigation = makeNavigation();
    const tablePayload = {
      table_id: 2,
      table_number: 2,
      capacity: 4,
      qr_token: 'TOKEN_BAN_02',
    };
    api.get.mockResolvedValueOnce({ data: { data: tablePayload } });

    await render(<QrScannerScreen navigation={navigation} />);

    await act(async () => {
      lastCameraProps.onBarcodeScanned({ data: '  COFFEE_QR|TOKEN_BAN_02  ' });
    });

    await waitFor(() => {
      expect(mockCartState.setActiveTable).toHaveBeenCalledWith(tablePayload);
    });
    expect(navigation.popTo).toHaveBeenCalledWith('MainTabs', { screen: 'Menu' });
    expect(navigation.navigate).not.toHaveBeenCalled();
  });

  it('hiện nút Mở Cài đặt và gọi Linking.openSettings khi bị từ chối quyền vĩnh viễn (canAskAgain=false)', async () => {
    mockPermission = { granted: false, canAskAgain: false };
    const openSettingsSpy = jest.spyOn(Linking, 'openSettings').mockResolvedValueOnce();
    const navigation = makeNavigation();

    await render(<QrScannerScreen navigation={navigation} />);

    const openSettingsBtn = screen.getByText('Mở Cài đặt');
    expect(openSettingsBtn).toBeTruthy();
    expect(screen.queryByText('Cấp quyền Camera')).toBeNull();

    await fireEvent.press(openSettingsBtn);
    expect(openSettingsSpy).toHaveBeenCalledTimes(1);
    openSettingsSpy.mockRestore();
  });

  it('hỏi xác nhận khi đổi sang bàn khác lúc giỏ đang có món và giữ nguyên giỏ khi đồng ý', async () => {
    const navigation = makeNavigation();
    mockCartState = {
      activeTable: { id: 1, table_id: 1, table_number: 1, capacity: 4, qr_token: 'TOKEN_01' },
      items: [{ key: '1__', quantity: 2 }],
      totalQuantity: 2,
      setActiveTable: jest.fn(),
      setOrderType: jest.fn(),
    };
    const newTable = {
      table_id: 3,
      table_number: 3,
      capacity: 4,
      qr_token: 'TOKEN_03',
    };
    api.get.mockResolvedValueOnce({ data: { data: newTable } });

    const alertSpy = jest.spyOn(Alert, 'alert').mockImplementation(() => {});

    await render(<QrScannerScreen navigation={navigation} />);

    await act(async () => {
      lastCameraProps.onBarcodeScanned({ data: 'COFFEE_QR|TOKEN_03' });
    });

    expect(alertSpy).toHaveBeenCalledTimes(1);
    expect(mockCartState.setActiveTable).not.toHaveBeenCalled();
    expect(navigation.popTo).not.toHaveBeenCalled();

    const buttons = alertSpy.mock.calls[0][2];
    const confirmBtn = buttons.find((b) => b.style !== 'cancel');
    await act(async () => {
      confirmBtn.onPress();
    });

    expect(mockCartState.setActiveTable).toHaveBeenCalledWith(newTable);
    expect(navigation.popTo).toHaveBeenCalledWith('MainTabs', { screen: 'Menu' });
    alertSpy.mockRestore();
  });

  it('bật/tắt đèn pin và chỉ bật CameraView khi màn hình đang focus', async () => {
    const navigation = makeNavigation();
    const { rerender } = await render(<QrScannerScreen navigation={navigation} />);

    expect(screen.getByTestId('qr-camera-view')).toBeTruthy();
    expect(lastCameraProps.enableTorch).toBe(false);

    await fireEvent.press(screen.getByTestId('qr-torch-toggle'));
    expect(lastCameraProps.enableTorch).toBe(true);

    // Mất focus -> tắt CameraView và reset đèn pin
    mockIsFocused = false;
    await rerender(<QrScannerScreen navigation={navigation} />);
    expect(screen.queryByTestId('qr-camera-view')).toBeNull();

    // Focus lại -> bật CameraView lại với đèn pin tắt và mở khóa scanLockRef
    mockIsFocused = true;
    await rerender(<QrScannerScreen navigation={navigation} />);
    expect(screen.getByTestId('qr-camera-view')).toBeTruthy();
    expect(lastCameraProps.enableTorch).toBe(false);

    // Kiểm tra mở khóa scanLockRef khi focus lại: quét sai (khóa 1.5s) -> blur -> focus lại -> quét hợp lệ được ngay
    await act(async () => {
      lastCameraProps.onBarcodeScanned({ data: 'BAD_QR' });
    });
    mockIsFocused = false;
    await rerender(<QrScannerScreen navigation={navigation} />);
    mockIsFocused = true;
    await rerender(<QrScannerScreen navigation={navigation} />);

    api.get.mockResolvedValueOnce({
      data: { data: { table_id: 5, table_number: 5, capacity: 4, qr_token: 'TOKEN_05' } },
    });
    await act(async () => {
      lastCameraProps.onBarcodeScanned({ data: 'COFFEE_QR|TOKEN_05' });
    });
    expect(api.get).toHaveBeenCalledTimes(1);
  });

  it('ẩn phần chọn bàn thủ công khi tắt cờ; trên Web báo dùng điện thoại để quét', async () => {
    const navigation = makeNavigation();
    process.env.EXPO_PUBLIC_ALLOW_MANUAL_TABLE = 'false';

    // Native
    await render(<QrScannerScreen navigation={navigation} />);
    expect(screen.queryByText('Nhập số bàn')).toBeNull();
    expect(screen.queryByText('Chọn hoặc Nhập số bàn thủ công')).toBeNull();

    // Web
    Object.defineProperty(Platform, 'OS', { value: 'web', configurable: true });
    await render(<QrScannerScreen navigation={navigation} />);
    expect(screen.getByText(/dùng điện thoại để quét/i)).toBeTruthy();
    expect(screen.queryByText('Chọn hoặc Nhập số bàn thủ công')).toBeNull();
  });

  it('dọn setTimeout khi unmount màn hình để không rò rỉ timer', async () => {
    jest.useFakeTimers();
    const clearTimeoutSpy = jest.spyOn(global, 'clearTimeout');
    const navigation = makeNavigation();

    const { unmount } = await render(<QrScannerScreen navigation={navigation} />);

    await act(async () => {
      lastCameraProps.onBarcodeScanned({ data: 'INVALID_QR' });
    });

    await act(async () => {
      unmount();
    });

    expect(clearTimeoutSpy).toHaveBeenCalled();
    clearTimeoutSpy.mockRestore();
    jest.useRealTimers();
  });
});

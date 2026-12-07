import { Alert, Platform } from 'react-native';

/**
 * Hiển thị thông báo tương thích trên cả Android/iOS (Alert.alert) lẫn Web Preview (window.alert).
 */
export function notifyMessage(title, message) {
  if (Platform.OS === 'web' && typeof window !== 'undefined') {
    window.alert(`${title}\n\n${message || ''}`);
    return;
  }
  Alert.alert(title, message || '');
}

/**
 * Hộp thoại xác nhận hành động (đổi voucher, hủy đơn, đăng xuất) tương thích Native & Web.
 */
export function confirmAction({
  title,
  message,
  confirmText = 'Đồng ý',
  cancelText = 'Hủy',
  destructive = false,
  onConfirm,
}) {
  if (Platform.OS === 'web' && typeof window !== 'undefined') {
    const ok = window.confirm(`${title}\n\n${message || ''}`);
    if (ok && typeof onConfirm === 'function') {
      onConfirm();
    }
    return;
  }

  Alert.alert(title, message || '', [
    { text: cancelText, style: 'cancel' },
    {
      text: confirmText,
      style: destructive ? 'destructive' : 'default',
      onPress: () => {
        if (typeof onConfirm === 'function') {
          onConfirm();
        }
      },
    },
  ]);
}


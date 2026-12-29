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
  onCancel,
}) {
  if (Platform.OS === 'web' && typeof window !== 'undefined') {
    const ok = window.confirm(`${title}\n\n${message || ''}`);
    if (ok) {
      if (typeof onConfirm === 'function') {
        onConfirm();
      }
    } else if (typeof onCancel === 'function') {
      onCancel();
    }
    return;
  }

  Alert.alert(
    title,
    message || '',
    [
      {
        text: cancelText,
        style: 'cancel',
        onPress: () => {
          if (typeof onCancel === 'function') {
            onCancel();
          }
        },
      },
      {
        text: confirmText,
        style: destructive ? 'destructive' : 'default',
        onPress: () => {
          if (typeof onConfirm === 'function') {
            onConfirm();
          }
        },
      },
    ],
    {
      cancelable: true,
      onDismiss: () => {
        if (typeof onCancel === 'function') {
          onCancel();
        }
      },
    }
  );
}


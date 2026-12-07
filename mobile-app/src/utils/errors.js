export function parseAuthError(error, mode = 'login') {
  if (error?.code === 'API_URL_MISSING') {
    return {
      generalError: 'Chưa cấu hình địa chỉ máy chủ API. Vui lòng nhập IP máy chủ.',
      fieldErrors: {},
    };
  }

  if (error?.code === 'ECONNABORTED') {
    return {
      generalError: 'Hết thời gian chờ kết nối máy chủ. Vui lòng kiểm tra mạng Wi-Fi.',
      fieldErrors: {},
    };
  }

  if (!error?.response) {
    return {
      generalError: 'Không kết nối được tới máy chủ. Kiểm tra lại IP máy chủ và mạng LAN.',
      fieldErrors: {},
    };
  }

  const { status, data } = error.response;

  if (status === 403) {
    return {
      generalError: data?.message || 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ tại quầy.',
      fieldErrors: {},
    };
  }

  if (status === 422) {
    const rawErrors = data?.errors;
    const errorKeys = rawErrors && typeof rawErrors === 'object' ? Object.keys(rawErrors) : [];

    if (errorKeys.length === 0) {
      return {
        generalError:
          data?.message ||
          (mode === 'login'
            ? 'Số điện thoại hoặc mật khẩu không chính xác.'
            : 'Thông tin đăng ký chưa hợp lệ.'),
        fieldErrors: {},
      };
    }

    const fieldErrors = {};
    errorKeys.forEach((key) => {
      const firstMsg = Array.isArray(rawErrors[key]) ? rawErrors[key][0] : rawErrors[key];
      fieldErrors[key] = firstMsg || 'Dữ liệu chưa hợp lệ.';
    });

    return {
      generalError: data?.message || null,
      fieldErrors,
    };
  }

  return {
    generalError: data?.message || `Yêu cầu không thành công (HTTP ${status}).`,
    fieldErrors: {},
  };
}

export function getApiErrorMessage(error, fallback = 'Không thể thực hiện yêu cầu. Vui lòng thử lại.') {
  if (error?.code === 'API_URL_MISSING') {
    return 'Chưa cấu hình địa chỉ IP máy chủ.';
  }
  if (error?.code === 'ECONNABORTED') {
    return 'Quá thời gian kết nối máy chủ. Vui lòng kiểm tra Wi-Fi / Hotspot.';
  }
  if (!error?.response) {
    return 'Không thể kết nối tới máy chủ. Kiểm tra IP LAN và cổng 8000.';
  }

  const { status, data } = error.response;
  if (status === 422 && data?.errors && typeof data.errors === 'object') {
    const firstKey = Object.keys(data.errors)[0];
    if (firstKey) {
      const raw = Array.isArray(data.errors[firstKey])
        ? data.errors[firstKey][0]
        : data.errors[firstKey];
      if (raw) {
        return String(raw);
      }
    }
  }

  return data?.message || fallback;
}

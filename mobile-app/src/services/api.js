import { create as createHttpClient } from 'axios';
import {
  clearAuthToken,
  getAuthToken,
  getStoredServerUrl,
  normalizeServerUrl,
  setStoredServerUrl,
} from './storage';

const DEFAULT_ENV_URL = normalizeServerUrl(process.env.EXPO_PUBLIC_API_URL || '');

let activeServerUrl = DEFAULT_ENV_URL;
let sessionExpiredHandler = null;
let passwordChangeRequiredHandler = null;

export function getServerUrl() {
  return activeServerUrl;
}

export function setSessionExpiredHandler(fn) {
  sessionExpiredHandler = fn;
}

export function setPasswordChangeRequiredHandler(fn) {
  passwordChangeRequiredHandler = fn;
}

export async function initApiServerUrl() {
  const saved = await getStoredServerUrl();
  if (saved) {
    activeServerUrl = saved;
    return { serverUrl: saved, fromStorage: true };
  }
  activeServerUrl = DEFAULT_ENV_URL;
  return { serverUrl: activeServerUrl, fromStorage: false };
}

export async function updateApiServerUrl(rawInput) {
  const prev = activeServerUrl;
  const saved = await setStoredServerUrl(rawInput);
  activeServerUrl = saved;
  return { serverUrl: saved, changed: prev !== saved };
}

/**
 * Ghép URL ảnh động theo IP máy chủ hiện tại: ${serverUrl}/storage/${imagePath}
 */
export function buildImageUrl(serverUrl, imagePath, hasImage = true) {
  if (!hasImage || !imagePath) {
    return null;
  }

  const base = normalizeServerUrl(serverUrl || activeServerUrl);
  const cleanPath = String(imagePath).trim().replace(/^\/+/, '');

  if (!base || !cleanPath || cleanPath.toLowerCase().endsWith('.svg')) {
    return null;
  }

  if (cleanPath.startsWith('storage/')) {
    return `${base}/${cleanPath}`;
  }

  return `${base}/storage/${cleanPath}`;
}

/**
 * Gọi GET /api/ping (timeout 5s) để kiểm tra kết nối Dynamic-IP.
 */
export async function pingServer(candidateUrl) {
  const normalized = normalizeServerUrl(candidateUrl ?? activeServerUrl);
  if (!normalized) {
    return {
      ok: false,
      normalizedUrl: '',
      message: 'Vui lòng nhập địa chỉ IP máy chủ hợp lệ (VD: http://192.168.1.10:8000).',
    };
  }

  const probe = createHttpClient({
    baseURL: `${normalized}/api`,
    timeout: 5000,
    headers: { Accept: 'application/json' },
  });

  try {
    const res = await probe.get('/ping');
    if (res.data?.status === 'ok') {
      return {
        ok: true,
        normalizedUrl: normalized,
        message: `Kết nối thành công tới ${normalized}`,
      };
    }
    return {
      ok: true,
      normalizedUrl: normalized,
      message: `Máy chủ phản hồi tại ${normalized}`,
    };
  } catch (error) {
    if (error.code === 'ECONNABORTED') {
      return {
        ok: false,
        normalizedUrl: normalized,
        message: 'Quá thời gian chờ (5 giây). Kiểm tra lại IP máy tính và tường lửa cổng 8000.',
      };
    }
    return {
      ok: false,
      normalizedUrl: normalized,
      message: 'Không kết nối được máy chủ. Hãy đảm bảo điện thoại và máy chủ cùng mạng Wi-Fi / Hotspot.',
    };
  }
}

const api = createHttpClient({
  timeout: 10000,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
});

api.interceptors.request.use(async (config) => {
  const currentOrigin = getServerUrl();
  if (!currentOrigin) {
    const err = new Error('Chưa cấu hình địa chỉ IP máy chủ.');
    err.code = 'API_URL_MISSING';
    return Promise.reject(err);
  }

  config.baseURL = `${currentOrigin}/api`;

  const token = await getAuthToken();
  if (token && !config.headers?.Authorization) {
    config.headers.Authorization = `Bearer ${token}`;
  }

  return config;
});

api.interceptors.response.use(
  (response) => response,
  async (error) => {
    const url = String(error.config?.url || '').split('?')[0];
    const isAuthEndpoint =
      url.endsWith('/customer/login') ||
      url.endsWith('/customer/register') ||
      url.endsWith('/customer/logout');

    const status = error.response?.status;
    const errorCode = error.response?.data?.code;
    const serverMsg = String(error.response?.data?.message || '');

    // 428 Precondition Required: khách đang dùng mật khẩu tạm, KHÔNG tự đăng xuất mà điều hướng sang Đổi mật khẩu
    if (status === 428 && errorCode === 'password_change_required') {
      if (typeof passwordChangeRequiredHandler === 'function') {
        await passwordChangeRequiredHandler(
          serverMsg || 'Bạn cần đổi mật khẩu tạm trước khi tiếp tục sử dụng ứng dụng.'
        );
      }
      return Promise.reject(error);
    }

    const isLockedForbidden =
      status === 403 &&
      (serverMsg.toLowerCase().includes('khóa') ||
        serverMsg.toLowerCase().includes('không thuộc phân hệ'));

    if (!isAuthEndpoint && (status === 401 || isLockedForbidden)) {
      if (typeof sessionExpiredHandler === 'function') {
        await sessionExpiredHandler(
          status === 403
            ? serverMsg || 'Tài khoản của bạn đã bị khóa bởi quản trị viên.'
            : 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.'
        );
      } else {
        await clearAuthToken();
      }
    }

    return Promise.reject(error);
  }
);

export default api;

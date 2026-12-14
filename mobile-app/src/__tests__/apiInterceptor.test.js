import api, {
  setPasswordChangeRequiredHandler,
  setSessionExpiredHandler,
} from '../services/api';
import { clearAuthToken } from '../services/storage';

jest.mock('axios', () => {
  const mockCreate = jest.fn(() => {
    const instance = {
      __requestHandlers: [],
      __responseSuccessHandlers: [],
      __responseErrorHandlers: [],
      interceptors: {
        request: {
          use: jest.fn((onFulfilled) => {
            instance.__requestHandlers.push(onFulfilled);
          }),
        },
        response: {
          use: jest.fn((onFulfilled, onRejected) => {
            instance.__responseSuccessHandlers.push(onFulfilled);
            instance.__responseErrorHandlers.push(onRejected);
          }),
        },
      },
      get: jest.fn(),
      post: jest.fn(),
    };
    return instance;
  });

  return {
    __esModule: true,
    default: { create: mockCreate },
    create: mockCreate,
  };
});

jest.mock('../services/storage', () => ({
  clearAuthToken: jest.fn(async () => {}),
  getAuthToken: jest.fn(async () => 'fake-token'),
  getStoredServerUrl: jest.fn(async () => 'http://192.168.1.10:8000'),
  normalizeServerUrl: jest.fn((v) => String(v || '').trim()),
  setStoredServerUrl: jest.fn(async (v) => v),
}));

describe('api.js response interceptor', () => {
  beforeEach(() => {
    jest.clearAllMocks();
    setSessionExpiredHandler(null);
    setPasswordChangeRequiredHandler(null);
  });

  test('gặp HTTP 428 password_change_required KHÔNG đăng xuất mà gọi passwordChangeRequiredHandler', async () => {
    const onExpired = jest.fn();
    const onPasswordRequired = jest.fn();
    setSessionExpiredHandler(onExpired);
    setPasswordChangeRequiredHandler(onPasswordRequired);

    const errorHandler = api.__responseErrorHandlers[0];
    expect(typeof errorHandler).toBe('function');

    const err428 = {
      config: { url: '/customer/orders' },
      response: {
        status: 428,
        data: {
          code: 'password_change_required',
          message: 'Bạn cần đổi mật khẩu tạm trước khi tiếp tục sử dụng ứng dụng.',
        },
      },
    };

    await expect(errorHandler(err428)).rejects.toBe(err428);

    expect(onPasswordRequired).toHaveBeenCalledTimes(1);
    expect(onPasswordRequired).toHaveBeenCalledWith(
      'Bạn cần đổi mật khẩu tạm trước khi tiếp tục sử dụng ứng dụng.'
    );
    expect(onExpired).not.toHaveBeenCalled();
    expect(clearAuthToken).not.toHaveBeenCalled();
  });

  test('gặp HTTP 401 hoặc 403 tài khoản bị khóa vẫn gọi sessionExpiredHandler để đăng xuất', async () => {
    const onExpired = jest.fn();
    const onPasswordRequired = jest.fn();
    setSessionExpiredHandler(onExpired);
    setPasswordChangeRequiredHandler(onPasswordRequired);

    const errorHandler = api.__responseErrorHandlers[0];

    const err401 = {
      config: { url: '/customer/orders' },
      response: { status: 401, data: { message: 'Unauthenticated.' } },
    };
    await expect(errorHandler(err401)).rejects.toBe(err401);
    expect(onExpired).toHaveBeenCalledTimes(1);
    expect(onPasswordRequired).not.toHaveBeenCalled();

    onExpired.mockClear();

    const err403Locked = {
      config: { url: '/customer/profile' },
      response: {
        status: 403,
        data: { message: 'Tài khoản khách hàng của bạn đã bị khóa.' },
      },
    };
    await expect(errorHandler(err403Locked)).rejects.toBe(err403Locked);
    expect(onExpired).toHaveBeenCalledTimes(1);
  });
});

import React, {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useRef,
  useState,
} from 'react';
import api, {
  initApiServerUrl,
  setPasswordChangeRequiredHandler,
  setSessionExpiredHandler,
  updateApiServerUrl,
} from '../services/api';
import { clearAuthToken, getAuthToken, saveAuthToken } from '../services/storage';

const AuthContext = createContext({
  isLoading: true,
  serverUrl: '',
  needsServerConfig: true,
  token: null,
  customer: null,
  mustChangePassword: false,
  authNotice: null,
  setAuthNotice: () => {},
  saveServerConfig: async () => {},
  login: async () => {},
  register: async () => {},
  logout: async () => {},
  changePassword: async () => {},
  refreshProfile: async () => {},
  setCustomer: () => {},
});

export function AuthProvider({ children }) {
  const [isLoading, setIsLoading] = useState(true);
  const [serverUrl, setServerUrl] = useState('');
  const [needsServerConfig, setNeedsServerConfig] = useState(false);
  const [token, setToken] = useState(null);
  const [customer, setCustomer] = useState(null);
  const [authNotice, setAuthNotice] = useState(null);

  const loggingOutRef = useRef(false);

  const handleForceLogout = useCallback(async (noticeMessage = null) => {
    if (loggingOutRef.current) return;
    loggingOutRef.current = true;
    try {
      await clearAuthToken();
      setToken(null);
      setCustomer(null);
      if (noticeMessage) {
        setAuthNotice(noticeMessage);
      }
    } finally {
      loggingOutRef.current = false;
    }
  }, []);

  const handlePasswordChangeRequired = useCallback((noticeMessage = null) => {
    setCustomer((prev) => (prev ? { ...prev, must_change_password: true } : prev));
    if (noticeMessage) {
      setAuthNotice(noticeMessage);
    }
  }, []);

  useEffect(() => {
    setSessionExpiredHandler(handleForceLogout);
    setPasswordChangeRequiredHandler(handlePasswordChangeRequired);
    return () => {
      setSessionExpiredHandler(null);
      setPasswordChangeRequiredHandler(null);
    };
  }, [handleForceLogout, handlePasswordChangeRequired]);

  const refreshProfile = useCallback(async () => {
    const res = await api.get('/customer/profile');
    const profile = res.data?.customer ?? res.data?.data ?? null;
    if (profile) {
      setCustomer(profile);
    }
    return profile;
  }, []);

  const bootstrap = useCallback(async () => {
    setIsLoading(true);
    try {
      const { serverUrl: initialUrl, fromStorage } = await initApiServerUrl();
      setServerUrl(initialUrl);

      if (!fromStorage && !initialUrl) {
        setNeedsServerConfig(true);
        setToken(null);
        setCustomer(null);
        return;
      }

      setNeedsServerConfig(false);

      const savedToken = await getAuthToken();
      if (!savedToken) {
        setToken(null);
        setCustomer(null);
        return;
      }

      setToken(savedToken);
      try {
        const res = await api.get('/customer/profile');
        const profile = res.data?.customer ?? res.data?.data ?? null;
        setCustomer(profile);
      } catch (err) {
        const status = err?.response?.status;
        if (status === 401 || status === 403) {
          await clearAuthToken();
          setToken(null);
          setCustomer(null);
        }
      }
    } finally {
      setIsLoading(false);
    }
  }, []);

  useEffect(() => {
    let cancelled = false;
    Promise.resolve().then(() => {
      if (!cancelled) {
        bootstrap();
      }
    });
    return () => {
      cancelled = true;
    };
  }, [bootstrap]);

  const saveServerConfig = useCallback(
    async (rawUrl) => {
      const { serverUrl: nextUrl, changed } = await updateApiServerUrl(rawUrl);
      setServerUrl(nextUrl);
      setNeedsServerConfig(false);

      if (changed && token) {
        await handleForceLogout('Đã thay đổi địa chỉ máy chủ. Vui lòng đăng nhập lại.');
      }

      return nextUrl;
    },
    [token, handleForceLogout]
  );

  const login = useCallback(async (phone, password) => {
    setAuthNotice(null);
    const res = await api.post('/customer/login', {
      phone: String(phone || '').trim(),
      password: String(password || ''),
    });

    const newToken = res.data?.token ?? res.data?.data?.token;
    const customerData = res.data?.customer ?? res.data?.data?.customer ?? null;

    if (newToken) {
      await saveAuthToken(newToken);
      setCustomer(customerData);
      setToken(newToken);
    }

    return res.data;
  }, []);

  const register = useCallback(async (name, phone, password, passwordConfirmation) => {
    setAuthNotice(null);
    const payload = {
      name: String(name || '').trim(),
      phone: String(phone || '').trim(),
      password: String(password || ''),
    };
    if (passwordConfirmation !== undefined) {
      payload.password_confirmation = String(passwordConfirmation || '');
    }

    const res = await api.post('/customer/register', payload);
    const newToken = res.data?.token ?? res.data?.data?.token;
    const customerData = res.data?.customer ?? res.data?.data?.customer ?? null;

    if (newToken) {
      await saveAuthToken(newToken);
      setCustomer(customerData);
      setToken(newToken);
    }

    return res.data;
  }, []);

  const changePassword = useCallback(
    async (currentPassword, newPassword, newPasswordConfirmation) => {
      const res = await api.post('/customer/change-password', {
        current_password: String(currentPassword || ''),
        new_password: String(newPassword || ''),
        new_password_confirmation: String(newPasswordConfirmation || ''),
      });
      const updatedCustomer = res.data?.customer ?? res.data?.data ?? null;
      if (updatedCustomer) {
        setCustomer(updatedCustomer);
      } else {
        setCustomer((prev) => (prev ? { ...prev, must_change_password: false } : prev));
      }
      setAuthNotice(null);
      return res.data;
    },
    []
  );

  const logout = useCallback(async () => {
    try {
      await api.post('/customer/logout');
    } catch (_) {
      // Bỏ qua lỗi mạng khi đăng xuất
    } finally {
      await handleForceLogout(null);
    }
  }, [handleForceLogout]);

  const mustChangePassword = Boolean(customer?.must_change_password);

  const value = useMemo(
    () => ({
      isLoading,
      serverUrl,
      needsServerConfig,
      token,
      customer,
      mustChangePassword,
      authNotice,
      setAuthNotice,
      saveServerConfig,
      login,
      register,
      logout,
      changePassword,
      refreshProfile,
      setCustomer,
    }),
    [
      isLoading,
      serverUrl,
      needsServerConfig,
      token,
      customer,
      mustChangePassword,
      authNotice,
      saveServerConfig,
      login,
      register,
      logout,
      changePassword,
      refreshProfile,
    ]
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth() {
  return useContext(AuthContext);
}

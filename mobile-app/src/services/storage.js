import { Platform } from 'react-native';
import AsyncStorage from '@react-native-async-storage/async-storage';
import * as SecureStore from 'expo-secure-store';

export const SERVER_URL_STORAGE_KEY = '@coffee/server_url';
export const CUSTOMER_TOKEN_KEY = 'coffee_customer_token';

/**
 * Chuẩn hóa địa chỉ máy chủ về dạng "http(s)://host[:port]" (tự thêm http:// nếu thiếu, bỏ /api và / dư ở cuối).
 */
export function normalizeServerUrl(rawInput) {
  let cleaned = String(rawInput || '').trim();
  if (!cleaned) {
    return '';
  }

  if (!/^https?:\/\//i.test(cleaned)) {
    cleaned = `http://${cleaned}`;
  }

  cleaned = cleaned.replace(/\/+$/, '');
  cleaned = cleaned.replace(/\/api$/i, '');

  try {
    const parsed = new URL(cleaned);
    if (!parsed.hostname) {
      return '';
    }
    const cleanPath = parsed.pathname.replace(/\/+$/, '');
    return `${parsed.protocol}//${parsed.host}${cleanPath}`;
  } catch (_) {
    return '';
  }
}

export async function getStoredServerUrl() {
  try {
    const raw = await AsyncStorage.getItem(SERVER_URL_STORAGE_KEY);
    return normalizeServerUrl(raw);
  } catch (_) {
    return '';
  }
}

export async function setStoredServerUrl(rawUrl) {
  const normalized = normalizeServerUrl(rawUrl);
  if (!normalized) {
    throw new Error('Địa chỉ máy chủ không hợp lệ. Ví dụ: http://192.168.1.10:8000');
  }
  await AsyncStorage.setItem(SERVER_URL_STORAGE_KEY, normalized);
  return normalized;
}

/**
 * Lưu Bearer Token an toàn: dùng expo-secure-store trên Native, fallback AsyncStorage trên Web.
 */
export async function saveAuthToken(token) {
  if (!token) {
    return;
  }
  const str = String(token);
  if (Platform.OS === 'web') {
    await AsyncStorage.setItem(`@coffee/${CUSTOMER_TOKEN_KEY}`, str);
    return;
  }
  await SecureStore.setItemAsync(CUSTOMER_TOKEN_KEY, str);
}

export async function getAuthToken() {
  try {
    if (Platform.OS === 'web') {
      return await AsyncStorage.getItem(`@coffee/${CUSTOMER_TOKEN_KEY}`);
    }
    return await SecureStore.getItemAsync(CUSTOMER_TOKEN_KEY);
  } catch (_) {
    return null;
  }
}

export async function clearAuthToken() {
  try {
    if (Platform.OS === 'web') {
      await AsyncStorage.removeItem(`@coffee/${CUSTOMER_TOKEN_KEY}`);
      return;
    }
    await SecureStore.deleteItemAsync(CUSTOMER_TOKEN_KEY);
  } catch (_) {}
}


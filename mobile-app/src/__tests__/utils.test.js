import { formatVnd } from '../utils/format';
import { generateIdempotencyKey } from '../utils/idempotency';
import { normalizeServerUrl } from '../services/storage';

jest.mock('@react-native-async-storage/async-storage', () => ({
  getItem: jest.fn(),
  setItem: jest.fn(),
  removeItem: jest.fn(),
}));

jest.mock('expo-secure-store', () => ({
  getItemAsync: jest.fn(),
  setItemAsync: jest.fn(),
  deleteItemAsync: jest.fn(),
}));

describe('normalizeServerUrl', () => {
  test('tự thêm http:// nếu thiếu và bỏ /api cùng dấu / dư ở cuối', () => {
    expect(normalizeServerUrl('192.168.1.10:8000')).toBe('http://192.168.1.10:8000');
    expect(normalizeServerUrl('  http://192.168.1.50:8000/api///  ')).toBe('http://192.168.1.50:8000');
    expect(normalizeServerUrl('https://coffee.example.com/api')).toBe('https://coffee.example.com');
    expect(normalizeServerUrl('https://coffee.example.com:8443/v1/')).toBe('https://coffee.example.com:8443/v1');
  });

  test('trả về chuỗi rỗng với đầu vào rỗng hoặc không hợp lệ', () => {
    expect(normalizeServerUrl('')).toBe('');
    expect(normalizeServerUrl('   ')).toBe('');
    expect(normalizeServerUrl(null)).toBe('');
    expect(normalizeServerUrl('http://')).toBe('');
  });
});

describe('formatVnd', () => {
  test('định dạng số tiền VND có dấu phân cách và hậu tố đ', () => {
    expect(formatVnd(0)).toBe('0 đ');
    expect(formatVnd(35000).replace(/\s/g, ' ')).toMatch(/^35[.,]000 đ$/);
    expect(formatVnd(1250000).replace(/\s/g, ' ')).toMatch(/^1[.,]250[.,]000 đ$/);
    expect(formatVnd(null)).toBe('0 đ');
    expect(formatVnd('not-a-number')).toBe('0 đ');
  });
});

describe('generateIdempotencyKey', () => {
  test('sinh UUID v4 hợp lệ và khác nhau giữa các lần gọi', () => {
    const uuidV4Regex = /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i;
    const key1 = generateIdempotencyKey();
    const key2 = generateIdempotencyKey();

    expect(key1).toMatch(uuidV4Regex);
    expect(key2).toMatch(uuidV4Regex);
    expect(key1).not.toBe(key2);
  });
});

/**
 * Định dạng tiền tệ Việt Nam Đồng (VD: 35.000 đ).
 */
export function formatVnd(amount) {
  const num = Number(amount || 0);
  if (Number.isNaN(num)) {
    return '0 đ';
  }
  return `${Math.round(num).toLocaleString('vi-VN')} đ`;
}

/**
 * Định dạng thời gian ngắn gọn (HH:mm - DD/MM/YYYY).
 */
export function formatDateTime(isoString) {
  if (!isoString) {
    return '';
  }
  try {
    const d = new Date(isoString);
    if (Number.isNaN(d.getTime())) {
      return String(isoString);
    }
    const hh = String(d.getHours()).padStart(2, '0');
    const mm = String(d.getMinutes()).padStart(2, '0');
    const dd = String(d.getDate()).padStart(2, '0');
    const mo = String(d.getMonth() + 1).padStart(2, '0');
    const yyyy = d.getFullYear();
    return `${hh}:${mm} ${dd}/${mo}/${yyyy}`;
  } catch (_) {
    return String(isoString);
  }
}


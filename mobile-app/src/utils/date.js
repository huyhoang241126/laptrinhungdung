/**
 * Trả về chuỗi ngày hiện tại định dạng "YYYY-MM-DD" theo múi giờ Việt Nam (Asia/Ho_Chi_Minh, UTC+7).
 */
export function todayLocal() {
  try {
    const formatter = new Intl.DateTimeFormat('en-CA', {
      timeZone: 'Asia/Ho_Chi_Minh',
      year: 'numeric',
      month: '2-digit',
      day: '2-digit',
    });
    const parts = formatter.formatToParts(new Date());
    const year = parts.find((p) => p.type === 'year')?.value;
    const month = parts.find((p) => p.type === 'month')?.value;
    const day = parts.find((p) => p.type === 'day')?.value;

    if (year && month && day) {
      return `${year}-${month}-${day}`;
    }
  } catch (_) {
    // Fallback cộng trực tiếp UTC+7 nếu môi trường thiếu dữ liệu timeZone Intl.
  }

  const vnTime = new Date(Date.now() + 7 * 60 * 60 * 1000);
  const y = vnTime.getUTCFullYear();
  const m = String(vnTime.getUTCMonth() + 1).padStart(2, '0');
  const d = String(vnTime.getUTCDate()).padStart(2, '0');
  return `${y}-${m}-${d}`;
}

export function formatVietnameseDate(dateStr) {
  if (!dateStr || typeof dateStr !== 'string') {
    return '';
  }
  const [y, m, d] = dateStr.split('-');
  if (!y || !m || !d) {
    return dateStr;
  }
  return `${d}/${m}/${y}`;
}

export const DAY_OF_WEEK_LABELS = {
  1: 'Thứ Hai',
  2: 'Thứ Ba',
  3: 'Thứ Tư',
  4: 'Thứ Năm',
  5: 'Thứ Sáu',
  6: 'Thứ Bảy',
  7: 'Chủ Nhật',
};


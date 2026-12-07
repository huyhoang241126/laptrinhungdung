import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Image,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import * as Clipboard from 'expo-clipboard';
import { Ionicons } from '@expo/vector-icons';
import Button from '../components/Button';
import Card from '../components/Card';
import { useAuth } from '../context/AuthContext';
import { useTheme } from '../context/ThemeContext';
import api from '../services/api';
import { confirmAction, notifyMessage } from '../utils/alert';
import { getApiErrorMessage } from '../utils/errors';
import { formatVnd } from '../utils/format';

/**
 * Tính số giây còn lại dựa trực tiếp trên expires_at và server_time do máy chủ trả về,
 * tuyệt đối không đếm ngược 600s cục bộ.
 */
function computeDeadlineFromServer(orderObj) {
  if (!orderObj?.expires_at) return null;
  const expiresMs = Date.parse(orderObj.expires_at);
  if (Number.isNaN(expiresMs)) return null;

  const serverNowMs = orderObj.server_time
    ? Date.parse(orderObj.server_time)
    : Date.now();
  const baseServerMs = Number.isNaN(serverNowMs) ? Date.now() : serverNowMs;
  const remainingMs = Math.max(0, expiresMs - baseServerMs);

  return Date.now() + remainingMs;
}

export default function PaymentQrScreen({ route, navigation }) {
  const theme = useTheme();
  const { refreshProfile } = useAuth();

  const initialOrder = route.params?.order || null;
  const initialVietQr = route.params?.vietqr || initialOrder?.vietqr || null;

  const [order, setOrder] = useState(initialOrder);
  const [vietqr, setVietqr] = useState(initialVietQr);
  const deadlineMsRef = useRef(computeDeadlineFromServer(initialOrder));
  const [secondsLeft, setSecondsLeft] = useState(() => {
    const dl = computeDeadlineFromServer(initialOrder);
    return dl ? Math.max(0, Math.ceil((dl - Date.now()) / 1000)) : 0;
  });

  const [qrLoading, setQrLoading] = useState(true);
  const [qrReloadKey, setQrReloadKey] = useState(0);
  const [submitting, setSubmitting] = useState(false);
  const [copiedField, setCopiedField] = useState(null);
  const [errorMsg, setErrorMsg] = useState(null);

  const handledPaidRef = useRef(false);
  const orderId = order?.id;
  const orderExpiresAt = order?.expires_at;
  const orderServerTime = order?.server_time;

  // Đồng bộ lại mốc hạn từ expires_at của server mỗi khi nhận dữ liệu mới
  useEffect(() => {
    const nextDeadline = computeDeadlineFromServer({
      expires_at: orderExpiresAt,
      server_time: orderServerTime,
    });
    deadlineMsRef.current = nextDeadline;
    Promise.resolve().then(() => {
      setSecondsLeft(
        nextDeadline ? Math.max(0, Math.ceil((nextDeadline - Date.now()) / 1000)) : 0
      );
    });
  }, [orderExpiresAt, orderServerTime]);

  const handleOrderPaidSuccess = useCallback(
    async (paidOrder) => {
      if (handledPaidRef.current) return;
      handledPaidRef.current = true;
      await refreshProfile().catch(() => {});
      const pts = Number(paidOrder?.points_earned || 0);
      notifyMessage(
        'Thanh toán thành công!',
        pts > 0
          ? `Đơn ${paidOrder.order_code} đã xác nhận thanh toán! Bạn được cộng +${pts} điểm tích lũy.`
          : `Đơn ${paidOrder.order_code} đã xác nhận thanh toán và chuyển sang quầy pha chế!`
      );
      navigation.replace('OrderDetail', { orderId: paidOrder.id });
    },
    [navigation, refreshProfile]
  );

  // Đồng hồ hiển thị đếm ngược theo mốc deadlineMsRef từ server expires_at
  useEffect(() => {
    const timer = setInterval(() => {
      if (!deadlineMsRef.current) {
        setSecondsLeft(0);
        return;
      }
      const next = Math.max(0, Math.ceil((deadlineMsRef.current - Date.now()) / 1000));
      setSecondsLeft(next);
    }, 1000);
    return () => clearInterval(timer);
  }, []);

  // Tự động polling GET /api/customer/orders/{id} mỗi 4 giây
  useEffect(() => {
    if (!orderId) return undefined;

    const interval = setInterval(async () => {
      if (handledPaidRef.current) return;
      try {
        const res = await api.get(`/customer/orders/${orderId}`);
        const freshOrder = res.data?.data ?? res.data;
        if (!freshOrder) return;

        setOrder(freshOrder);
        if (freshOrder.vietqr) {
          setVietqr(freshOrder.vietqr);
        }

        if (freshOrder.payment_status === 'paid') {
          clearInterval(interval);
          handleOrderPaidSuccess(freshOrder);
        } else if (freshOrder.status === 'cancelled') {
          clearInterval(interval);
          navigation.replace('OrderDetail', { orderId: freshOrder.id });
        }
      } catch (_) {}
    }, 4000);

    return () => clearInterval(interval);
  }, [orderId, handleOrderPaidSuccess, navigation]);

  const copyText = async (label, value) => {
    if (!value) return;
    await Clipboard.setStringAsync(String(value));
    setCopiedField(label);
    setTimeout(() => setCopiedField(null), 2000);
  };

  const handleConfirmTransferred = async () => {
    if (!orderId) return;
    setSubmitting(true);
    setErrorMsg(null);

    try {
      const res = await api.post(`/customer/orders/${orderId}/confirm-transfer`);
      const updatedOrder = res.data?.order ?? res.data?.data?.order;
      if (updatedOrder) {
        setOrder(updatedOrder);
        if (updatedOrder.payment_status === 'paid') {
          await handleOrderPaidSuccess(updatedOrder);
          return;
        }
      }
      notifyMessage(
        'Đã gửi thông báo chuyển khoản',
        'Thu ngân / Pha chế đang kiểm tra biến động số dư. Màn hình sẽ tự động chuyển ngay khi được duyệt!'
      );
    } catch (err) {
      setErrorMsg(getApiErrorMessage(err, 'Không thể gửi xác nhận chuyển khoản.'));
    } finally {
      setSubmitting(false);
    }
  };

  const handleCancelOrder = () => {
    if (!orderId) return;
    confirmAction({
      title: 'Hủy đơn hàng?',
      message: 'Nếu hủy đơn chưa thanh toán, Voucher đã chọn (nếu có) sẽ được hoàn lại vào ví của bạn.',
      confirmText: 'Hủy đơn',
      destructive: true,
      onConfirm: async () => {
        setSubmitting(true);
        try {
          await api.post(`/customer/orders/${orderId}/cancel`, {
            reason: 'Khách hàng hủy tại màn hình VietQR',
          });
          await refreshProfile().catch(() => {});
          navigation.replace('MainTabs', { screen: 'Orders' });
        } catch (err) {
          setErrorMsg(getApiErrorMessage(err, 'Không thể hủy đơn hàng này.'));
        } finally {
          setSubmitting(false);
        }
      },
    });
  };

  const mm = String(Math.floor(secondsLeft / 60)).padStart(2, '0');
  const ss = String(secondsLeft % 60).padStart(2, '0');
  const qrUrlWithBust = vietqr?.qr_url
    ? `${vietqr.qr_url}${qrReloadKey > 0 ? `&_r=${qrReloadKey}` : ''}`
    : null;

  const locationText =
    order?.order_type === 'takeaway'
      ? 'Mang đi (Takeaway)'
      : `Bàn số ${order?.table?.table_number || '-'}`;

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.background }]}>
      <View style={styles.header}>
        <Pressable
          onPress={() => navigation.replace('OrderDetail', { orderId })}
          style={styles.backBtn}
        >
          <Ionicons name="arrow-back" size={22} color={theme.foreground} />
        </Pressable>
        <Text style={[styles.headerTitle, { color: theme.foreground }]}>
          Thanh toán VietQR Napas 247
        </Text>
        {order?.payment_status === 'pending_verification' ? (
          <View style={[styles.timerPill, { backgroundColor: '#DCFCE7' }]}>
            <Text style={[styles.timerText, { color: '#15803D' }]}>Đang duyệt</Text>
          </View>
        ) : (
          <View style={[styles.timerPill, { backgroundColor: '#FEF3C7' }]}>
            <Ionicons name="time-outline" size={16} color="#B45309" />
            <Text style={styles.timerText}>{mm}:{ss}</Text>
          </View>
        )}
      </View>

      <ScrollView contentContainerStyle={styles.container}>
        <Card style={styles.summaryTop}>
          {order?.queue_number ? (
            <View style={styles.queueBadge}>
              <Text style={styles.queueBadgeText}>
                SỐ THỨ TỰ #{String(order.queue_number).padStart(2, '0')}
              </Text>
            </View>
          ) : null}

          <Text style={[styles.orderMeta, { color: theme.mutedForeground }]}>
            Mã đơn: {order?.order_code} - {locationText}
          </Text>
          <Text style={[styles.amountBig, { color: theme.accent }]}>
            {formatVnd(vietqr?.amount ?? order?.final_amount ?? 0)}
          </Text>
          {order?.payment_status === 'pending_verification' ? (
            <View style={styles.verifyingBadge}>
              <ActivityIndicator size="small" color="#B45309" />
              <Text style={styles.verifyingBadgeText}>
                Đang chờ Thu ngân xác nhận chuyển khoản...
              </Text>
            </View>
          ) : null}
        </Card>

        {errorMsg ? (
          <View style={[styles.errBanner, { borderColor: theme.destructive }]}>
            <Text style={{ color: theme.destructive, fontWeight: '600', fontSize: 15 }}>{errorMsg}</Text>
          </View>
        ) : null}

        {/* Khung ảnh Mã VietQR thật nền trắng bo góc */}
        <Card style={styles.qrWrapperCard}>
          <Text style={[styles.qrInstruction, { color: theme.cardForeground }]}>
            Mở App Ngân hàng bất kỳ và quét mã VietQR dưới đây
          </Text>

          <View style={styles.whiteQrBox}>
            {qrLoading ? (
              <ActivityIndicator
                size="large"
                color="#6F4E37"
                style={styles.qrSpinner}
              />
            ) : null}
            {qrUrlWithBust ? (
              <Image
                key={qrUrlWithBust}
                source={{ uri: qrUrlWithBust }}
                style={styles.qrImage}
                resizeMode="contain"
                onLoadStart={() => setQrLoading(true)}
                onLoadEnd={() => setQrLoading(false)}
                onError={() => setQrLoading(false)}
              />
            ) : null}
          </View>

          <Pressable
            onPress={() => {
              setQrLoading(true);
              setQrReloadKey((k) => k + 1);
            }}
            style={styles.reloadLink}
          >
            <Ionicons name="refresh" size={18} color={theme.primary} />
            <Text style={{ color: theme.primary, fontWeight: '700', fontSize: 15 }}>
              Tải lại ảnh QR
            </Text>
          </Pressable>
        </Card>

        {/* Thông tin chuyển khoản thủ công + Nút Copy */}
        <Card style={styles.bankCard}>
          <View style={styles.bankRow}>
            <Text style={{ color: theme.mutedForeground, fontSize: 15 }}>Ngân hàng:</Text>
            <Text style={[styles.bankVal, { color: theme.cardForeground }]}>
              {vietqr?.bank_id} - {vietqr?.bank_name}
            </Text>
          </View>

          <View style={styles.bankRow}>
            <Text style={{ color: theme.mutedForeground, fontSize: 15 }}>Chủ tài khoản:</Text>
            <Text style={[styles.bankVal, { color: theme.cardForeground }]}>
              {vietqr?.account_name}
            </Text>
          </View>

          <View style={styles.bankRow}>
            <View style={styles.flex}>
              <Text style={{ color: theme.mutedForeground, fontSize: 15 }}>Số tài khoản:</Text>
              <Text style={[styles.monoBold, { color: theme.cardForeground }]}>
                {vietqr?.account_no}
              </Text>
            </View>
            <Pressable
              onPress={() => copyText('account', vietqr?.account_no)}
              style={[styles.copyBtn, { borderColor: theme.primary }]}
            >
              <Ionicons name="copy-outline" size={16} color={theme.primary} />
              <Text style={{ color: theme.primary, fontWeight: '700', fontSize: 15 }}>
                {copiedField === 'account' ? 'Đã chép' : 'Sao chép'}
              </Text>
            </Pressable>
          </View>

          <View style={styles.bankRow}>
            <View style={styles.flex}>
              <Text style={{ color: theme.mutedForeground, fontSize: 15 }}>
                Nội dung chuyển khoản (chính xác):
              </Text>
              <Text style={[styles.monoBold, { color: '#DC2626' }]}>
                {vietqr?.transfer_content || order?.transfer_content}
              </Text>
            </View>
            <Pressable
              onPress={() =>
                copyText('content', vietqr?.transfer_content || order?.transfer_content)
              }
              style={[styles.copyBtn, { borderColor: theme.primary }]}
            >
              <Ionicons name="copy-outline" size={16} color={theme.primary} />
              <Text style={{ color: theme.primary, fontWeight: '700', fontSize: 15 }}>
                {copiedField === 'content' ? 'Đã chép' : 'Sao chép'}
              </Text>
            </Pressable>
          </View>
        </Card>

        <Button
          title={
            order?.payment_status === 'pending_verification'
              ? 'Đã báo chuyển khoản (Đang chờ duyệt...)'
              : 'Tôi đã chuyển khoản'
          }
          icon="checkmark-done-circle-outline"
          variant="primary"
          loading={submitting}
          disabled={submitting || order?.payment_status === 'pending_verification'}
          onPress={handleConfirmTransferred}
        />

        <Button
          title="Hủy đơn hàng"
          icon="close-circle-outline"
          variant="outline"
          disabled={submitting}
          onPress={handleCancelOrder}
        />
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  flex: { flex: 1 },
  header: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 16,
    paddingVertical: 10,
  },
  backBtn: { width: 44, height: 44, alignItems: 'center', justifyContent: 'center' },
  headerTitle: { fontSize: 17, fontWeight: '800' },
  timerPill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    paddingHorizontal: 10,
    minHeight: 34,
    borderRadius: 999,
  },
  timerText: { color: '#B45309', fontWeight: '800', fontSize: 15 },
  container: { padding: 16, gap: 14, paddingBottom: 32 },
  summaryTop: { alignItems: 'center', gap: 6 },
  queueBadge: {
    backgroundColor: '#FDE68A',
    paddingHorizontal: 14,
    paddingVertical: 5,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: '#D97706',
  },
  queueBadgeText: { color: '#4A3222', fontWeight: '900', fontSize: 16 },
  orderMeta: { fontSize: 15, fontWeight: '600' },
  amountBig: { fontSize: 30, fontWeight: '900' },
  verifyingBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    backgroundColor: '#FEF3C7',
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: 999,
    marginTop: 4,
  },
  verifyingBadgeText: { color: '#92400E', fontSize: 15, fontWeight: '700' },
  errBanner: {
    borderWidth: 1,
    borderRadius: 12,
    padding: 12,
    backgroundColor: '#FEE2E2',
  },
  qrWrapperCard: { alignItems: 'center', gap: 12 },
  qrInstruction: { fontSize: 15, fontWeight: '700', textAlign: 'center' },
  whiteQrBox: {
    width: 270,
    height: 310,
    backgroundColor: '#FFFFFF',
    borderRadius: 18,
    padding: 10,
    alignItems: 'center',
    justifyContent: 'center',
    borderWidth: 1,
    borderColor: '#E5E7EB',
  },
  qrSpinner: { position: 'absolute', zIndex: 2 },
  qrImage: { width: '100%', height: '100%' },
  reloadLink: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    minHeight: 44,
    paddingHorizontal: 10,
  },
  bankCard: { gap: 12 },
  bankRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 10,
  },
  bankVal: { fontSize: 15, fontWeight: '700', flex: 1, textAlign: 'right' },
  monoBold: { fontSize: 16, fontWeight: '800', marginTop: 2 },
  copyBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    borderWidth: 1,
    borderRadius: 8,
    paddingHorizontal: 12,
    minHeight: 44,
  },
});

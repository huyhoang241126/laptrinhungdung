import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  Pressable,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useFocusEffect } from '@react-navigation/native';
import { Ionicons } from '@expo/vector-icons';
import Button from '../components/Button';
import Card from '../components/Card';
import { ErrorState, LoadingState } from '../components/StateViews';
import { useAuth } from '../context/AuthContext';
import { useTheme } from '../context/ThemeContext';
import api from '../services/api';
import { confirmAction } from '../utils/alert';
import { getApiErrorMessage } from '../utils/errors';
import { formatDateTime, formatVnd } from '../utils/format';

const STEPS = [
  { key: 'payment', label: 'Thanh toán', icon: 'card-outline' },
  { key: 'waiting', label: 'Chờ pha chế', icon: 'hourglass-outline' },
  { key: 'preparing', label: 'Đang pha chế', icon: 'cafe-outline' },
  { key: 'served', label: 'Đã lên món', icon: 'checkmark-done-outline' },
];

function computeCurrentStepIndex(order) {
  if (!order || order.status === 'cancelled') return -1;
  if (order.payment_status !== 'paid') return 0;
  if (order.preparation_status === 'served' || order.status === 'completed') return 3;
  if (order.preparation_status === 'preparing') return 2;
  return 1;
}

export function getPaymentMethodStamp(order) {
  if (!order) return '';
  if (order.payment_status === 'refunded') {
    return 'ĐÃ HOÀN TIỀN';
  }
  if (order.payment_status === 'paid') {
    if (order.payment?.payment_method === 'voucher' || order.final_amount === 0) {
      return 'ĐỔI VOUCHER MIỄN PHÍ 0Đ';
    }
    if (order.payment?.payment_method === 'cash' || order.payment_method === 'cash') {
      return 'ĐÃ THANH TOÁN TIỀN MẶT';
    }
    return 'ĐÃ THANH TOÁN VIETQR';
  }
  if (order.payment_status === 'pending_verification') {
    return 'ĐANG CHỜ DUYỆT VIETQR';
  }
  if (order.payment_method === 'pending_cash') {
    return 'CHỜ THU TIỀN MẶT TẠI QUẦY';
  }
  return 'CHỜ THANH TOÁN VIETQR';
}

export default function OrderDetailScreen({ route, navigation }) {
  const theme = useTheme();
  const { refreshProfile } = useAuth();
  const orderId = route.params?.orderId;

  const [order, setOrder] = useState(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [cancelling, setCancelling] = useState(false);
  const [errorMsg, setErrorMsg] = useState(null);
  const loadedOrderIdRef = useRef(null);

  const loadOrder = useCallback(
    async ({ silent = false } = {}) => {
      if (!orderId) return;
      if (!silent) setLoading(true);
      setErrorMsg(null);
      try {
        const res = await api.get(`/customer/orders/${orderId}`);
        const data = res.data?.data ?? res.data;
        loadedOrderIdRef.current = orderId;
        setOrder(data);
      } catch (err) {
        if (!silent) {
          setErrorMsg(getApiErrorMessage(err, 'Không thể tải chi tiết đơn hàng.'));
        }
      } finally {
        if (!silent) setLoading(false);
        setRefreshing(false);
      }
    },
    [orderId]
  );

  useFocusEffect(
    useCallback(() => {
      let cancelled = false;
      Promise.resolve().then(() => {
        if (!cancelled) {
          loadOrder({ silent: loadedOrderIdRef.current === orderId });
        }
      });
      return () => {
        cancelled = true;
      };
    }, [loadOrder, orderId])
  );

  const orderStatus = order?.status;
  const prepStatus = order?.preparation_status;

  useEffect(() => {
    if (!orderId || orderStatus === 'cancelled' || prepStatus === 'served') {
      return undefined;
    }

    const timer = setInterval(() => {
      loadOrder({ silent: true });
    }, 5000);

    return () => clearInterval(timer);
  }, [orderId, orderStatus, prepStatus, loadOrder]);

  const handleCancelOrder = () => {
    if (!order) return;
    confirmAction({
      title: 'Hủy đơn hàng?',
      message: 'Đơn chưa thanh toán sẽ được hủy và hoàn lại Voucher vào ví (nếu có).',
      confirmText: 'Xác nhận hủy',
      destructive: true,
      onConfirm: async () => {
        setCancelling(true);
        try {
          await api.post(`/customer/orders/${order.id}/cancel`, {
            reason: 'Khách hàng hủy đơn từ chi tiết đơn hàng',
          });
          await refreshProfile().catch(() => {});
          await loadOrder({ silent: true });
        } catch (err) {
          setErrorMsg(getApiErrorMessage(err, 'Không thể hủy đơn hàng.'));
        } finally {
          setCancelling(false);
        }
      },
    });
  };

  if (loading && !order) {
    return (
      <SafeAreaView style={[styles.safe, { backgroundColor: theme.background }]}>
        <LoadingState message="Đang tải chi tiết đơn hàng..." />
      </SafeAreaView>
    );
  }

  const activeStep = computeCurrentStepIndex(order);
  const locationLabel =
    order?.order_type === 'takeaway'
      ? 'Mang đi (Takeaway)'
      : `Bàn số ${order?.table?.table_number || '-'}`;

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.background }]}>
      <View style={styles.header}>
        <Pressable
          onPress={() => {
            if (navigation.canGoBack()) {
              navigation.goBack();
            } else {
              navigation.replace('MainTabs', { screen: 'Orders' });
            }
          }}
          style={styles.backBtn}
        >
          <Ionicons name="arrow-back" size={22} color={theme.foreground} />
        </Pressable>
        <Text style={[styles.headerTitle, { color: theme.foreground }]}>
          Tiến trình & Hóa đơn Điện tử
        </Text>
        <View style={{ width: 44 }} />
      </View>

      {errorMsg && !order ? (
        <View style={{ padding: 16 }}>
          <ErrorState title="Lỗi" message={errorMsg} onRetry={() => loadOrder()} />
        </View>
      ) : order ? (
        <ScrollView
          contentContainerStyle={styles.container}
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => {
                setRefreshing(true);
                loadOrder({ silent: true });
              }}
              tintColor={theme.primary}
            />
          }
        >
          {/* Khung hiển thị lớn Số thứ tự trong ngày */}
          {order.queue_number ? (
            <Card style={[styles.queueHeroCard, { backgroundColor: theme.primary }]}>
              <Text style={styles.queueHeroSub}>SỐ THỨ TỰ PHỤC VỤ TRONG NGÀY</Text>
              <Text style={styles.queueHeroNum}>
                #{String(order.queue_number).padStart(2, '0')}
              </Text>
              <Text style={styles.queueHeroMeta}>
                {locationLabel}
                {order.estimated_wait_minutes != null &&
                order.status !== 'cancelled' &&
                order.preparation_status !== 'served'
                  ? ` - Dự kiến chờ khoảng ${order.estimated_wait_minutes} phút`
                  : ''}
              </Text>
            </Card>
          ) : null}

          {/* Thanh tiến trình 4 bước */}
          <Card style={styles.card}>
            <Text style={[styles.sectionTitle, { color: theme.cardForeground }]}>
              Trạng thái Đơn hàng ({order.order_code})
            </Text>

            {order.status === 'cancelled' ? (
              <View style={styles.cancelledBanner}>
                <Ionicons name="close-circle" size={24} color="#DC2626" />
                <View style={{ flex: 1 }}>
                  <Text style={styles.cancelledTitle}>
                    {order.payment_status === 'refunded'
                      ? 'Đơn hàng đã hủy & hoàn tiền'
                      : 'Đơn hàng đã hủy'}
                  </Text>
                  <Text style={styles.cancelledSub}>
                    Lý do: {order.cancel_reason || 'Khách hàng hủy đơn'}
                  </Text>
                </View>
              </View>
            ) : (
              <View style={styles.stepperWrap}>
                {STEPS.map((st, idx) => {
                  const done = idx < activeStep || (idx === 3 && activeStep === 3);
                  const current = idx === activeStep && activeStep < 3;
                  const circleBg = done
                    ? '#16A34A'
                    : current
                      ? theme.primary
                      : theme.muted;
                  const iconColor = done || current ? '#FFFFFF' : theme.mutedForeground;

                  return (
                    <View key={st.key} style={styles.stepItem}>
                      <View style={[styles.stepCircle, { backgroundColor: circleBg }]}>
                        <Ionicons
                          name={done ? 'checkmark' : st.icon}
                          size={18}
                          color={iconColor}
                        />
                      </View>
                      <Text
                        style={[
                          styles.stepLabel,
                          {
                            color: done || current ? theme.cardForeground : theme.mutedForeground,
                            fontWeight: done || current ? '800' : '500',
                          },
                        ]}
                      >
                        {st.label}
                      </Text>
                    </View>
                  );
                })}
              </View>
            )}

            {order.payment_status !== 'paid' &&
            order.payment_status !== 'refunded' &&
            order.status !== 'cancelled' ? (
              <View style={styles.unpaidActions}>
                {order.payment_status === 'pending_verification' ? (
                  <View style={styles.verifyingNoticeBox}>
                    <Ionicons name="time-outline" size={22} color="#B45309" />
                    <Text style={styles.verifyingNoticeText}>
                      Bạn đã báo chuyển khoản VietQR. Thu ngân đang xác nhận thanh toán — vui lòng chờ, không cần chuyển khoản lại.
                    </Text>
                  </View>
                ) : order.payment_method === 'pending_cash' ? (
                  <View style={styles.cashNoticeBox}>
                    <Ionicons name="cash-outline" size={22} color="#15803D" />
                    <Text style={styles.cashNoticeText}>
                      Vui lòng đọc Số thứ tự #{String(order.queue_number || order.id).padStart(2, '0')} và thanh toán tiền mặt {formatVnd(order.final_amount)} tại quầy thu ngân.
                    </Text>
                  </View>
                ) : (
                  <Button
                    title="Mở Mã VietQR Để Thanh Toán"
                    icon="qr-code-outline"
                    variant="primary"
                    onPress={() =>
                      navigation.navigate('PaymentQr', {
                        order,
                        vietqr: order.vietqr,
                      })
                    }
                  />
                )}
                <Button
                  title="Hủy đơn hàng này"
                  variant="outline"
                  loading={cancelling}
                  disabled={cancelling}
                  onPress={handleCancelOrder}
                />
              </View>
            ) : null}
          </Card>

          {/* Hóa đơn điện tử chi tiết */}
          <Card style={styles.invoiceCard}>
            <View style={styles.invoiceHeader}>
              <Text style={[styles.invoiceBrand, { color: theme.primary }]}>
                COFFEE SHOP QR POS
              </Text>
              <Text style={[styles.invoiceTitle, { color: theme.cardForeground }]}>
                HÓA ĐƠN ĐIỆN TỬ
              </Text>
              <Text style={{ color: theme.mutedForeground, fontSize: 15 }}>
                {locationLabel} - {formatDateTime(order.order_date)}
              </Text>
            </View>

            <View style={styles.dashed} />

            {(order.items || []).map((item) => (
              <View key={item.id} style={styles.itemRow}>
                <View style={{ flex: 1 }}>
                  <Text style={[styles.itemName, { color: theme.cardForeground }]}>
                    {item.quantity}x {item.product_name}
                  </Text>
                  {(item.options || []).map((opt, idx) => (
                    <Text
                      key={`${item.id}_opt_${opt.id || idx}`}
                      style={{ color: theme.mutedForeground, fontSize: 15, marginTop: 2 }}
                    >
                      + {opt.option_name}
                      {Number(opt.extra_price || 0) > 0
                        ? ` (+${formatVnd(opt.extra_price)})`
                        : ''}
                    </Text>
                  ))}
                  {item.note ? (
                    <Text style={{ color: theme.destructive, fontSize: 15, fontWeight: '600', marginTop: 2 }}>
                      Ghi chú: {item.note}
                    </Text>
                  ) : null}
                </View>
                <Text style={[styles.itemAmount, { color: theme.cardForeground }]}>
                  {formatVnd(item.amount)}
                </Text>
              </View>
            ))}

            <View style={styles.dashed} />

            <View style={styles.rowBetween}>
              <Text style={{ color: theme.mutedForeground, fontSize: 15 }}>Tạm tính:</Text>
              <Text style={{ color: theme.cardForeground, fontWeight: '700', fontSize: 15 }}>
                {formatVnd(order.total_amount)}
              </Text>
            </View>

            <View style={styles.rowBetween}>
              <Text style={{ color: theme.mutedForeground, fontSize: 15 }}>
                Giảm giá Voucher
                {order.customer_voucher?.voucher?.code
                  ? ` (${order.customer_voucher.voucher.code})`
                  : ''}
                :
              </Text>
              <Text style={{ color: theme.destructive, fontWeight: '700', fontSize: 15 }}>
                -{formatVnd(order.discount_amount)}
              </Text>
            </View>

            <View style={styles.rowBetween}>
              <Text style={[styles.totalLabel, { color: theme.cardForeground }]}>
                TỔNG THANH TOÁN:
              </Text>
              <Text style={[styles.totalVal, { color: '#16A34A' }]}>
                {formatVnd(order.final_amount)}
              </Text>
            </View>

            {order.payment && order.payment.payment_method === 'cash' ? (
              <>
                <View style={styles.rowBetween}>
                  <Text style={{ color: theme.mutedForeground, fontSize: 15 }}>
                    Tiền khách đưa:
                  </Text>
                  <Text style={{ color: theme.cardForeground, fontWeight: '700', fontSize: 15 }}>
                    {formatVnd(order.payment.amount_received)}
                  </Text>
                </View>
                <View style={styles.rowBetween}>
                  <Text style={{ color: theme.mutedForeground, fontSize: 15 }}>
                    Tiền thừa nhận lại:
                  </Text>
                  <Text style={{ color: '#15803D', fontWeight: '700', fontSize: 15 }}>
                    {formatVnd(order.payment.change_amount)}
                  </Text>
                </View>
              </>
            ) : null}

            <View style={styles.rowBetween}>
              <Text style={{ color: theme.mutedForeground, fontSize: 15 }}>
                Trạng thái thanh toán:
              </Text>
              <Text style={{ color: theme.primary, fontWeight: '800', fontSize: 15 }}>
                {getPaymentMethodStamp(order)}
              </Text>
            </View>

            {order.refund ? (
              <View style={styles.refundInfoBox}>
                <Text style={styles.refundInfoTitle}>
                  Đã ghi nhận hoàn tiền {formatVnd(order.refund.amount)}
                </Text>
                <Text style={styles.refundInfoSub}>
                  Lý do: {order.refund.reason}
                </Text>
              </View>
            ) : null}

            {order.points_earned > 0 && order.payment_status !== 'refunded' ? (
              <View style={styles.rowBetween}>
                <Text style={{ color: theme.mutedForeground, fontSize: 15 }}>
                  Điểm tích lũy cộng thêm:
                </Text>
                <Text style={{ color: '#16A34A', fontWeight: '800', fontSize: 15 }}>
                  +{order.points_earned} điểm
                </Text>
              </View>
            ) : null}
          </Card>
        </ScrollView>
      ) : null}
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  header: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 16,
    paddingVertical: 10,
  },
  backBtn: { width: 44, height: 44, alignItems: 'center', justifyContent: 'center' },
  headerTitle: { fontSize: 18, fontWeight: '800' },
  container: { padding: 16, gap: 14, paddingBottom: 32 },
  queueHeroCard: {
    alignItems: 'center',
    paddingVertical: 18,
    gap: 4,
  },
  queueHeroSub: {
    color: 'rgba(255,255,255,0.85)',
    fontSize: 13,
    fontWeight: '800',
    letterSpacing: 0.8,
  },
  queueHeroNum: {
    color: '#FDE68A',
    fontSize: 38,
    fontWeight: '900',
  },
  queueHeroMeta: {
    color: '#FFFFFF',
    fontSize: 15,
    fontWeight: '700',
    textAlign: 'center',
  },
  card: { gap: 14 },
  sectionTitle: { fontSize: 16, fontWeight: '800' },
  stepperWrap: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    paddingVertical: 6,
  },
  stepItem: { flex: 1, alignItems: 'center', gap: 6 },
  stepCircle: {
    width: 40,
    height: 40,
    borderRadius: 20,
    alignItems: 'center',
    justifyContent: 'center',
  },
  stepLabel: { fontSize: 13, textAlign: 'center' },
  cancelledBanner: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    backgroundColor: '#FEE2E2',
    padding: 12,
    borderRadius: 12,
  },
  cancelledTitle: { color: '#991B1B', fontWeight: '800', fontSize: 15 },
  cancelledSub: { color: '#B91C1C', fontSize: 15 },
  unpaidActions: { gap: 10 },
  verifyingNoticeBox: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    backgroundColor: '#FEF3C7',
    padding: 12,
    borderRadius: 12,
  },
  verifyingNoticeText: {
    flex: 1,
    color: '#92400E',
    fontSize: 15,
    fontWeight: '700',
    lineHeight: 21,
  },
  cashNoticeBox: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    backgroundColor: '#DCFCE7',
    padding: 12,
    borderRadius: 12,
  },
  cashNoticeText: {
    flex: 1,
    color: '#166534',
    fontSize: 15,
    fontWeight: '700',
    lineHeight: 21,
  },
  invoiceCard: { gap: 10, padding: 18 },
  invoiceHeader: { alignItems: 'center', gap: 3 },
  invoiceBrand: { fontSize: 13, fontWeight: '800', letterSpacing: 1 },
  invoiceTitle: { fontSize: 19, fontWeight: '900' },
  dashed: {
    borderBottomWidth: 1,
    borderStyle: 'dashed',
    borderColor: '#9CA3AF',
    marginVertical: 4,
  },
  itemRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'flex-start',
    gap: 10,
    paddingVertical: 3,
  },
  itemName: { fontSize: 15, fontWeight: '700' },
  itemAmount: { fontSize: 15, fontWeight: '700' },
  rowBetween: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  totalLabel: { fontSize: 16, fontWeight: '800' },
  totalVal: { fontSize: 20, fontWeight: '900' },
  refundInfoBox: {
    backgroundColor: '#FEE2E2',
    borderRadius: 10,
    padding: 10,
    gap: 2,
  },
  refundInfoTitle: { color: '#991B1B', fontSize: 15, fontWeight: '800' },
  refundInfoSub: { color: '#B91C1C', fontSize: 15 },
});

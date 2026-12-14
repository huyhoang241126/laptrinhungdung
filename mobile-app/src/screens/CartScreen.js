import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import {
  Modal,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import Button from '../components/Button';
import Card from '../components/Card';
import { useAuth } from '../context/AuthContext';
import { useCart } from '../context/CartContext';
import { useTheme } from '../context/ThemeContext';
import api from '../services/api';
import { notifyMessage } from '../utils/alert';
import { getApiErrorMessage } from '../utils/errors';
import { formatVnd } from '../utils/format';
import { generateIdempotencyKey } from '../utils/idempotency';

export default function CartScreen({ navigation }) {
  const theme = useTheme();
  const { refreshProfile } = useAuth();
  const {
    activeTable,
    orderType,
    setOrderType,
    items,
    subtotal,
    selectedCustomerVoucher,
    setSelectedCustomerVoucher,
    updateQuantity,
    removeItem,
    clearCart,
  } = useCart();

  const [paymentMethod, setPaymentMethod] = useState('vietqr');
  const [unusedVouchers, setUnusedVouchers] = useState([]);
  const [voucherModalOpen, setVoucherModalOpen] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [errorMsg, setErrorMsg] = useState(null);

  const loadMyUnusedVouchers = useCallback(async () => {
    try {
      const res = await api.get('/customer/my-vouchers', {
        params: { status: 'unused' },
      });
      setUnusedVouchers(res.data?.data ?? res.data ?? []);
    } catch (_) {}
  }, []);

  useEffect(() => {
    let cancelled = false;
    Promise.resolve().then(() => {
      if (!cancelled) {
        loadMyUnusedVouchers();
      }
    });
    return () => {
      cancelled = true;
    };
  }, [loadMyUnusedVouchers]);

  const pricing = useMemo(() => {
    const voucher = selectedCustomerVoucher?.voucher;
    if (!voucher) {
      return {
        adjustedSubtotal: subtotal,
        discount: 0,
        finalAmount: subtotal,
        extraFreeProduct: null,
        minOrderError: null,
      };
    }

    if (subtotal < Number(voucher.min_order_amount || 0)) {
      return {
        adjustedSubtotal: subtotal,
        discount: 0,
        finalAmount: subtotal,
        extraFreeProduct: null,
        minOrderError: `Đơn tối thiểu ${formatVnd(voucher.min_order_amount)} để áp dụng mã ${voucher.code}`,
      };
    }

    if (voucher.type === 'fixed') {
      const disc = Math.min(subtotal, Number(voucher.discount_value || 0));
      return {
        adjustedSubtotal: subtotal,
        discount: disc,
        finalAmount: Math.max(0, subtotal - disc),
        extraFreeProduct: null,
        minOrderError: null,
      };
    }

    if (voucher.type === 'percent') {
      let disc = Math.floor((subtotal * Number(voucher.discount_value || 0)) / 100);
      if (voucher.max_discount && Number(voucher.max_discount) > 0) {
        disc = Math.min(disc, Number(voucher.max_discount));
      }
      disc = Math.min(subtotal, disc);
      return {
        adjustedSubtotal: subtotal,
        discount: disc,
        finalAmount: Math.max(0, subtotal - disc),
        extraFreeProduct: null,
        minOrderError: null,
      };
    }

    if (voucher.type === 'free_item' && voucher.free_product) {
      const fp = voucher.free_product;
      const fpPrice = Number(fp.price || 0);
      const inCart = items.some((row) => Number(row.product.id) === Number(fp.id));
      if (inCart) {
        const disc = Math.min(subtotal, fpPrice);
        return {
          adjustedSubtotal: subtotal,
          discount: disc,
          finalAmount: Math.max(0, subtotal - disc),
          extraFreeProduct: null,
          minOrderError: null,
        };
      }
      return {
        adjustedSubtotal: subtotal + fpPrice,
        discount: fpPrice,
        finalAmount: subtotal,
        extraFreeProduct: fp,
        minOrderError: null,
      };
    }

    return {
      adjustedSubtotal: subtotal,
      discount: 0,
      finalAmount: subtotal,
      extraFreeProduct: null,
      minOrderError: null,
    };
  }, [items, subtotal, selectedCustomerVoucher]);

  const isLocationReady =
    orderType === 'takeaway' || Boolean(activeTable?.qr_token);

  const canCheckout =
    isLocationReady &&
    !pricing.minOrderError &&
    (items.length > 0 ||
      (selectedCustomerVoucher?.voucher?.type === 'free_item' &&
        Boolean(selectedCustomerVoucher?.voucher?.free_product)));

  const submittingRef = useRef(false);
  const checkoutAttemptRef = useRef({ signature: '', key: '' });

  // Reset key khi nội dung giỏ hàng, bàn, hình thức hoặc voucher thay đổi
  useEffect(() => {
    checkoutAttemptRef.current = { signature: '', key: '' };
  }, [items, orderType, paymentMethod, selectedCustomerVoucher?.id, activeTable?.qr_token]);

  const handlePlaceOrder = async () => {
    if (submittingRef.current || submitting) return;

    setErrorMsg(null);
    if (orderType === 'dine_in' && !activeTable?.qr_token) {
      setErrorMsg('Vui lòng quét mã QR tại bàn hoặc chuyển sang chế độ Mang đi.');
      return;
    }

    submittingRef.current = true;
    setSubmitting(true);
    try {
      const payload = {
        order_type: orderType,
        qr_token: orderType === 'takeaway' ? null : activeTable.qr_token,
        payment_method: paymentMethod,
        customer_voucher_id: selectedCustomerVoucher ? selectedCustomerVoucher.id : null,
        items: items.map((row) => ({
          product_id: row.product.id,
          quantity: row.quantity,
          note: row.note || null,
          option_ids: Array.isArray(row.optionIds) ? row.optionIds : [],
        })),
      };

      const signature = JSON.stringify(payload);
      if (checkoutAttemptRef.current.signature !== signature || !checkoutAttemptRef.current.key) {
        checkoutAttemptRef.current = {
          signature,
          key: generateIdempotencyKey(),
        };
      }

      const res = await api.post('/customer/orders', payload, {
        headers: {
          'Idempotency-Key': checkoutAttemptRef.current.key,
        },
      });
      const createdOrder = res.data?.order ?? res.data?.data?.order;
      const vietqr = res.data?.vietqr ?? res.data?.data?.vietqr ?? null;

      checkoutAttemptRef.current = { signature: '', key: '' };
      clearCart();

      const sttLabel = createdOrder?.queue_number
        ? `#${String(createdOrder.queue_number).padStart(2, '0')}`
        : createdOrder?.order_code;

      if (createdOrder?.payment_status === 'paid' || Number(createdOrder?.final_amount) === 0) {
        await refreshProfile().catch(() => {});
        notifyMessage(
          'Đặt món miễn phí 0đ thành công!',
          `Số thứ tự ${sttLabel} đã chuyển thẳng tới quầy pha chế.`
        );
        navigation.replace('OrderDetail', { orderId: createdOrder.id });
        return;
      }

      if (createdOrder?.payment_method === 'pending_cash') {
        notifyMessage(
          `Đặt đơn thành công (STT ${sttLabel})`,
          'Vui lòng đọc Số thứ tự và thanh toán tiền mặt tại quầy thu ngân để bắt đầu pha chế.'
        );
        navigation.replace('OrderDetail', { orderId: createdOrder.id });
        return;
      }

      navigation.replace('PaymentQr', {
        order: createdOrder,
        vietqr,
      });
    } catch (err) {
      setErrorMsg(getApiErrorMessage(err, 'Không thể tạo đơn hàng. Vui lòng thử lại.'));
    } finally {
      submittingRef.current = false;
      setSubmitting(false);
    }
  };

  const checkoutButtonTitle = () => {
    if (pricing.finalAmount === 0 && canCheckout) {
      return 'Xác nhận Đổi Món Free 0đ';
    }
    if (paymentMethod === 'pending_cash') {
      return 'Đặt đơn & Trả tiền mặt tại quầy';
    }
    return 'Đặt món & Thanh toán VietQR';
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.background }]}>
      <View style={styles.header}>
        <Pressable onPress={() => navigation.goBack()} style={styles.backBtn}>
          <Ionicons name="arrow-back" size={22} color={theme.foreground} />
        </Pressable>
        <Text style={[styles.headerTitle, { color: theme.foreground }]}>
          Giỏ hàng & Thanh toán
        </Text>
        <View style={{ width: 44 }} />
      </View>

      <ScrollView contentContainerStyle={styles.container}>
        {/* Chọn hình thức phục vụ: Dùng tại bàn hoặc Mang đi */}
        <Card style={styles.card}>
          <Text style={[styles.sectionTitle, { color: theme.cardForeground }]}>
            Hình thức phục vụ
          </Text>
          <View style={styles.modeRow}>
            <Pressable
              onPress={() => setOrderType('dine_in')}
              style={[
                styles.modeOption,
                {
                  borderColor: orderType === 'dine_in' ? theme.primary : theme.border,
                  backgroundColor: orderType === 'dine_in' ? theme.muted : theme.background,
                },
              ]}
            >
              <Ionicons
                name="restaurant-outline"
                size={20}
                color={orderType === 'dine_in' ? theme.primary : theme.mutedForeground}
              />
              <Text
                style={{
                  color: orderType === 'dine_in' ? theme.primary : theme.cardForeground,
                  fontWeight: '800',
                  fontSize: 15,
                }}
              >
                Dùng tại bàn
              </Text>
            </Pressable>

            <Pressable
              onPress={() => setOrderType('takeaway')}
              style={[
                styles.modeOption,
                {
                  borderColor: orderType === 'takeaway' ? theme.primary : theme.border,
                  backgroundColor: orderType === 'takeaway' ? theme.muted : theme.background,
                },
              ]}
            >
              <Ionicons
                name="bag-handle-outline"
                size={20}
                color={orderType === 'takeaway' ? theme.primary : theme.mutedForeground}
              />
              <Text
                style={{
                  color: orderType === 'takeaway' ? theme.primary : theme.cardForeground,
                  fontWeight: '800',
                  fontSize: 15,
                }}
              >
                Mang đi
              </Text>
            </Pressable>
          </View>

          {orderType === 'takeaway' ? (
            <View style={[styles.takeawayInfoBox, { backgroundColor: '#DCFCE7' }]}>
              <Ionicons name="checkmark-circle" size={20} color="#15803D" />
              <Text style={{ color: '#166534', fontSize: 15, fontWeight: '600', flex: 1 }}>
                Đơn mang đi không cần quét QR bàn. Nhận nước tại quầy theo Số thứ tự.
              </Text>
            </View>
          ) : !activeTable ? (
            <View style={styles.noTableWrap}>
              <Text style={[styles.warnText, { color: theme.cardForeground }]}>
                Bạn chưa quét mã QR tại bàn. Hãy quét QR hoặc chọn chế độ Mang đi ở trên.
              </Text>
              <Button
                title="Quét Mã QR Tại Bàn Ngay"
                icon="qr-code-outline"
                variant="primary"
                onPress={() => navigation.navigate('QrScanner')}
              />
            </View>
          ) : (
            <View style={styles.rowBetween}>
              <View style={styles.rowGap}>
                <Ionicons name="location" size={22} color={theme.accent} />
                <Text style={[styles.tableText, { color: theme.cardForeground }]}>
                  Phục vụ tại: Bàn số {activeTable.table_number}
                </Text>
              </View>
              <Pressable onPress={() => navigation.navigate('QrScanner')} style={styles.minTouchLink}>
                <Text style={{ color: theme.primary, fontWeight: '700', fontSize: 15 }}>Đổi bàn</Text>
              </Pressable>
            </View>
          )}
        </Card>

        {errorMsg ? (
          <View style={[styles.errBox, { borderColor: theme.destructive }]}>
            <Text style={{ color: theme.destructive, fontWeight: '600', fontSize: 15 }}>{errorMsg}</Text>
          </View>
        ) : null}

        {/* Danh sách món trong giỏ */}
        <Card style={styles.card}>
          <Text style={[styles.sectionTitle, { color: theme.cardForeground }]}>
            Món đã chọn ({items.length})
          </Text>

          {items.length === 0 && !pricing.extraFreeProduct ? (
            <View style={styles.emptyCartBox}>
              <Text style={{ color: theme.mutedForeground, textAlign: 'center', fontSize: 15 }}>
                Giỏ hàng đang trống. Bạn có thể thêm đồ uống từ Thực đơn hoặc áp dụng Voucher Món Free 0đ!
              </Text>
              <Button
                title="Quay lại Thực đơn"
                variant="outline"
                onPress={() => navigation.navigate('MainTabs', { screen: 'Menu' })}
              />
            </View>
          ) : (
            items.map((row) => (
              <View
                key={row.key}
                style={[styles.cartItem, { borderBottomColor: theme.border }]}
              >
                <View style={styles.flex}>
                  <Text style={[styles.itemName, { color: theme.cardForeground }]}>
                    {row.product.name}
                  </Text>
                  {(row.selectedOptions || []).map((opt) => (
                    <Text
                      key={`${row.key}_opt_${opt.id}`}
                      style={[styles.itemOption, { color: theme.mutedForeground }]}
                    >
                      + {opt.name}
                      {Number(opt.extra_price || 0) > 0
                        ? ` (+${formatVnd(opt.extra_price)})`
                        : ''}
                    </Text>
                  ))}
                  {row.note ? (
                    <Text style={[styles.itemNote, { color: theme.destructive }]}>
                      Ghi chú: {row.note}
                    </Text>
                  ) : null}
                  <Text style={[styles.itemPrice, { color: theme.primary }]}>
                    {formatVnd((row.unitPrice ?? row.product.price) * row.quantity)}
                  </Text>
                </View>

                <View style={styles.qtyControls}>
                  <Pressable
                    onPress={() => updateQuantity(row.key, row.quantity - 1)}
                    style={[styles.qtyBtn, { borderColor: theme.border }]}
                  >
                    <Ionicons name="remove" size={18} color={theme.foreground} />
                  </Pressable>
                  <Text style={[styles.qtyVal, { color: theme.cardForeground }]}>
                    {row.quantity}
                  </Text>
                  <Pressable
                    onPress={() => updateQuantity(row.key, row.quantity + 1)}
                    style={[styles.qtyBtn, { borderColor: theme.border }]}
                  >
                    <Ionicons name="add" size={18} color={theme.foreground} />
                  </Pressable>
                  <Pressable onPress={() => removeItem(row.key)} style={styles.trashBtn}>
                    <Ionicons name="trash-outline" size={20} color={theme.destructive} />
                  </Pressable>
                </View>
              </View>
            ))
          )}

          {pricing.extraFreeProduct ? (
            <View style={[styles.freeBonusBox, { backgroundColor: '#DCFCE7' }]}>
              <Ionicons name="gift" size={20} color="#15803D" />
              <Text style={styles.freeBonusText}>
                +1x {pricing.extraFreeProduct.name} (Món đổi thưởng miễn phí 0đ)
              </Text>
            </View>
          ) : null}
        </Card>

        {/* Chọn Voucher / Món Free */}
        <Card style={styles.card}>
          <View style={styles.rowBetween}>
            <View style={styles.rowGap}>
              <Ionicons name="ticket" size={20} color={theme.secondary} />
              <Text style={[styles.sectionTitle, { color: theme.cardForeground }]}>
                Voucher / Món Free
              </Text>
            </View>
            <Pressable
              onPress={() => {
                loadMyUnusedVouchers();
                setVoucherModalOpen(true);
              }}
              style={styles.minTouchLink}
            >
              <Text style={{ color: theme.primary, fontWeight: '800', fontSize: 15 }}>
                {selectedCustomerVoucher
                  ? 'Đổi Voucher'
                  : `Chọn (${unusedVouchers.length} mã sẵn dùng)`}
              </Text>
            </Pressable>
          </View>

          {selectedCustomerVoucher ? (
            <View style={[styles.appliedVoucherBox, { backgroundColor: theme.muted, borderColor: theme.primary }]}>
              <View style={styles.flex}>
                <Text style={{ color: theme.primary, fontWeight: '800', fontSize: 15 }}>
                  {selectedCustomerVoucher.voucher?.code} - {selectedCustomerVoucher.voucher?.name}
                </Text>
                {pricing.minOrderError ? (
                  <Text style={{ color: theme.destructive, fontSize: 15, marginTop: 2 }}>
                    {pricing.minOrderError}
                  </Text>
                ) : null}
              </View>
              <Pressable onPress={() => setSelectedCustomerVoucher(null)} style={styles.minTouchLink}>
                <Text style={{ color: theme.destructive, fontWeight: '700', fontSize: 15 }}>Bỏ chọn</Text>
              </Pressable>
            </View>
          ) : (
            <Text style={{ color: theme.mutedForeground, fontSize: 15 }}>
              Chưa chọn mã ưu đãi. Bạn có thể đổi thêm Voucher bằng điểm ở Tab Đổi quà.
            </Text>
          )}
        </Card>

        {/* Chọn Phương thức thanh toán */}
        {pricing.finalAmount > 0 ? (
          <Card style={styles.card}>
            <Text style={[styles.sectionTitle, { color: theme.cardForeground }]}>
              Phương thức thanh toán
            </Text>

            <Pressable
              onPress={() => setPaymentMethod('vietqr')}
              style={[
                styles.payMethodOption,
                {
                  borderColor: paymentMethod === 'vietqr' ? theme.primary : theme.border,
                  backgroundColor: paymentMethod === 'vietqr' ? theme.muted : theme.background,
                },
              ]}
            >
              <Ionicons
                name={paymentMethod === 'vietqr' ? 'radio-button-on' : 'radio-button-off'}
                size={22}
                color={paymentMethod === 'vietqr' ? theme.primary : theme.mutedForeground}
              />
              <View style={styles.flex}>
                <Text style={[styles.payMethodTitle, { color: theme.cardForeground }]}>
                  Chuyển khoản VietQR Napas 247
                </Text>
                <Text style={{ color: theme.mutedForeground, fontSize: 15 }}>
                  Quét mã QR ngân hàng tự động điền đúng số tiền và nội dung
                </Text>
              </View>
            </Pressable>

            <Pressable
              onPress={() => setPaymentMethod('pending_cash')}
              style={[
                styles.payMethodOption,
                {
                  borderColor: paymentMethod === 'pending_cash' ? theme.primary : theme.border,
                  backgroundColor: paymentMethod === 'pending_cash' ? theme.muted : theme.background,
                },
              ]}
            >
              <Ionicons
                name={paymentMethod === 'pending_cash' ? 'radio-button-on' : 'radio-button-off'}
                size={22}
                color={paymentMethod === 'pending_cash' ? theme.primary : theme.mutedForeground}
              />
              <View style={styles.flex}>
                <Text style={[styles.payMethodTitle, { color: theme.cardForeground }]}>
                  Trả tiền mặt tại quầy
                </Text>
                <Text style={{ color: theme.mutedForeground, fontSize: 15 }}>
                  Đặt trước qua ứng dụng và thanh toán tiền mặt trực tiếp với thu ngân
                </Text>
              </View>
            </Pressable>
          </Card>
        ) : null}

        {/* Tổng thanh toán */}
        <Card style={styles.card}>
          <View style={styles.rowBetween}>
            <Text style={{ color: theme.mutedForeground, fontSize: 15 }}>Tạm tính:</Text>
            <Text style={{ color: theme.cardForeground, fontWeight: '700', fontSize: 15 }}>
              {formatVnd(pricing.adjustedSubtotal)}
            </Text>
          </View>
          <View style={styles.rowBetween}>
            <Text style={{ color: theme.mutedForeground, fontSize: 15 }}>Giảm giá Voucher:</Text>
            <Text style={{ color: theme.destructive, fontWeight: '700', fontSize: 15 }}>
              -{formatVnd(pricing.discount)}
            </Text>
          </View>
          <View style={styles.rowBetween}>
            <Text style={[styles.grandLabel, { color: theme.cardForeground }]}>
              TỔNG THANH TOÁN:
            </Text>
            <Text style={[styles.grandValue, { color: theme.accent }]}>
              {formatVnd(pricing.finalAmount)}
            </Text>
          </View>

          <Button
            title={checkoutButtonTitle()}
            icon={paymentMethod === 'pending_cash' && pricing.finalAmount > 0 ? 'cash-outline' : 'qr-code-outline'}
            variant="primary"
            loading={submitting}
            disabled={!canCheckout || submitting}
            onPress={handlePlaceOrder}
          />
        </Card>
      </ScrollView>

      {/* Modal chọn Voucher chưa dùng trong ví */}
      <Modal
        visible={voucherModalOpen}
        transparent
        animationType="slide"
        onRequestClose={() => setVoucherModalOpen(false)}
      >
        <View style={styles.modalBackdrop}>
          <Card style={styles.modalCard}>
            <View style={styles.rowBetween}>
              <Text style={[styles.sectionTitle, { color: theme.cardForeground }]}>
                Ví Voucher Chưa Dùng ({unusedVouchers.length})
              </Text>
              <Pressable onPress={() => setVoucherModalOpen(false)} style={styles.backBtn}>
                <Ionicons name="close" size={24} color={theme.mutedForeground} />
              </Pressable>
            </View>

            <ScrollView style={{ maxHeight: 320 }}>
              {unusedVouchers.length === 0 ? (
                <Text style={{ color: theme.mutedForeground, paddingVertical: 18, textAlign: 'center', fontSize: 15 }}>
                  Bạn chưa có Voucher nào trong ví. Hãy vào Tab Đổi quà để dùng điểm đổi thưởng!
                </Text>
              ) : (
                unusedVouchers.map((cv) => (
                  <Pressable
                    key={cv.id}
                    onPress={() => {
                      setSelectedCustomerVoucher(cv);
                      setVoucherModalOpen(false);
                    }}
                    style={[
                      styles.voucherItem,
                      {
                        borderColor:
                          selectedCustomerVoucher?.id === cv.id ? theme.primary : theme.border,
                        backgroundColor: theme.background,
                      },
                    ]}
                  >
                    <View style={styles.flex}>
                      <Text style={{ color: theme.primary, fontWeight: '800', fontSize: 15 }}>
                        {cv.voucher?.code}
                      </Text>
                      <Text style={{ color: theme.cardForeground, fontWeight: '600', fontSize: 15 }}>
                        {cv.voucher?.name}
                      </Text>
                      <Text style={{ color: theme.mutedForeground, fontSize: 15 }}>
                        Đơn tối thiểu: {formatVnd(cv.voucher?.min_order_amount || 0)}
                      </Text>
                    </View>
                    <Ionicons name="checkmark-circle" size={22} color={theme.primary} />
                  </Pressable>
                ))
              )}
            </ScrollView>

            <Button
              title="Đóng"
              variant="outline"
              onPress={() => setVoucherModalOpen(false)}
            />
          </Card>
        </View>
      </Modal>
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
  minTouchLink: { minHeight: 44, justifyContent: 'center', paddingHorizontal: 4 },
  headerTitle: { fontSize: 19, fontWeight: '800' },
  container: { padding: 16, gap: 14, paddingBottom: 32 },
  modeRow: { flexDirection: 'row', gap: 10 },
  modeOption: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    minHeight: 48,
    borderWidth: 1.5,
    borderRadius: 12,
    paddingHorizontal: 12,
  },
  takeawayInfoBox: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    padding: 10,
    borderRadius: 10,
  },
  noTableWrap: { gap: 10 },
  warnText: { fontSize: 15, fontWeight: '600', lineHeight: 21 },
  tableText: { fontSize: 15, fontWeight: '800' },
  errBox: {
    borderWidth: 1,
    borderRadius: 12,
    padding: 12,
    backgroundColor: '#FEE2E2',
  },
  card: { gap: 12 },
  sectionTitle: { fontSize: 17, fontWeight: '800' },
  emptyCartBox: { gap: 12, paddingVertical: 10 },
  cartItem: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingVertical: 10,
    borderBottomWidth: 1,
    gap: 10,
  },
  itemName: { fontSize: 16, fontWeight: '700' },
  itemOption: { fontSize: 15, marginTop: 2 },
  itemNote: { fontSize: 15, fontWeight: '600', marginTop: 2 },
  itemPrice: { fontSize: 15, fontWeight: '800', marginTop: 4 },
  qtyControls: { flexDirection: 'row', alignItems: 'center', gap: 6 },
  qtyBtn: {
    width: 44,
    height: 44,
    borderRadius: 10,
    borderWidth: 1,
    alignItems: 'center',
    justifyContent: 'center',
  },
  qtyVal: { fontSize: 16, fontWeight: '800', minWidth: 22, textAlign: 'center' },
  trashBtn: { width: 44, height: 44, alignItems: 'center', justifyContent: 'center' },
  freeBonusBox: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    padding: 10,
    borderRadius: 10,
  },
  freeBonusText: { color: '#15803D', fontWeight: '700', flex: 1, fontSize: 15 },
  rowBetween: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    gap: 8,
  },
  rowGap: { flexDirection: 'row', alignItems: 'center', gap: 8, flex: 1 },
  appliedVoucherBox: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    borderWidth: 1,
    borderRadius: 12,
    padding: 10,
    gap: 10,
  },
  payMethodOption: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    borderWidth: 1.5,
    borderRadius: 12,
    padding: 12,
    minHeight: 54,
  },
  payMethodTitle: { fontSize: 16, fontWeight: '800' },
  grandLabel: { fontSize: 16, fontWeight: '800' },
  grandValue: { fontSize: 21, fontWeight: '900' },
  modalBackdrop: {
    flex: 1,
    backgroundColor: 'rgba(0,0,0,0.55)',
    justifyContent: 'flex-end',
  },
  modalCard: {
    borderBottomLeftRadius: 0,
    borderBottomRightRadius: 0,
    padding: 20,
    gap: 12,
  },
  voucherItem: {
    flexDirection: 'row',
    alignItems: 'center',
    borderWidth: 1.5,
    borderRadius: 12,
    padding: 12,
    marginBottom: 8,
    gap: 10,
    minHeight: 52,
  },
});

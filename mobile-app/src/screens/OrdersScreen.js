import React, { useCallback, useState } from 'react';
import {
  FlatList,
  Pressable,
  RefreshControl,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useFocusEffect } from '@react-navigation/native';
import { Ionicons } from '@expo/vector-icons';
import Card from '../components/Card';
import { EmptyState, ErrorState, LoadingState } from '../components/StateViews';
import { useTheme } from '../context/ThemeContext';
import api from '../services/api';
import { getApiErrorMessage } from '../utils/errors';
import { formatDateTime, formatVnd } from '../utils/format';

function getOrderBadge(order) {
  if (order.payment_status === 'refunded') {
    return { label: 'Đã hoàn tiền', bg: '#FEE2E2', fg: '#991B1B' };
  }
  if (order.status === 'cancelled') {
    return { label: 'Đã hủy', bg: '#F3F4F6', fg: '#4B5563' };
  }
  if (order.payment_status !== 'paid') {
    if (order.payment_status === 'pending_verification') {
      return { label: 'Chờ duyệt VietQR', bg: '#FEF3C7', fg: '#B45309' };
    }
    if (order.payment_method === 'pending_cash') {
      return { label: 'Chờ trả tiền mặt', bg: '#FEF3C7', fg: '#92400E' };
    }
    return { label: 'Chờ thanh toán', bg: '#FEE2E2', fg: '#DC2626' };
  }
  if (order.preparation_status === 'served' || order.status === 'completed') {
    return { label: 'Đã lên món', bg: '#DCFCE7', fg: '#15803D' };
  }
  if (order.preparation_status === 'preparing') {
    return { label: 'Đang pha chế', bg: '#DBEAFE', fg: '#1D4ED8' };
  }
  return { label: 'Chờ pha chế', bg: '#FEF3C7', fg: '#92400E' };
}

export default function OrdersScreen({ navigation }) {
  const theme = useTheme();
  const [orders, setOrders] = useState([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [errorMsg, setErrorMsg] = useState(null);

  const loadOrders = useCallback(async ({ isRefresh = false } = {}) => {
    if (isRefresh) {
      setRefreshing(true);
    } else {
      setLoading(true);
    }
    setErrorMsg(null);
    try {
      const res = await api.get('/customer/orders');
      setOrders(res.data?.data ?? res.data ?? []);
    } catch (err) {
      setErrorMsg(getApiErrorMessage(err, 'Không thể tải danh sách đơn hàng.'));
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useFocusEffect(
    useCallback(() => {
      loadOrders();
    }, [loadOrders])
  );

  if (loading && orders.length === 0) {
    return (
      <SafeAreaView style={[styles.safe, { backgroundColor: theme.background }]}>
        <LoadingState message="Đang tải lịch sử đơn hàng..." />
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.background }]}>
      <View style={styles.header}>
        <Text style={[styles.title, { color: theme.foreground }]}>Đơn hàng Của tôi</Text>
        <Text style={[styles.sub, { color: theme.mutedForeground }]}>
          Chạm vào đơn để xem tiến trình pha chế gần thời gian thực (polling) & Hóa đơn điện tử
        </Text>
      </View>

      {errorMsg ? (
        <View style={{ padding: 16 }}>
          <ErrorState title="Lỗi tải đơn hàng" message={errorMsg} onRetry={() => loadOrders()} />
        </View>
      ) : (
        <FlatList
          data={orders}
          keyExtractor={(item) => String(item.id)}
          contentContainerStyle={styles.listContent}
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => loadOrders({ isRefresh: true })}
              tintColor={theme.primary}
            />
          }
          ListEmptyComponent={
            <EmptyState
              icon="receipt-outline"
              title="Bạn chưa có đơn hàng nào"
              message="Hãy quét mã QR tại bàn và chọn món yêu thích để bắt đầu!"
            />
          }
          renderItem={({ item }) => {
            const badge = getOrderBadge(item);
            return (
              <Pressable
                onPress={() => navigation.navigate('OrderDetail', { orderId: item.id })}
              >
                <Card style={styles.orderCard}>
                  <View style={styles.rowBetween}>
                    <Text style={[styles.codeText, { color: theme.cardForeground }]}>
                      {item.queue_number
                        ? `#${String(item.queue_number).padStart(2, '0')} - ${item.order_code}`
                        : item.order_code}
                    </Text>
                    <View style={[styles.badge, { backgroundColor: badge.bg }]}>
                      <Text style={{ color: badge.fg, fontSize: 13, fontWeight: '800' }}>
                        {badge.label}
                      </Text>
                    </View>
                  </View>

                  <View style={styles.rowBetween}>
                    <Text style={{ color: theme.mutedForeground, fontSize: 15 }}>
                      {item.order_type === 'takeaway'
                        ? 'Mang đi'
                        : `Bàn số ${item.table?.table_number || '-'}`}{' '}
                      - {formatDateTime(item.order_date)}
                    </Text>
                    <Text style={[styles.amountText, { color: theme.primary }]}>
                      {formatVnd(item.final_amount)}
                    </Text>
                  </View>

                  <Text
                    style={{ color: theme.cardForeground, fontSize: 13 }}
                    numberOfLines={2}
                  >
                    {(item.items || [])
                      .map((line) => `${line.quantity}x ${line.product_name}`)
                      .join(', ')}
                  </Text>

                  <View style={styles.footerRow}>
                    {item.points_earned > 0 ? (
                      <Text style={{ color: '#15803D', fontSize: 12, fontWeight: '700' }}>
                        +{item.points_earned} điểm tích lũy
                      </Text>
                    ) : (
                      <View />
                    )}
                    <View style={styles.detailHint}>
                      <Text style={{ color: theme.primary, fontSize: 13, fontWeight: '700' }}>
                        Xem tiến trình
                      </Text>
                      <Ionicons name="chevron-forward" size={16} color={theme.primary} />
                    </View>
                  </View>
                </Card>
              </Pressable>
            );
          }}
        />
      )}
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  header: { paddingHorizontal: 16, paddingTop: 12, paddingBottom: 10 },
  title: { fontSize: 22, fontWeight: '800' },
  sub: { fontSize: 13, marginTop: 2 },
  listContent: { paddingHorizontal: 16, paddingBottom: 24, gap: 12 },
  orderCard: { gap: 8 },
  rowBetween: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  codeText: { fontSize: 16, fontWeight: '800' },
  badge: { paddingHorizontal: 10, paddingVertical: 4, borderRadius: 999 },
  amountText: { fontSize: 16, fontWeight: '800' },
  footerRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginTop: 2,
  },
  detailHint: { flexDirection: 'row', alignItems: 'center', gap: 2 },
});


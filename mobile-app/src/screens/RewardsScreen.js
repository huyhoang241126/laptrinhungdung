import React, { useCallback, useRef, useState } from 'react';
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
import Button from '../components/Button';
import Card from '../components/Card';
import { EmptyState, LoadingState } from '../components/StateViews';
import { useAuth } from '../context/AuthContext';
import { useCart } from '../context/CartContext';
import { useTheme } from '../context/ThemeContext';
import api from '../services/api';
import { confirmAction, notifyMessage } from '../utils/alert';
import { getApiErrorMessage } from '../utils/errors';
import { formatDateTime, formatVnd } from '../utils/format';
import { generateIdempotencyKey } from '../utils/idempotency';

export default function RewardsScreen({ navigation }) {
  const theme = useTheme();
  const { customer, refreshProfile } = useAuth();
  const { setSelectedCustomerVoucher } = useCart();

  const [subTab, setSubTab] = useState('catalog'); // 'catalog' | 'wallet'
  const [walletFilter, setWalletFilter] = useState('unused'); // 'unused' | 'used' | 'expired'
  const [vouchers, setVouchers] = useState([]);
  const [myVouchers, setMyVouchers] = useState([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [redeemingId, setRedeemingId] = useState(null);
  const redeemingRef = useRef(false);
  const redeemAttemptRef = useRef({ voucherId: null, key: '' });

  const loadRewards = useCallback(async ({ isRefresh = false } = {}) => {
    if (isRefresh) {
      setRefreshing(true);
    } else {
      setLoading(true);
    }
    try {
      const [, vRes, myRes] = await Promise.all([
        refreshProfile().catch(() => null),
        api.get('/customer/vouchers'),
        api.get('/customer/my-vouchers'),
      ]);
      setVouchers(vRes.data?.data ?? vRes.data ?? []);
      setMyVouchers(myRes.data?.data ?? myRes.data ?? []);
    } catch (_) {
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, [refreshProfile]);

  useFocusEffect(
    useCallback(() => {
      loadRewards();
    }, [loadRewards])
  );

  const handleRedeem = (voucher) => {
    if (redeemingRef.current || redeemingId !== null) return;

    if (redeemAttemptRef.current.voucherId !== voucher.id || !redeemAttemptRef.current.key) {
      redeemAttemptRef.current = {
        voucherId: voucher.id,
        key: generateIdempotencyKey(),
      };
    }

    confirmAction({
      title: 'Xác nhận Đổi điểm',
      message: `Dùng ${voucher.points_required} điểm để đổi ưu đãi "${voucher.name}"?`,
      confirmText: 'Đổi ngay',
      onConfirm: async () => {
        if (redeemingRef.current) return;
        redeemingRef.current = true;
        setRedeemingId(voucher.id);
        try {
          await api.post(
            `/customer/vouchers/${voucher.id}/redeem`,
            {},
            {
              headers: {
                'Idempotency-Key': redeemAttemptRef.current.key,
              },
            }
          );
          redeemAttemptRef.current = { voucherId: null, key: '' };
          await loadRewards({ isRefresh: true });
          notifyMessage('Đổi quà thành công!', 'Voucher đã được thêm vào Ví của bạn.');
          setSubTab('wallet');
          setWalletFilter('unused');
        } catch (err) {
          notifyMessage('Không thể đổi quà', getApiErrorMessage(err));
        } finally {
          redeemingRef.current = false;
          setRedeemingId(null);
        }
      },
    });
  };

  const handleApplyVoucher = (cv) => {
    setSelectedCustomerVoucher(cv);
    navigation.navigate('Cart');
  };

  const typeBadgeInfo = (v) => {
    if (v?.type === 'free_item') {
      return { label: 'MÓN FREE 0Đ', bg: '#DCFCE7', fg: '#15803D', icon: 'cafe' };
    }
    if (v?.type === 'percent') {
      return { label: `GIẢM ${v.discount_value}%`, bg: '#FEF3C7', fg: '#B45309', icon: 'pricetag' };
    }
    return {
      label: `GIẢM ${formatVnd(v?.discount_value || 0)}`,
      bg: '#DBEAFE',
      fg: '#1D4ED8',
      icon: 'cash',
    };
  };

  const filteredWallet = myVouchers.filter((cv) => cv.status === walletFilter);
  const unusedCount = myVouchers.filter((x) => x.status === 'unused').length;
  const expiredCount = myVouchers.filter((x) => x.status === 'expired').length;

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.background }]}>
      <View style={styles.header}>
        <View style={{ flex: 1 }}>
          <Text style={[styles.title, { color: theme.foreground }]}>Đổi Thưởng Loyalty</Text>
          <Text style={[styles.sub, { color: theme.mutedForeground }]}>
            Hạng {customer?.tier?.name || 'Đồng'} - Hệ số tích điểm x{customer?.tier?.multiplier ?? 1.0}
          </Text>
        </View>
        <Pressable
          onPress={() => navigation.navigate('PointHistory')}
          style={[styles.pointsBadge, { backgroundColor: theme.primary }]}
        >
          <Ionicons name="star" size={16} color="#FDE68A" />
          <Text style={styles.pointsBadgeText}>{customer?.points ?? 0} đ (LS)</Text>
        </Pressable>
      </View>

      {/* 2 Sub-tab */}
      <View style={[styles.tabSwitchWrap, { backgroundColor: theme.muted }]}>
        <Pressable
          onPress={() => setSubTab('catalog')}
          style={[
            styles.subTabBtn,
            subTab === 'catalog' && { backgroundColor: theme.card },
          ]}
        >
          <Text
            style={{
              color: subTab === 'catalog' ? theme.primary : theme.mutedForeground,
              fontWeight: '800',
              fontSize: 15,
            }}
          >
            Đổi điểm lấy quà
          </Text>
        </Pressable>
        <Pressable
          onPress={() => setSubTab('wallet')}
          style={[
            styles.subTabBtn,
            subTab === 'wallet' && { backgroundColor: theme.card },
          ]}
        >
          <Text
            style={{
              color: subTab === 'wallet' ? theme.primary : theme.mutedForeground,
              fontWeight: '800',
              fontSize: 15,
            }}
          >
            Ví của tôi ({unusedCount})
          </Text>
        </Pressable>
      </View>

      {subTab === 'wallet' ? (
        <View style={styles.walletFilterRow}>
          {[
            { id: 'unused', label: `Chưa dùng (${unusedCount})` },
            { id: 'used', label: 'Đã dùng' },
            { id: 'expired', label: `Hết hạn (${expiredCount})` },
          ].map((f) => (
            <Pressable
              key={f.id}
              onPress={() => setWalletFilter(f.id)}
              style={[
                styles.filterChip,
                {
                  backgroundColor: walletFilter === f.id ? theme.primary : theme.card,
                  borderColor: walletFilter === f.id ? theme.primary : theme.border,
                },
              ]}
            >
              <Text
                style={{
                  color: walletFilter === f.id ? theme.onPrimary : theme.foreground,
                  fontWeight: '700',
                  fontSize: 15,
                }}
              >
                {f.label}
              </Text>
            </Pressable>
          ))}
        </View>
      ) : null}

      {loading && vouchers.length === 0 ? (
        <LoadingState message="Đang tải kho ưu đãi..." />
      ) : subTab === 'catalog' ? (
        <FlatList
          data={vouchers}
          keyExtractor={(item) => String(item.id)}
          contentContainerStyle={styles.listContent}
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => loadRewards({ isRefresh: true })}
              tintColor={theme.primary}
            />
          }
          ListEmptyComponent={
            <EmptyState
              icon="gift-outline"
              title="Chưa có chương trình ưu đãi"
              message="Quán sẽ sớm cập nhật các gói Voucher mới."
            />
          }
          renderItem={({ item }) => {
            const badge = typeBadgeInfo(item);
            const currentPts = customer?.points ?? 0;
            const enoughPoints = currentPts >= item.points_required;
            const canRedeem = item.can_redeem ?? enoughPoints;

            let disabledReason = 'Đổi ngay';
            if (!enoughPoints) {
              disabledReason = `Thiếu ${item.points_required - currentPts} điểm`;
            } else if (item.remaining_total != null && item.remaining_total <= 0) {
              disabledReason = 'Đã hết lượt phát hành';
            } else if (
              item.per_customer_limit != null &&
              Number(item.customer_redeemed_count || 0) >= Number(item.per_customer_limit)
            ) {
              disabledReason = `Đã đổi đủ ${item.per_customer_limit} lần`;
            }

            return (
              <Card style={styles.voucherCard}>
                <View style={styles.rowBetween}>
                  <View style={[styles.typePill, { backgroundColor: badge.bg }]}>
                    <Ionicons name={badge.icon} size={14} color={badge.fg} />
                    <Text style={{ color: badge.fg, fontSize: 13, fontWeight: '800' }}>
                      {badge.label}
                    </Text>
                  </View>
                  <Text style={[styles.costPoints, { color: theme.primary }]}>
                    {item.points_required} điểm
                  </Text>
                </View>

                <Text style={[styles.vName, { color: theme.cardForeground }]}>{item.name}</Text>
                {item.description ? (
                  <Text style={{ color: theme.mutedForeground, fontSize: 15 }}>
                    {item.description}
                  </Text>
                ) : null}
                <Text style={{ color: theme.mutedForeground, fontSize: 15 }}>
                  Đơn tối thiểu: {formatVnd(item.min_order_amount)}
                  {item.valid_days ? ` - Hạn ${item.valid_days} ngày sau đổi` : ''}
                </Text>
                {item.remaining_total != null ? (
                  <Text style={{ color: '#B45309', fontSize: 15, fontWeight: '600' }}>
                    Còn lại: {item.remaining_total} suất
                  </Text>
                ) : null}

                <Button
                  title={canRedeem ? 'Đổi ngay' : disabledReason}
                  icon="gift-outline"
                  variant={canRedeem ? 'primary' : 'outline'}
                  loading={redeemingId === item.id}
                  disabled={!canRedeem || redeemingId !== null}
                  onPress={() => handleRedeem(item)}
                />
              </Card>
            );
          }}
        />
      ) : (
        <FlatList
          data={filteredWallet}
          keyExtractor={(item) => String(item.id)}
          contentContainerStyle={styles.listContent}
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => loadRewards({ isRefresh: true })}
              tintColor={theme.primary}
            />
          }
          ListEmptyComponent={
            <EmptyState
              icon="ticket-outline"
              title={
                walletFilter === 'unused'
                  ? 'Chưa có Voucher sẵn dùng'
                  : walletFilter === 'expired'
                    ? 'Không có Voucher hết hạn'
                    : 'Chưa có Voucher đã dùng'
              }
              message="Dùng điểm tích lũy ở mục Đổi điểm lấy quà để nhận ưu đãi."
            />
          }
          renderItem={({ item }) => {
            const v = item.voucher || {};
            const badge = typeBadgeInfo(v);
            return (
              <Card style={styles.voucherCard}>
                <View style={styles.rowBetween}>
                  <View style={[styles.typePill, { backgroundColor: badge.bg }]}>
                    <Text style={{ color: badge.fg, fontSize: 13, fontWeight: '800' }}>
                      {v.code} - {badge.label}
                    </Text>
                  </View>
                  {item.status === 'expired' ? (
                    <View style={styles.expiredBadge}>
                      <Text style={styles.expiredBadgeText}>Hết hạn</Text>
                    </View>
                  ) : (
                    <Text style={{ color: theme.mutedForeground, fontSize: 15 }}>
                      {formatDateTime(item.redeemed_at)}
                    </Text>
                  )}
                </View>

                <Text style={[styles.vName, { color: theme.cardForeground }]}>{v.name}</Text>

                {item.expires_at ? (
                  <Text
                    style={{
                      color: item.status === 'expired' ? '#DC2626' : theme.mutedForeground,
                      fontSize: 15,
                      fontWeight: item.status === 'expired' ? '700' : '500',
                    }}
                  >
                    Hạn sử dụng: {formatDateTime(item.expires_at)}
                  </Text>
                ) : null}

                {item.status === 'unused' ? (
                  <Button
                    title="Áp dụng ngay vào Giỏ hàng"
                    icon="checkmark-circle-outline"
                    variant="accent"
                    onPress={() => handleApplyVoucher(item)}
                  />
                ) : item.status === 'expired' ? (
                  <Text style={{ color: '#DC2626', fontSize: 15, fontWeight: '700' }}>
                    Trạng thái: Hết hạn sử dụng
                  </Text>
                ) : (
                  <Text style={{ color: theme.mutedForeground, fontSize: 15 }}>
                    Đã sử dụng lúc {formatDateTime(item.used_at)}
                  </Text>
                )}
              </Card>
            );
          }}
        />
      )}
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  header: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 8,
    paddingHorizontal: 16,
    paddingTop: 12,
    paddingBottom: 10,
  },
  title: { fontSize: 22, fontWeight: '800' },
  sub: { fontSize: 15, marginTop: 2 },
  pointsBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    paddingHorizontal: 12,
    minHeight: 44,
    borderRadius: 999,
  },
  pointsBadgeText: { color: '#FFFFFF', fontWeight: '800', fontSize: 15 },
  tabSwitchWrap: {
    flexDirection: 'row',
    marginHorizontal: 16,
    padding: 4,
    borderRadius: 12,
    marginBottom: 10,
  },
  subTabBtn: {
    flex: 1,
    minHeight: 44,
    justifyContent: 'center',
    borderRadius: 10,
    alignItems: 'center',
  },
  walletFilterRow: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 8,
    paddingHorizontal: 16,
    marginBottom: 10,
  },
  filterChip: {
    borderWidth: 1,
    borderRadius: 999,
    paddingHorizontal: 14,
    minHeight: 44,
    alignItems: 'center',
    justifyContent: 'center',
  },
  listContent: { paddingHorizontal: 16, paddingBottom: 24, gap: 12 },
  voucherCard: { gap: 10 },
  rowBetween: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    gap: 8,
  },
  typePill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 999,
  },
  expiredBadge: {
    backgroundColor: '#FEE2E2',
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 999,
  },
  expiredBadgeText: { color: '#DC2626', fontSize: 13, fontWeight: '800' },
  costPoints: { fontSize: 16, fontWeight: '900' },
  vName: { fontSize: 16, fontWeight: '800' },
});

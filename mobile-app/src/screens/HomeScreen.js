import React, { useCallback, useState } from 'react';
import {
  Image,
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
import { useAuth } from '../context/AuthContext';
import { useCart } from '../context/CartContext';
import { useTheme } from '../context/ThemeContext';
import api, { buildImageUrl } from '../services/api';
import { notifyMessage } from '../utils/alert';
import { formatVnd } from '../utils/format';

export default function HomeScreen({ navigation }) {
  const theme = useTheme();
  const { customer, serverUrl, refreshProfile } = useAuth();
  const { activeTable, addItem, totalQuantity } = useCart();

  const [bestSellers, setBestSellers] = useState([]);
  const [refreshing, setRefreshing] = useState(false);

  const loadHomeData = useCallback(async () => {
    try {
      const [, prodRes] = await Promise.all([
        refreshProfile().catch(() => null),
        api.get('/customer/products', { params: { best_seller: 1 } }),
      ]);
      const list = prodRes.data?.data ?? prodRes.data ?? [];
      setBestSellers(Array.isArray(list) ? list : []);
    } catch (_) {
      // Giữ trạng thái hiện tại nếu mạng chập chờn
    }
  }, [refreshProfile]);

  useFocusEffect(
    useCallback(() => {
      loadHomeData();
    }, [loadHomeData])
  );

  const onRefresh = async () => {
    setRefreshing(true);
    await loadHomeData();
    setRefreshing(false);
  };

  const handleQuickAdd = (product) => {
    if (product.status === 'out_of_stock') return;
    if (product.has_options || (Array.isArray(product.option_groups) && product.option_groups.length > 0)) {
      navigation.navigate('Menu', { openProductId: product.id });
      return;
    }
    addItem(product, 1, '', []);
    notifyMessage('Đã thêm vào giỏ', `Đã thêm 1x ${product.name} vào giỏ hàng của bạn.`);
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.background }]}>
      <ScrollView
        contentContainerStyle={styles.container}
        refreshControl={
          <RefreshControl refreshing={refreshing} onRefresh={onRefresh} tintColor={theme.primary} />
        }
      >
        {/* Thẻ thành viên, Hạng & Thanh tiến độ lên hạng */}
        <View style={[styles.memberCard, { backgroundColor: theme.primary }]}>
          <View style={styles.memberHeader}>
            <View style={{ flex: 1 }}>
              <View style={styles.tierBadgeTop}>
                <Ionicons name="ribbon" size={16} color="#4A3222" />
                <Text style={styles.tierBadgeTopText}>
                  Hạng {customer?.tier?.name || 'Đồng'} (Tích điểm x{customer?.tier?.multiplier ?? 1.0})
                </Text>
              </View>
              <Text style={styles.memberName}>{customer?.name || 'Khách hàng'}</Text>
              <Text style={styles.memberPhone}>{customer?.phone || ''}</Text>
            </View>
            <Pressable
              onPress={() => navigation.navigate('Cart')}
              style={styles.cartIconWrap}
            >
              <Ionicons name="cart" size={24} color="#FFFFFF" />
              {totalQuantity > 0 ? (
                <View style={styles.cartBadge}>
                  <Text style={styles.cartBadgeText}>{totalQuantity}</Text>
                </View>
              ) : null}
            </Pressable>
          </View>

          <View style={styles.tierProgressBox}>
            <View style={styles.tierProgressHeader}>
              <Text style={styles.tierProgressLabel}>
                Điểm trọn đời: {customer?.lifetime_points ?? customer?.points ?? 0} điểm
              </Text>
              <Text style={styles.tierProgressLabel}>
                {customer?.tier?.next_tier_name
                  ? `Còn ${customer.tier.points_to_next_tier} đ lên Hạng ${customer.tier.next_tier_name}`
                  : 'Đã đạt Hạng Vàng cao nhất'}
              </Text>
            </View>
            <View style={styles.progressBarTrack}>
              <View
                style={[
                  styles.progressBarFill,
                  {
                    width: `${Math.min(100, Math.max(0, Number(customer?.tier?.progress_percent ?? 0)))}%`,
                  },
                ]}
              />
            </View>
          </View>

          <View style={styles.pointsRow}>
            <Pressable
              onPress={() => navigation.navigate('PointHistory')}
              style={styles.pointMetric}
            >
              <Text style={styles.pointValue}>{customer?.points ?? 0}</Text>
              <Text style={styles.pointUnit}>Điểm khả dụng (Xem LS)</Text>
            </Pressable>
            <View style={styles.metricDivider} />
            <View style={styles.pointMetric}>
              <Text style={styles.pointValue}>{customer?.unused_vouchers_count ?? 0}</Text>
              <Text style={styles.pointUnit}>Voucher sẵn dùng</Text>
            </View>
            <Pressable
              onPress={() => navigation.navigate('Rewards')}
              style={styles.rewardQuickBtn}
            >
              <Text style={styles.rewardQuickText}>Đổi quà</Text>
              <Ionicons name="chevron-forward" size={16} color="#4A3222" />
            </Pressable>
          </View>
        </View>

        {/* Banner Bàn đang ngồi + Nút QUÉT MÃ QR TẠI BÀN */}
        <Card style={styles.qrCard}>
          {activeTable ? (
            <View style={styles.activeTableRow}>
              <View style={styles.tableBadgeGreen}>
                <Ionicons name="checkmark-circle" size={22} color="#15803D" />
                <View>
                  <Text style={styles.activeTableTitle}>
                    Đang ngồi tại Bàn số {activeTable.table_number}
                  </Text>
                  <Text style={styles.activeTableSub}>
                    Sức chứa {activeTable.capacity} khách • Sẵn sàng đặt món
                  </Text>
                </View>
              </View>
              <Pressable
                onPress={() => navigation.navigate('QrScanner')}
                style={[styles.changeTableBtn, { borderColor: theme.primary }]}
              >
                <Text style={{ color: theme.primary, fontWeight: '700', fontSize: 13 }}>
                  Đổi bàn
                </Text>
              </Pressable>
            </View>
          ) : (
            <View style={styles.noTableNotice}>
              <Ionicons name="qr-code-outline" size={26} color={theme.primary} />
              <Text style={[styles.noTableText, { color: theme.cardForeground }]}>
                Quét mã QR dán trên bàn để bắt đầu gọi món và thanh toán VietQR nhanh chóng!
              </Text>
            </View>
          )}

          <Button
            title={activeTable ? 'QUÉT LẠI MÃ QR BÀN KHÁC' : 'QUÉT MÃ QR TẠI BÀN'}
            icon="scan-outline"
            variant="primary"
            onPress={() => navigation.navigate('QrScanner')}
          />
        </Card>

        {/* Lối tắt nhanh */}
        <View style={styles.shortcutRow}>
          <Pressable
            onPress={() => navigation.navigate('Menu')}
            style={[styles.shortcutCard, { backgroundColor: theme.card, borderColor: theme.border }]}
          >
            <Ionicons name="cafe" size={24} color={theme.primary} />
            <Text style={[styles.shortcutTitle, { color: theme.cardForeground }]}>Thực đơn</Text>
          </Pressable>
          <Pressable
            onPress={() => navigation.navigate('Rewards')}
            style={[styles.shortcutCard, { backgroundColor: theme.card, borderColor: theme.border }]}
          >
            <Ionicons name="gift" size={24} color="#D97706" />
            <Text style={[styles.shortcutTitle, { color: theme.cardForeground }]}>Kho Voucher</Text>
          </Pressable>
          <Pressable
            onPress={() => navigation.navigate('Orders')}
            style={[styles.shortcutCard, { backgroundColor: theme.card, borderColor: theme.border }]}
          >
            <Ionicons name="time" size={24} color="#15803D" />
            <Text style={[styles.shortcutTitle, { color: theme.cardForeground }]}>Tiến trình đơn</Text>
          </Pressable>
        </View>

        {/* Danh sách ngang Best-seller */}
        <View style={styles.sectionHeader}>
          <Text style={[styles.sectionTitle, { color: theme.foreground }]}>
            Món Best-seller Nổi bật
          </Text>
          <Pressable onPress={() => navigation.navigate('Menu')}>
            <Text style={{ color: theme.primary, fontWeight: '700' }}>Xem tất cả</Text>
          </Pressable>
        </View>

        <ScrollView
          horizontal
          showsHorizontalScrollIndicator={false}
          contentContainerStyle={styles.bestSellerScroll}
        >
          {bestSellers.map((item) => {
            const imgUri = buildImageUrl(serverUrl, item.image_path, item.has_image);
            const isOut = item.status === 'out_of_stock';
            return (
              <View
                key={item.id}
                style={[
                  styles.bestCard,
                  { backgroundColor: theme.card, borderColor: theme.border },
                ]}
              >
                {imgUri ? (
                  <Image source={{ uri: imgUri }} style={styles.bestImage} resizeMode="cover" />
                ) : (
                  <View style={[styles.bestPlaceholder, { backgroundColor: theme.muted }]}>
                    <Ionicons name="cafe" size={34} color={theme.primary} />
                  </View>
                )}
                <View style={styles.bestTag}>
                  <Text style={styles.bestTagText}>BEST SELLER</Text>
                </View>
                <Text
                  style={[styles.bestName, { color: theme.cardForeground }]}
                  numberOfLines={2}
                >
                  {item.name}
                </Text>
                <View style={styles.bestBottom}>
                  <Text style={[styles.bestPrice, { color: theme.primary }]}>
                    {formatVnd(item.price)}
                  </Text>
                  <Pressable
                    disabled={isOut}
                    onPress={() => handleQuickAdd(item)}
                    style={[
                      styles.plusCircle,
                      { backgroundColor: isOut ? '#9CA3AF' : theme.primary },
                    ]}
                  >
                    <Ionicons name="add" size={20} color="#FFFFFF" />
                  </Pressable>
                </View>
              </View>
            );
          })}
        </ScrollView>
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  container: { padding: 16, gap: 16, paddingBottom: 28 },
  memberCard: {
    borderRadius: 20,
    padding: 18,
    gap: 16,
  },
  memberHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'flex-start',
  },
  welcomeLabel: { color: 'rgba(255,255,255,0.82)', fontSize: 15 },
  tierBadgeTop: {
    flexDirection: 'row',
    alignItems: 'center',
    alignSelf: 'flex-start',
    gap: 5,
    backgroundColor: '#FDE68A',
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 999,
    marginBottom: 4,
  },
  tierBadgeTopText: { color: '#4A3222', fontSize: 13, fontWeight: '800' },
  tierProgressBox: {
    backgroundColor: 'rgba(0,0,0,0.18)',
    borderRadius: 12,
    padding: 10,
    gap: 6,
  },
  tierProgressHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    flexWrap: 'wrap',
    gap: 4,
  },
  tierProgressLabel: { color: '#FFFFFF', fontSize: 13, fontWeight: '700' },
  progressBarTrack: {
    height: 8,
    backgroundColor: 'rgba(255,255,255,0.24)',
    borderRadius: 999,
    overflow: 'hidden',
  },
  progressBarFill: {
    height: '100%',
    backgroundColor: '#FDE68A',
    borderRadius: 999,
  },
  memberName: { color: '#FFFFFF', fontSize: 21, fontWeight: '800', marginTop: 2 },
  memberPhone: { color: 'rgba(255,255,255,0.85)', fontSize: 15, marginTop: 2 },
  cartIconWrap: {
    width: 44,
    height: 44,
    borderRadius: 14,
    backgroundColor: 'rgba(255,255,255,0.18)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  cartBadge: {
    position: 'absolute',
    top: -4,
    right: -4,
    backgroundColor: '#EF4444',
    borderRadius: 999,
    minWidth: 20,
    height: 20,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 4,
  },
  cartBadgeText: { color: '#FFFFFF', fontSize: 11, fontWeight: '800' },
  pointsRow: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(0,0,0,0.2)',
    borderRadius: 14,
    padding: 12,
    gap: 12,
  },
  pointMetric: { flex: 1 },
  pointValue: { color: '#FDE68A', fontSize: 22, fontWeight: '800' },
  pointUnit: { color: '#FFFFFF', fontSize: 12 },
  metricDivider: { width: 1, height: 30, backgroundColor: 'rgba(255,255,255,0.25)' },
  rewardQuickBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: '#FDE68A',
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: 999,
  },
  rewardQuickText: { color: '#4A3222', fontSize: 12, fontWeight: '800' },
  qrCard: { gap: 12 },
  activeTableRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 10,
  },
  tableBadgeGreen: { flexDirection: 'row', alignItems: 'center', gap: 10, flex: 1 },
  activeTableTitle: { fontSize: 16, fontWeight: '800', color: '#15803D' },
  activeTableSub: { fontSize: 13, color: '#166534' },
  changeTableBtn: {
    borderWidth: 1,
    borderRadius: 10,
    paddingHorizontal: 12,
    paddingVertical: 6,
  },
  noTableNotice: { flexDirection: 'row', alignItems: 'center', gap: 10 },
  noTableText: { flex: 1, fontSize: 14, lineHeight: 20, fontWeight: '500' },
  shortcutRow: { flexDirection: 'row', gap: 10 },
  shortcutCard: {
    flex: 1,
    borderWidth: 1,
    borderRadius: 14,
    paddingVertical: 12,
    alignItems: 'center',
    gap: 6,
  },
  shortcutTitle: { fontSize: 13, fontWeight: '700' },
  sectionHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  sectionTitle: { fontSize: 18, fontWeight: '800' },
  bestSellerScroll: { gap: 12, paddingRight: 8 },
  bestCard: {
    width: 168,
    borderWidth: 1,
    borderRadius: 16,
    padding: 10,
    gap: 8,
  },
  bestImage: { width: '100%', height: 112, borderRadius: 12 },
  bestPlaceholder: {
    width: '100%',
    height: 112,
    borderRadius: 12,
    alignItems: 'center',
    justifyContent: 'center',
  },
  bestTag: {
    position: 'absolute',
    top: 16,
    left: 16,
    backgroundColor: '#D97706',
    borderRadius: 6,
    paddingHorizontal: 6,
    paddingVertical: 2,
  },
  bestTagText: { color: '#FFFFFF', fontSize: 9, fontWeight: '800' },
  bestName: { fontSize: 14, fontWeight: '700', minHeight: 38 },
  bestBottom: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  bestPrice: { fontSize: 15, fontWeight: '800' },
  plusCircle: {
    width: 34,
    height: 34,
    borderRadius: 17,
    alignItems: 'center',
    justifyContent: 'center',
  },
});


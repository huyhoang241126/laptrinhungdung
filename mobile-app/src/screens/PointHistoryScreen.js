import React, { useCallback, useEffect, useState } from 'react';
import {
  FlatList,
  Pressable,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import Card from '../components/Card';
import { EmptyState, ErrorState, LoadingState } from '../components/StateViews';
import { useAuth } from '../context/AuthContext';
import { useTheme } from '../context/ThemeContext';
import api from '../services/api';
import { getApiErrorMessage } from '../utils/errors';
import { formatDateTime } from '../utils/format';

const FILTERS = [
  { key: '', label: 'Tất cả' },
  { key: 'earn', label: 'Tích điểm' },
  { key: 'redeem', label: 'Đổi quà' },
  { key: 'refund', label: 'Hoàn đơn' },
  { key: 'admin_adjust', label: 'Điều chỉnh' },
];

export default function PointHistoryScreen({ navigation }) {
  const theme = useTheme();
  const { customer } = useAuth();

  const [selectedType, setSelectedType] = useState('');
  const [transactions, setTransactions] = useState([]);
  const [summary, setSummary] = useState(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [errorMsg, setErrorMsg] = useState(null);

  const loadTransactions = useCallback(
    async ({ isRefresh = false } = {}) => {
      if (isRefresh) {
        setRefreshing(true);
      } else {
        setLoading(true);
      }
      setErrorMsg(null);

      try {
        const params = selectedType ? { type: selectedType } : {};
        const res = await api.get('/customer/point-transactions', { params });
        setTransactions(res.data?.data ?? []);
        if (res.data?.summary) {
          setSummary(res.data.summary);
        }
      } catch (err) {
        setErrorMsg(getApiErrorMessage(err, 'Không thể tải lịch sử điểm tích lũy.'));
      } finally {
        setLoading(false);
        setRefreshing(false);
      }
    },
    [selectedType]
  );

  useEffect(() => {
    let cancelled = false;
    Promise.resolve().then(() => {
      if (!cancelled) {
        loadTransactions();
      }
    });
    return () => {
      cancelled = true;
    };
  }, [loadTransactions]);

  const currentPoints = summary?.points ?? customer?.points ?? 0;
  const lifetimePoints = summary?.lifetime_points ?? customer?.lifetime_points ?? 0;
  const tierName = summary?.tier?.name ?? customer?.tier?.name ?? 'Đồng';
  const multiplier = summary?.tier?.multiplier ?? customer?.tier?.multiplier ?? 1.0;

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.background }]}>
      <View style={styles.header}>
        <Pressable onPress={() => navigation.goBack()} style={styles.backBtn}>
          <Ionicons name="arrow-back" size={22} color={theme.foreground} />
        </Pressable>
        <Text style={[styles.headerTitle, { color: theme.foreground }]}>
          Lịch sử Điểm Thưởng
        </Text>
        <View style={{ width: 44 }} />
      </View>

      {/* Tóm tắt số dư & hạng */}
      <View style={styles.summaryWrap}>
        <Card style={[styles.summaryCard, { backgroundColor: theme.primary }]}>
          <View style={styles.summaryRow}>
            <View style={styles.summaryMetric}>
              <Text style={styles.summaryValue}>{currentPoints}</Text>
              <Text style={styles.summaryLabel}>Điểm khả dụng</Text>
            </View>
            <View style={styles.summaryDivider} />
            <View style={styles.summaryMetric}>
              <Text style={styles.summaryValue}>{lifetimePoints}</Text>
              <Text style={styles.summaryLabel}>Điểm trọn đời</Text>
            </View>
            <View style={styles.tierPill}>
              <Text style={styles.tierPillText}>
                Hạng {tierName} (x{multiplier})
              </Text>
            </View>
          </View>
        </Card>
      </View>

      {/* Bộ lọc loại biến động điểm */}
      <View style={styles.filterWrap}>
        <ScrollView
          horizontal
          showsHorizontalScrollIndicator={false}
          contentContainerStyle={styles.filterScroll}
        >
          {FILTERS.map((f) => {
            const active = selectedType === f.key;
            return (
              <Pressable
                key={f.key || 'all'}
                onPress={() => setSelectedType(f.key)}
                style={[
                  styles.filterChip,
                  {
                    backgroundColor: active ? theme.primary : theme.card,
                    borderColor: active ? theme.primary : theme.border,
                  },
                ]}
              >
                <Text
                  style={{
                    color: active ? theme.onPrimary : theme.foreground,
                    fontSize: 15,
                    fontWeight: '700',
                  }}
                >
                  {f.label}
                </Text>
              </Pressable>
            );
          })}
        </ScrollView>
      </View>

      {loading && transactions.length === 0 ? (
        <LoadingState message="Đang tải sổ cái lịch sử điểm..." />
      ) : errorMsg ? (
        <View style={{ padding: 16 }}>
          <ErrorState
            title="Lỗi tải lịch sử điểm"
            message={errorMsg}
            onRetry={() => loadTransactions()}
          />
        </View>
      ) : (
        <FlatList
          data={transactions}
          keyExtractor={(item) => String(item.id)}
          contentContainerStyle={styles.listContent}
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => loadTransactions({ isRefresh: true })}
              tintColor={theme.primary}
            />
          }
          ListEmptyComponent={
            <EmptyState
              icon="sparkles-outline"
              title="Chưa có biến động điểm"
              message="Hãy đặt đồ uống hoặc đổi quà để tích lũy và theo dõi lịch sử điểm tại đây."
            />
          }
          renderItem={({ item }) => {
            const isPositive = Number(item.points) > 0;
            const deltaColor =
              Number(item.points) > 0
                ? '#15803D'
                : Number(item.points) < 0
                  ? '#DC2626'
                  : theme.mutedForeground;

            return (
              <Card style={styles.txCard}>
                <View style={styles.txTopRow}>
                  <View style={{ flex: 1 }}>
                    <Text style={[styles.txTitle, { color: theme.cardForeground }]}>
                      {item.type_label}
                    </Text>
                    <Text style={[styles.txNote, { color: theme.mutedForeground }]}>
                      {item.note}
                    </Text>
                  </View>
                  <View style={{ alignItems: 'flex-end' }}>
                    <Text style={[styles.txDelta, { color: deltaColor }]}>
                      {isPositive ? `+${item.points}` : item.points} điểm
                    </Text>
                    <Text style={{ color: theme.mutedForeground, fontSize: 15 }}>
                      Dư sau GD: {item.balance_after}
                    </Text>
                  </View>
                </View>

                <View style={styles.txBottomRow}>
                  <Text style={{ color: theme.mutedForeground, fontSize: 15 }}>
                    {formatDateTime(item.created_at)}
                  </Text>
                  {item.order_code ? (
                    <Text style={{ color: theme.primary, fontSize: 15, fontWeight: '700' }}>
                      Đơn {item.order_code}
                    </Text>
                  ) : item.voucher_code ? (
                    <Text style={{ color: theme.primary, fontSize: 15, fontWeight: '700' }}>
                      Mã {item.voucher_code}
                    </Text>
                  ) : null}
                </View>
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
    paddingHorizontal: 16,
    paddingVertical: 10,
  },
  backBtn: { width: 44, height: 44, alignItems: 'center', justifyContent: 'center' },
  headerTitle: { fontSize: 19, fontWeight: '800' },
  summaryWrap: { paddingHorizontal: 16, paddingBottom: 8 },
  summaryCard: { padding: 16 },
  summaryRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 10,
  },
  summaryMetric: { flex: 1 },
  summaryValue: { color: '#FDE68A', fontSize: 22, fontWeight: '900' },
  summaryLabel: { color: '#FFFFFF', fontSize: 15 },
  summaryDivider: { width: 1, height: 34, backgroundColor: 'rgba(255,255,255,0.28)' },
  tierPill: {
    backgroundColor: '#FDE68A',
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: 999,
  },
  tierPillText: { color: '#4A3222', fontSize: 15, fontWeight: '800' },
  filterWrap: { paddingVertical: 8 },
  filterScroll: { paddingHorizontal: 16, gap: 8 },
  filterChip: {
    borderWidth: 1,
    borderRadius: 999,
    paddingHorizontal: 14,
    minHeight: 44,
    alignItems: 'center',
    justifyContent: 'center',
  },
  listContent: { padding: 16, gap: 10, paddingBottom: 28 },
  txCard: { gap: 8 },
  txTopRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'flex-start',
    gap: 10,
  },
  txTitle: { fontSize: 16, fontWeight: '800' },
  txNote: { fontSize: 15, marginTop: 2 },
  txDelta: { fontSize: 17, fontWeight: '900' },
  txBottomRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
});


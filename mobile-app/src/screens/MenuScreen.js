import React, { useCallback, useEffect, useMemo, useState } from 'react';
import {
  ActivityIndicator,
  FlatList,
  Image,
  Modal,
  Pressable,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import Button from '../components/Button';
import Card from '../components/Card';
import DrinkQuizModal from '../components/DrinkQuizModal';
import { EmptyState, ErrorState, LoadingState } from '../components/StateViews';
import { useAuth } from '../context/AuthContext';
import { useCart } from '../context/CartContext';
import { useTheme } from '../context/ThemeContext';
import api, { buildImageUrl } from '../services/api';
import { getApiErrorMessage } from '../utils/errors';
import { formatVnd } from '../utils/format';

function buildInitialGroupSelections(optionGroups) {
  const map = {};
  (optionGroups || []).forEach((group) => {
    const activeOptions = (group.options || []).filter((o) => o && o.is_active !== false);
    const defaults = activeOptions.filter((o) => Boolean(o.is_default)).map((o) => Number(o.id));
    if (group.type === 'single') {
      map[group.id] = defaults.length > 0 ? [defaults[0]] : [];
    } else {
      const max = Number(group.max_select || 0) > 0 ? Number(group.max_select) : activeOptions.length;
      map[group.id] = defaults.slice(0, max);
    }
  });
  return map;
}

export default function MenuScreen({ navigation, route }) {
  const theme = useTheme();
  const { serverUrl } = useAuth();
  const { activeTable, orderType, setOrderType, totalQuantity, subtotal, addItem } = useCart();

  const [categories, setCategories] = useState([]);
  const [products, setProducts] = useState([]);
  const [selectedCategoryId, setSelectedCategoryId] = useState(null);
  const [searchText, setSearchText] = useState('');

  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [errorMsg, setErrorMsg] = useState(null);

  // Modal chọn món + nhóm tùy chọn + ghi chú
  const [selectedProduct, setSelectedProduct] = useState(null);
  const [detailLoading, setDetailLoading] = useState(false);
  const [selectedByGroup, setSelectedByGroup] = useState({});
  const [optionError, setOptionError] = useState(null);
  const [modalQty, setModalQty] = useState(1);
  const [modalNote, setModalNote] = useState('');

  // Quiz gợi ý món
  const [quizVisible, setQuizVisible] = useState(false);

  const fetchCatalog = useCallback(async ({ isRefresh = false } = {}) => {
    if (isRefresh) {
      setRefreshing(true);
    } else {
      setLoading(true);
    }
    setErrorMsg(null);

    try {
      const [catRes, prodRes] = await Promise.all([
        api.get('/customer/categories'),
        api.get('/customer/products'),
      ]);
      setCategories(catRes.data?.data ?? catRes.data ?? []);
      setProducts(prodRes.data?.data ?? prodRes.data ?? []);
    } catch (err) {
      setErrorMsg(getApiErrorMessage(err, 'Không thể tải thực đơn đồ uống.'));
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useEffect(() => {
    let cancelled = false;
    Promise.resolve().then(() => {
      if (!cancelled) {
        fetchCatalog();
      }
    });
    return () => {
      cancelled = true;
    };
  }, [fetchCatalog]);

  const openProductModal = useCallback(async (product) => {
    if (!product || product.status === 'out_of_stock') return;
    const initialGroups = Array.isArray(product.option_groups) ? product.option_groups : [];
    setSelectedProduct(product);
    setSelectedByGroup(buildInitialGroupSelections(initialGroups));
    setOptionError(null);
    setModalQty(1);
    setModalNote('');

    setDetailLoading(true);
    try {
      const res = await api.get(`/customer/products/${product.id}`);
      const freshProduct = res.data?.data ?? res.data;
      if (freshProduct && freshProduct.id === product.id) {
        setSelectedProduct(freshProduct);
        setSelectedByGroup(buildInitialGroupSelections(freshProduct.option_groups || []));
      }
    } catch (_) {
      // Giữ danh sách option_groups đã có sẵn từ danh mục sản phẩm
    } finally {
      setDetailLoading(false);
    }
  }, []);

  const openProductIdParam = route?.params?.openProductId;

  const handleQuizPick = useCallback(
    (product) => {
      setQuizVisible(false);
      // Đợi Modal quiz đóng hẳn rồi mới mở Modal chọn tùy chọn (tránh lỗi chồng 2 Modal trên iOS)
      setTimeout(() => openProductModal(product), 400);
    },
    [openProductModal]
  );

  useEffect(() => {
    if (!openProductIdParam || products.length === 0) return;
    const target = products.find((p) => Number(p.id) === Number(openProductIdParam));
    if (target) {
      Promise.resolve().then(() => {
        openProductModal(target);
        navigation.setParams({ openProductId: undefined });
      });
    }
  }, [openProductIdParam, products, openProductModal, navigation]);

  const activeGroups = useMemo(() => {
    if (!selectedProduct || !Array.isArray(selectedProduct.option_groups)) return [];
    return selectedProduct.option_groups.filter((g) => g && g.is_active !== false);
  }, [selectedProduct]);

  const resolvedSelectedOptions = useMemo(() => {
    const list = [];
    activeGroups.forEach((group) => {
      const chosenIds = selectedByGroup[group.id] || [];
      (group.options || []).forEach((opt) => {
        if (opt && opt.is_active !== false && chosenIds.includes(Number(opt.id))) {
          list.push({
            id: Number(opt.id),
            group_id: Number(group.id),
            group_name: String(group.name || ''),
            name: String(opt.name || ''),
            extra_price: Math.max(0, Number(opt.extra_price || 0)),
          });
        }
      });
    });
    return list;
  }, [activeGroups, selectedByGroup]);

  const unitPriceWithOptions = useMemo(() => {
    if (!selectedProduct) return 0;
    const extraSum = resolvedSelectedOptions.reduce(
      (sum, opt) => sum + Number(opt.extra_price || 0),
      0
    );
    return Number(selectedProduct.price || 0) + extraSum;
  }, [selectedProduct, resolvedSelectedOptions]);

  const handleToggleOption = (group, option) => {
    setOptionError(null);
    const optId = Number(option.id);

    setSelectedByGroup((prev) => {
      const current = prev[group.id] || [];

      if (group.type === 'single') {
        if (current.includes(optId)) {
          if (group.is_required || Number(group.min_select || 0) > 0) {
            return prev;
          }
          return { ...prev, [group.id]: [] };
        }
        return { ...prev, [group.id]: [optId] };
      }

      // multiple (checkbox)
      if (current.includes(optId)) {
        return { ...prev, [group.id]: current.filter((id) => id !== optId) };
      }

      const maxAllowed = Number(group.max_select || 0) > 0 ? Number(group.max_select) : 99;
      if (current.length >= maxAllowed) {
        setOptionError(`Nhóm "${group.name}" chỉ cho phép chọn tối đa ${maxAllowed} lựa chọn.`);
        return prev;
      }

      return { ...prev, [group.id]: [...current, optId] };
    });
  };

  const confirmAddProduct = () => {
    if (!selectedProduct) return;

    for (const group of activeGroups) {
      const chosenCount = (selectedByGroup[group.id] || []).length;
      const minRequired = group.is_required
        ? Math.max(1, Number(group.min_select || 1))
        : Math.max(0, Number(group.min_select || 0));
      const maxAllowed =
        group.type === 'single'
          ? 1
          : Number(group.max_select || 0) > 0
            ? Number(group.max_select)
            : 99;

      if (chosenCount < minRequired) {
        setOptionError(`Vui lòng chọn tối thiểu ${minRequired} lựa chọn cho nhóm "${group.name}".`);
        return;
      }
      if (chosenCount > maxAllowed) {
        setOptionError(`Nhóm "${group.name}" chỉ cho phép chọn tối đa ${maxAllowed} lựa chọn.`);
        return;
      }
    }

    addItem(selectedProduct, modalQty, modalNote, resolvedSelectedOptions);
    setSelectedProduct(null);
  };

  const filteredProducts = products.filter((p) => {
    const matchCat = !selectedCategoryId || Number(p.category_id) === Number(selectedCategoryId);
    const kw = searchText.trim().toLowerCase();
    const matchKw = !kw || String(p.name || '').toLowerCase().includes(kw);
    return matchCat && matchKw;
  });

  if (loading && products.length === 0) {
    return (
      <SafeAreaView style={[styles.safe, { backgroundColor: theme.background }]}>
        <LoadingState message="Đang tải thực đơn đồ uống..." />
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.background }]}>
      {/* Banner hình thức phục vụ: Tại bàn hoặc Mang đi */}
      <View
        style={[
          styles.tableBanner,
          {
            backgroundColor:
              orderType === 'takeaway' || activeTable ? '#DCFCE7' : '#FEF3C7',
          },
        ]}
      >
        <Ionicons
          name={
            orderType === 'takeaway'
              ? 'bag-handle'
              : activeTable
                ? 'checkmark-circle'
                : 'qr-code'
          }
          size={20}
          color={orderType === 'takeaway' || activeTable ? '#15803D' : '#B45309'}
        />
        <Text
          style={[
            styles.tableBannerText,
            { color: orderType === 'takeaway' || activeTable ? '#166534' : '#92400E' },
          ]}
        >
          {orderType === 'takeaway'
            ? 'Đặt Mang đi (Không cần quét QR bàn)'
            : activeTable
              ? `Dùng tại Bàn số ${activeTable.table_number} (${activeTable.capacity} ghế)`
              : 'Chưa chọn bàn - Quét QR hoặc chọn Mang đi'}
        </Text>
        {orderType === 'takeaway' ? (
          <Pressable
            onPress={() => setOrderType('dine_in')}
            style={styles.bannerActionHit}
          >
            <Text style={styles.tableBannerLink}>Tại bàn</Text>
          </Pressable>
        ) : (
          <View style={styles.bannerRightGroup}>
            <Pressable
              onPress={() => navigation.navigate('QrScanner')}
              style={styles.bannerActionHit}
            >
              <Text style={styles.tableBannerLink}>
                {activeTable ? 'Đổi bàn' : 'Quét QR'}
              </Text>
            </Pressable>
            <Pressable
              onPress={() => setOrderType('takeaway')}
              style={styles.bannerActionHit}
            >
              <Text style={styles.tableBannerLink}>Mang đi</Text>
            </Pressable>
          </View>
        )}
      </View>

      {/* Thanh tìm kiếm */}
      <View style={styles.searchWrap}>
        <View style={[styles.searchBox, { backgroundColor: theme.card, borderColor: theme.border }]}>
          <Ionicons name="search" size={18} color={theme.mutedForeground} />
          <TextInput
            value={searchText}
            onChangeText={setSearchText}
            placeholder="Tìm cà phê, trà trái cây, bánh ngọt..."
            placeholderTextColor={theme.mutedForeground}
            style={[styles.searchInput, { color: theme.foreground }]}
          />
          {searchText ? (
            <Pressable onPress={() => setSearchText('')} style={styles.clearSearchBtn}>
              <Ionicons name="close-circle" size={20} color={theme.mutedForeground} />
            </Pressable>
          ) : null}
        </View>
      </View>

      {/* Gợi ý chọn món bằng quiz */}
      {products.length > 0 ? (
        <Pressable
          onPress={() => setQuizVisible(true)}
          accessibilityRole="button"
          accessibilityLabel="Làm quiz gợi ý món"
          style={({ pressed }) => [
            styles.quizBanner,
            { backgroundColor: theme.muted, borderColor: theme.border, opacity: pressed ? 0.85 : 1 },
          ]}
        >
          <Text style={styles.quizEmoji}>🎯</Text>
          <View style={{ flex: 1 }}>
            <Text style={[styles.quizTitle, { color: theme.cardForeground }]}>
              Chưa biết hôm nay uống gì?
            </Text>
            <Text style={[styles.quizSub, { color: theme.mutedForeground }]}>
              Trả lời 5 câu nhanh để nhận gợi ý món hợp khẩu vị
            </Text>
          </View>
          <Ionicons name="chevron-forward" size={22} color={theme.primary} />
        </Pressable>
      ) : null}

      {/* Chip lọc danh mục */}
      <View style={styles.catWrap}>
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.catScroll}>
          <Pressable
            onPress={() => setSelectedCategoryId(null)}
            style={[
              styles.catChip,
              {
                backgroundColor: !selectedCategoryId ? theme.primary : theme.card,
                borderColor: !selectedCategoryId ? theme.primary : theme.border,
              },
            ]}
          >
            <Text
              style={{
                color: !selectedCategoryId ? theme.onPrimary : theme.foreground,
                fontWeight: '700',
                fontSize: 15,
              }}
            >
              Tất cả ({products.length})
            </Text>
          </Pressable>

          {categories.map((c) => {
            const active = Number(selectedCategoryId) === Number(c.id);
            return (
              <Pressable
                key={c.id}
                onPress={() => setSelectedCategoryId(c.id)}
                style={[
                  styles.catChip,
                  {
                    backgroundColor: active ? theme.primary : theme.card,
                    borderColor: active ? theme.primary : theme.border,
                  },
                ]}
              >
                <Text
                  style={{
                    color: active ? theme.onPrimary : theme.foreground,
                    fontWeight: '700',
                    fontSize: 15,
                  }}
                >
                  {c.name}
                </Text>
              </Pressable>
            );
          })}
        </ScrollView>
      </View>

      {errorMsg ? (
        <View style={styles.padded}>
          <ErrorState title="Lỗi tải thực đơn" message={errorMsg} onRetry={() => fetchCatalog()} />
        </View>
      ) : (
        <FlatList
          data={filteredProducts}
          keyExtractor={(item) => String(item.id)}
          contentContainerStyle={[
            styles.listContent,
            totalQuantity > 0 && { paddingBottom: 96 },
          ]}
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => fetchCatalog({ isRefresh: true })}
              tintColor={theme.primary}
            />
          }
          ListEmptyComponent={
            <EmptyState
              icon="cafe-outline"
              title="Không tìm thấy đồ uống"
              message="Hãy thử từ khóa tìm kiếm hoặc chọn danh mục khác."
            />
          }
          renderItem={({ item }) => {
            const isOut = item.status === 'out_of_stock';
            const imgUri = buildImageUrl(serverUrl, item.image_path, item.has_image);

            return (
              <Pressable
                disabled={isOut}
                onPress={() => openProductModal(item)}
                style={[
                  styles.productRow,
                  {
                    backgroundColor: theme.card,
                    borderColor: theme.border,
                    opacity: isOut ? 0.6 : 1,
                  },
                ]}
              >
                {imgUri ? (
                  <Image source={{ uri: imgUri }} style={styles.prodImg} resizeMode="cover" />
                ) : (
                  <View style={[styles.prodPlaceholder, { backgroundColor: theme.muted }]}>
                    <Ionicons name="cafe" size={28} color={theme.primary} />
                  </View>
                )}

                <View style={styles.prodInfo}>
                  <View style={styles.badgeLine}>
                    {item.is_best_seller ? (
                      <View style={styles.bestBadge}>
                        <Text style={styles.bestBadgeText}>Bán chạy</Text>
                      </View>
                    ) : null}
                    {isOut ? (
                      <View style={styles.outBadge}>
                        <Text style={styles.outBadgeText}>Hết hàng</Text>
                      </View>
                    ) : null}
                  </View>

                  <Text style={[styles.prodName, { color: theme.cardForeground }]}>
                    {item.name}
                  </Text>
                  <Text style={[styles.prodCategory, { color: theme.mutedForeground }]}>
                    {item.category_name || 'Đồ uống'}
                  </Text>
                  {item.description ? (
                    <Text
                      style={[styles.prodDesc, { color: theme.mutedForeground }]}
                      numberOfLines={2}
                    >
                      {item.description}
                    </Text>
                  ) : null}
                  <Text style={[styles.prodPrice, { color: theme.primary }]}>
                    {formatVnd(item.price)}
                  </Text>
                </View>

                <Pressable
                  disabled={isOut}
                  onPress={() => openProductModal(item)}
                  style={[
                    styles.addIconBtn,
                    { backgroundColor: isOut ? '#9CA3AF' : theme.primary },
                  ]}
                >
                  <Ionicons name="add" size={22} color="#FFFFFF" />
                </Pressable>
              </Pressable>
            );
          }}
        />
      )}

      {/* Thanh giỏ hàng nổi phía trên Bottom Tab */}
      {totalQuantity > 0 ? (
        <Pressable
          onPress={() => navigation.navigate('Cart')}
          style={[styles.floatingCart, { backgroundColor: theme.primary }]}
        >
          <View style={styles.floatingLeft}>
            <View style={styles.floatingCountPill}>
              <Text style={styles.floatingCountText}>{totalQuantity}</Text>
            </View>
            <Text style={styles.floatingLabel}>Xem Giỏ hàng & Đặt món</Text>
          </View>
          <Text style={styles.floatingPrice}>{formatVnd(subtotal)}</Text>
        </Pressable>
      ) : null}

      {/* Modal chọn nhóm tùy chọn (Size, Đường, Đá, Topping) + số lượng + ghi chú */}
      <Modal
        visible={Boolean(selectedProduct)}
        transparent
        animationType="slide"
        onRequestClose={() => setSelectedProduct(null)}
      >
        <View style={styles.modalBackdrop}>
          <Card style={styles.modalCard}>
            <View style={styles.modalHeader}>
              {buildImageUrl(serverUrl, selectedProduct?.image_path, selectedProduct?.has_image) ? (
                <Image
                  source={{
                    uri: buildImageUrl(serverUrl, selectedProduct?.image_path, selectedProduct?.has_image),
                  }}
                  style={styles.modalImg}
                  resizeMode="cover"
                />
              ) : (
                <View style={[styles.modalPlaceholder, { backgroundColor: theme.muted }]}>
                  <Ionicons name="cafe" size={28} color={theme.primary} />
                </View>
              )}
              <View style={{ flex: 1 }}>
                <Text style={[styles.modalTitle, { color: theme.cardForeground }]}>
                  {selectedProduct?.name}
                </Text>
                <Text style={[styles.modalPrice, { color: theme.primary }]}>
                  {activeGroups.length === 0
                    ? `Đơn giá: ${formatVnd(unitPriceWithOptions)}`
                    : `Giá gốc: ${formatVnd(selectedProduct?.price || 0)} - Đơn giá hiện tại: ${formatVnd(unitPriceWithOptions)}`}
                </Text>
              </View>
              <Pressable onPress={() => setSelectedProduct(null)} style={styles.closeModalBtn}>
                <Ionicons name="close" size={24} color={theme.mutedForeground} />
              </Pressable>
            </View>

            {selectedProduct?.description ? (
              <Text style={[styles.modalDesc, { color: theme.mutedForeground }]}>
                {selectedProduct.description}
              </Text>
            ) : null}

            {detailLoading ? (
              <View style={styles.inlineLoading}>
                <ActivityIndicator size="small" color={theme.primary} />
                <Text style={{ color: theme.mutedForeground, fontSize: 15 }}>
                  Đang đồng bộ tùy chọn món...
                </Text>
              </View>
            ) : null}

            {optionError ? (
              <View style={[styles.optionErrBox, { borderColor: theme.destructive }]}>
                <Text style={{ color: theme.destructive, fontSize: 15, fontWeight: '600' }}>
                  {optionError}
                </Text>
              </View>
            ) : null}

            <ScrollView style={styles.optionsScroll} showsVerticalScrollIndicator={false}>
              {activeGroups.map((group) => {
                const chosenIds = selectedByGroup[group.id] || [];
                const isSingle = group.type === 'single';
                const ruleLabel = isSingle
                  ? group.is_required
                    ? 'Bắt buộc chọn 1'
                    : 'Chọn tối đa 1'
                  : `Chọn tối đa ${group.max_select}`;

                return (
                  <View key={group.id} style={styles.optionGroupBlock}>
                    <View style={styles.groupHeaderRow}>
                      <Text style={[styles.groupTitle, { color: theme.cardForeground }]}>
                        {group.name}
                      </Text>
                      <View
                        style={[
                          styles.ruleBadge,
                          {
                            backgroundColor: group.is_required ? '#FEF3C7' : theme.muted,
                          },
                        ]}
                      >
                        <Text
                          style={{
                            color: group.is_required ? '#92400E' : theme.mutedForeground,
                            fontSize: 13,
                            fontWeight: '700',
                          }}
                        >
                          {ruleLabel}
                        </Text>
                      </View>
                    </View>

                    {(group.options || [])
                      .filter((opt) => opt && opt.is_active !== false)
                      .map((opt) => {
                        const checked = chosenIds.includes(Number(opt.id));
                        const iconName = isSingle
                          ? checked
                            ? 'radio-button-on'
                            : 'radio-button-off'
                          : checked
                            ? 'checkbox'
                            : 'square-outline';

                        return (
                          <Pressable
                            key={opt.id}
                            onPress={() => handleToggleOption(group, opt)}
                            style={[
                              styles.optionItemRow,
                              {
                                borderColor: checked ? theme.primary : theme.border,
                                backgroundColor: checked ? theme.muted : theme.background,
                              },
                            ]}
                          >
                            <View style={styles.optionLeft}>
                              <Ionicons
                                name={iconName}
                                size={22}
                                color={checked ? theme.primary : theme.mutedForeground}
                              />
                              <Text
                                style={[
                                  styles.optionName,
                                  {
                                    color: theme.cardForeground,
                                    fontWeight: checked ? '700' : '500',
                                  },
                                ]}
                              >
                                {opt.name}
                              </Text>
                            </View>
                            <Text
                              style={[
                                styles.optionPrice,
                                {
                                  color:
                                    Number(opt.extra_price || 0) > 0
                                      ? theme.primary
                                      : theme.mutedForeground,
                                },
                              ]}
                            >
                              {Number(opt.extra_price || 0) > 0
                                ? `+${formatVnd(opt.extra_price)}`
                                : '+0 đ'}
                            </Text>
                          </Pressable>
                        );
                      })}
                  </View>
                );
              })}

              <View style={styles.noteSection}>
                <Text style={[styles.groupTitle, { color: theme.cardForeground }]}>
                  Ghi chú thêm cho Barista
                </Text>
                <TextInput
                  value={modalNote}
                  onChangeText={setModalNote}
                  placeholder="Ghi chú riêng (VD: Ít sữa tươi, mang ra sau)..."
                  placeholderTextColor={theme.mutedForeground}
                  style={[
                    styles.noteInput,
                    {
                      backgroundColor: theme.background,
                      borderColor: theme.border,
                      color: theme.foreground,
                    },
                  ]}
                />
              </View>
            </ScrollView>

            <View style={styles.qtyRow}>
              <Text style={[styles.subLabel, { color: theme.cardForeground }]}>Số lượng:</Text>
              <View style={styles.stepper}>
                <Pressable
                  onPress={() => setModalQty((q) => Math.max(1, q - 1))}
                  style={[styles.stepBtn, { borderColor: theme.border }]}
                >
                  <Ionicons name="remove" size={20} color={theme.foreground} />
                </Pressable>
                <Text style={[styles.qtyNumber, { color: theme.cardForeground }]}>
                  {modalQty}
                </Text>
                <Pressable
                  onPress={() => setModalQty((q) => Math.min(50, q + 1))}
                  style={[styles.stepBtn, { borderColor: theme.border }]}
                >
                  <Ionicons name="add" size={20} color={theme.foreground} />
                </Pressable>
              </View>
            </View>

            <Button
              title={`Thêm vào giỏ - ${formatVnd(unitPriceWithOptions * modalQty)}`}
              icon="cart-outline"
              variant="primary"
              onPress={confirmAddProduct}
            />
          </Card>
        </View>
      </Modal>

      <DrinkQuizModal
        visible={quizVisible}
        onClose={() => setQuizVisible(false)}
        products={products}
        serverUrl={serverUrl}
        onPick={handleQuizPick}
      />
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  padded: { padding: 16 },
  tableBanner: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    paddingHorizontal: 14,
    minHeight: 48,
    paddingVertical: 10,
  },
  tableBannerText: { flex: 1, fontSize: 15, fontWeight: '700' },
  tableBannerLink: { fontSize: 15, fontWeight: '800', color: '#2563EB' },
  bannerRightGroup: { flexDirection: 'row', alignItems: 'center', gap: 10 },
  bannerActionHit: { minHeight: 44, justifyContent: 'center', paddingHorizontal: 4 },
  searchWrap: { paddingHorizontal: 16, paddingTop: 10 },
  searchBox: {
    flexDirection: 'row',
    alignItems: 'center',
    borderWidth: 1,
    borderRadius: 12,
    paddingHorizontal: 12,
    minHeight: 48,
    gap: 8,
  },
  searchInput: { flex: 1, fontSize: 15, paddingVertical: 8 },
  clearSearchBtn: {
    width: 44,
    height: 44,
    alignItems: 'center',
    justifyContent: 'center',
  },
  catWrap: { paddingVertical: 10 },
  quizBanner: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    marginHorizontal: 16,
    marginTop: 10,
    paddingHorizontal: 14,
    paddingVertical: 10,
    minHeight: 56,
    borderWidth: 1,
    borderRadius: 14,
  },
  quizEmoji: { fontSize: 24 },
  quizTitle: { fontSize: 15, fontWeight: '800' },
  quizSub: { fontSize: 13, marginTop: 1 },
  catScroll: { paddingHorizontal: 16, gap: 8 },
  catChip: {
    borderWidth: 1,
    borderRadius: 999,
    paddingHorizontal: 16,
    minHeight: 44,
    alignItems: 'center',
    justifyContent: 'center',
  },
  listContent: { paddingHorizontal: 16, paddingBottom: 24, gap: 10 },
  productRow: {
    flexDirection: 'row',
    alignItems: 'center',
    borderWidth: 1,
    borderRadius: 16,
    padding: 12,
    gap: 12,
  },
  prodImg: { width: 74, height: 74, borderRadius: 12 },
  prodPlaceholder: {
    width: 74,
    height: 74,
    borderRadius: 12,
    alignItems: 'center',
    justifyContent: 'center',
  },
  prodInfo: { flex: 1, gap: 3 },
  badgeLine: { flexDirection: 'row', gap: 6 },
  bestBadge: {
    backgroundColor: '#FEF3C7',
    paddingHorizontal: 8,
    paddingVertical: 2,
    borderRadius: 6,
  },
  bestBadgeText: { color: '#B45309', fontSize: 12, fontWeight: '800' },
  outBadge: {
    backgroundColor: '#FEE2E2',
    paddingHorizontal: 8,
    paddingVertical: 2,
    borderRadius: 6,
  },
  outBadgeText: { color: '#DC2626', fontSize: 12, fontWeight: '800' },
  prodName: { fontSize: 16, fontWeight: '700' },
  prodCategory: { fontSize: 14 },
  prodDesc: { fontSize: 13, lineHeight: 18 },
  prodPrice: { fontSize: 15, fontWeight: '800', marginTop: 2 },
  addIconBtn: {
    width: 44,
    height: 44,
    borderRadius: 12,
    alignItems: 'center',
    justifyContent: 'center',
  },
  floatingCart: {
    position: 'absolute',
    left: 16,
    right: 16,
    bottom: 12,
    borderRadius: 16,
    paddingHorizontal: 16,
    minHeight: 52,
    paddingVertical: 13,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    elevation: 6,
  },
  floatingLeft: { flexDirection: 'row', alignItems: 'center', gap: 10 },
  floatingCountPill: {
    backgroundColor: '#FFFFFF',
    borderRadius: 999,
    minWidth: 28,
    height: 28,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 6,
  },
  floatingCountText: { color: '#4A3222', fontWeight: '800', fontSize: 15 },
  floatingLabel: { color: '#FFFFFF', fontWeight: '700', fontSize: 15 },
  floatingPrice: { color: '#FDE68A', fontWeight: '800', fontSize: 16 },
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
    maxHeight: '88%',
  },
  modalHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    gap: 12,
  },
  modalImg: {
    width: 68,
    height: 68,
    borderRadius: 14,
  },
  modalPlaceholder: {
    width: 68,
    height: 68,
    borderRadius: 14,
    alignItems: 'center',
    justifyContent: 'center',
  },
  closeModalBtn: {
    width: 44,
    height: 44,
    alignItems: 'center',
    justifyContent: 'center',
  },
  modalTitle: { fontSize: 19, fontWeight: '800' },
  modalPrice: { fontSize: 15, fontWeight: '700', marginTop: 4 },
  modalDesc: { fontSize: 14, lineHeight: 20 },
  inlineLoading: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  optionErrBox: {
    borderWidth: 1,
    borderRadius: 10,
    padding: 10,
    backgroundColor: '#FEE2E2',
  },
  optionsScroll: {
    maxHeight: 380,
  },
  optionGroupBlock: {
    marginBottom: 14,
    gap: 8,
  },
  groupHeaderRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    gap: 8,
  },
  groupTitle: { fontSize: 16, fontWeight: '800' },
  ruleBadge: {
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 999,
  },
  optionItemRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    borderWidth: 1,
    borderRadius: 12,
    paddingHorizontal: 12,
    minHeight: 46,
    paddingVertical: 8,
  },
  optionLeft: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    flex: 1,
  },
  optionName: { fontSize: 15 },
  optionPrice: { fontSize: 15, fontWeight: '700' },
  noteSection: {
    gap: 8,
    marginBottom: 8,
  },
  subLabel: { fontSize: 16, fontWeight: '700' },
  noteInput: {
    borderWidth: 1,
    borderRadius: 12,
    paddingHorizontal: 12,
    minHeight: 46,
    fontSize: 15,
  },
  qtyRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  stepper: { flexDirection: 'row', alignItems: 'center', gap: 14 },
  stepBtn: {
    width: 44,
    height: 44,
    borderRadius: 10,
    borderWidth: 1,
    alignItems: 'center',
    justifyContent: 'center',
  },
  qtyNumber: { fontSize: 18, fontWeight: '800', minWidth: 28, textAlign: 'center' },
});

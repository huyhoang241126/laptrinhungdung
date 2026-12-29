import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Linking,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useIsFocused } from '@react-navigation/native';
import { CameraView, useCameraPermissions } from 'expo-camera';
import { Ionicons } from '@expo/vector-icons';
import Button from '../components/Button';
import Card from '../components/Card';
import { useCart } from '../context/CartContext';
import { useTheme } from '../context/ThemeContext';
import api from '../services/api';
import { confirmAction } from '../utils/alert';
import { getApiErrorMessage } from '../utils/errors';

const QR_PREFIX = 'COFFEE_QR|';
const SCAN_UNLOCK_DELAY_MS = 1500;

export function isManualTableAllowed() {
  const raw = process.env.EXPO_PUBLIC_ALLOW_MANUAL_TABLE;
  if (raw !== undefined && String(raw).trim() !== '') {
    return String(raw).trim().toLowerCase() === 'true';
  }
  return typeof __DEV__ !== 'undefined' && Boolean(__DEV__);
}

export default function QrScannerScreen({ navigation }) {
  const theme = useTheme();
  const isFocused = useIsFocused();
  const { activeTable, items, totalQuantity, setActiveTable, setOrderType } = useCart();
  const [permission, requestPermission] = useCameraPermissions();

  const isWeb = Platform.OS === 'web';
  const allowManualTable = isManualTableAllowed();

  const [verifying, setVerifying] = useState(false);
  const [manualMode, setManualMode] = useState(isWeb && allowManualTable);
  const [manualTableNumber, setManualTableNumber] = useState('');
  const [torchEnabled, setTorchEnabled] = useState(false);
  const [prevFocused, setPrevFocused] = useState(isFocused);
  const [errorMsg, setErrorMsg] = useState(null);

  if (prevFocused !== isFocused) {
    setPrevFocused(isFocused);
    if (!isFocused && torchEnabled) {
      setTorchEnabled(false);
    }
  }

  const scanLockRef = useRef(false);
  const inFlightRef = useRef(false);
  const unlockTimerRef = useRef(null);
  const isMountedRef = useRef(true);

  const clearUnlockTimer = useCallback(() => {
    if (unlockTimerRef.current !== null) {
      clearTimeout(unlockTimerRef.current);
      unlockTimerRef.current = null;
    }
  }, []);

  const scheduleScanUnlock = useCallback(
    (delayMs = SCAN_UNLOCK_DELAY_MS) => {
      clearUnlockTimer();
      unlockTimerRef.current = setTimeout(() => {
        unlockTimerRef.current = null;
        if (isMountedRef.current && !inFlightRef.current) {
          scanLockRef.current = false;
        }
      }, delayMs);
    },
    [clearUnlockTimer]
  );

  useEffect(() => {
    isMountedRef.current = true;
    return () => {
      isMountedRef.current = false;
      clearUnlockTimer();
    };
  }, [clearUnlockTimer]);

  // Mở khóa quét khi màn hình được focus lại; dọn timer khi rời màn hình
  useEffect(() => {
    if (isFocused) {
      clearUnlockTimer();
      if (!inFlightRef.current) {
        scanLockRef.current = false;
      }
    } else {
      clearUnlockTimer();
    }
  }, [isFocused, clearUnlockTimer]);

  const navigateToMenu = useCallback(() => {
    if (typeof navigation.popTo === 'function') {
      navigation.popTo('MainTabs', { screen: 'Menu' });
      return;
    }
    navigation.navigate('MainTabs', { screen: 'Menu' });
  }, [navigation]);

  const verifyTable = useCallback(
    async (params) => {
      if (inFlightRef.current) return;

      clearUnlockTimer();
      inFlightRef.current = true;
      scanLockRef.current = true;
      setVerifying(true);
      setErrorMsg(null);

      try {
        const res = await api.get('/customer/tables/verify-qr', { params });
        if (!isMountedRef.current) return;

        const tablePayload = res.data?.data ?? res.data;
        const nextTableId = tablePayload?.table_id ?? tablePayload?.id;
        const nextTableNumber = Number(tablePayload?.table_number || 0);
        const currentTableId = activeTable?.table_id ?? activeTable?.id;
        const isSwitchingTableWithItems =
          Boolean(activeTable) &&
          items.length > 0 &&
          Number(currentTableId) !== Number(nextTableId);

        if (isSwitchingTableWithItems) {
          const itemCount = totalQuantity > 0 ? totalQuantity : items.length;
          confirmAction({
            title: 'Đổi sang bàn khác?',
            message: `Giỏ hàng đang có ${itemCount} món ở Bàn số ${activeTable.table_number}. Bạn có muốn chuyển sang Bàn số ${nextTableNumber} và giữ nguyên các món đã chọn không?`,
            confirmText: `Chuyển sang Bàn ${nextTableNumber}`,
            cancelText: 'Giữ bàn cũ',
            onConfirm: () => {
              setActiveTable(tablePayload);
              navigateToMenu();
            },
            onCancel: () => {
              scheduleScanUnlock();
            },
          });
          return;
        }

        setActiveTable(tablePayload);
        navigateToMenu();
      } catch (err) {
        if (!isMountedRef.current) return;
        setErrorMsg(getApiErrorMessage(err, 'Mã QR bàn không hợp lệ hoặc đã thay đổi.'));
        scheduleScanUnlock();
      } finally {
        inFlightRef.current = false;
        if (isMountedRef.current) {
          setVerifying(false);
        }
      }
    },
    [
      activeTable,
      clearUnlockTimer,
      items.length,
      navigateToMenu,
      scheduleScanUnlock,
      setActiveTable,
      totalQuantity,
    ]
  );

  const handleBarcodeScanned = ({ data }) => {
    if (!data || scanLockRef.current || inFlightRef.current) return;

    const trimmed = String(data).trim();
    if (!trimmed.startsWith(QR_PREFIX) || trimmed.slice(QR_PREFIX.length).trim() === '') {
      scanLockRef.current = true;
      setErrorMsg('Mã QR không thuộc hệ thống quán. Vui lòng quét mã QR đặt trên bàn.');
      scheduleScanUnlock();
      return;
    }

    verifyTable({ token: trimmed });
  };

  const handleManualTableSelect = (num) => {
    if (!allowManualTable || inFlightRef.current) return;
    verifyTable({ table_number: num });
  };

  const handleManualSubmit = () => {
    if (!allowManualTable || inFlightRef.current) return;
    const num = parseInt(manualTableNumber, 10);
    if (!num || num < 1) {
      setErrorMsg('Vui lòng nhập số bàn hợp lệ (ví dụ từ 1 đến 10).');
      return;
    }
    verifyTable({ table_number: num });
  };

  const handleToggleManualMode = () => {
    if (!allowManualTable || isWeb) return;
    setTorchEnabled(false);
    setManualMode((prev) => !prev);
  };

  const handleSwitchTakeaway = () => {
    setOrderType('takeaway');
    navigateToMenu();
  };

  const showCameraSection = !isWeb && (!allowManualTable || !manualMode);
  const showManualSection = allowManualTable && (isWeb || manualMode);
  const showWebPhoneOnlyNotice = isWeb && !allowManualTable;

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.background }]}>
      <View style={styles.header}>
        <Pressable
          onPress={() => navigation.goBack()}
          style={styles.backBtn}
          accessibilityRole="button"
          accessibilityLabel="Quay lại"
        >
          <Ionicons name="arrow-back" size={22} color={theme.foreground} />
        </Pressable>
        <Text style={[styles.headerTitle, { color: theme.foreground }]}>
          Quét Mã QR Tại Bàn
        </Text>
        {allowManualTable && !isWeb ? (
          <Pressable
            onPress={handleToggleManualMode}
            style={[styles.modeSwitchBtn, { borderColor: theme.primary }]}
            accessibilityRole="button"
          >
            <Text style={{ color: theme.primary, fontSize: 12, fontWeight: '700' }}>
              {manualMode ? 'Mở Camera' : 'Nhập số bàn'}
            </Text>
          </Pressable>
        ) : (
          <View style={styles.headerSpacer} />
        )}
      </View>

      <ScrollView contentContainerStyle={styles.container} keyboardShouldPersistTaps="handled">
        {errorMsg ? (
          <View style={[styles.errorBanner, { borderColor: theme.destructive }]}>
            <Ionicons name="alert-circle" size={20} color={theme.destructive} />
            <Text style={{ color: theme.destructive, flex: 1, fontWeight: '600' }}>
              {errorMsg}
            </Text>
          </View>
        ) : null}

        {showWebPhoneOnlyNotice ? (
          <Card style={styles.cameraCard}>
            <View style={styles.permBox}>
              <Ionicons name="phone-portrait-outline" size={44} color={theme.primary} />
              <Text style={[styles.manualTitle, { color: theme.cardForeground, textAlign: 'center' }]}>
                Vui lòng dùng điện thoại để quét mã QR
              </Text>
              <Text style={[styles.permText, { color: theme.mutedForeground }]}>
                Trình duyệt web không hỗ trợ quét mã QR tại bàn ở chế độ hiện tại. Hãy mở ứng dụng trên điện thoại để quét mã đặt trên bàn, hoặc đặt Mang đi.
              </Text>
              <View style={styles.webActionRow}>
                <Button
                  title="Đặt Mang đi"
                  icon="bag-handle-outline"
                  variant="primary"
                  onPress={handleSwitchTakeaway}
                />
                <Button
                  title="Quay lại"
                  variant="outline"
                  onPress={() => navigation.goBack()}
                />
              </View>
            </View>
          </Card>
        ) : null}

        {showCameraSection ? (
          <Card style={styles.cameraCard}>
            {!permission ? (
              <ActivityIndicator size="large" color={theme.primary} />
            ) : !permission.granted ? (
              <View style={styles.permBox}>
                <Ionicons name="camera-outline" size={44} color={theme.primary} />
                <Text style={[styles.permText, { color: theme.cardForeground }]}>
                  {permission.canAskAgain === false
                    ? 'Ứng dụng đã bị từ chối quyền Camera. Vui lòng mở Cài đặt để bật lại quyền Camera và quét mã QR tại bàn.'
                    : 'Cho phép ứng dụng sử dụng Camera để quét mã QR đặt trên bàn của bạn.'}
                </Text>
                {permission.canAskAgain === false ? (
                  <Button
                    title="Mở Cài đặt"
                    icon="settings-outline"
                    variant="primary"
                    onPress={() => Linking.openSettings()}
                  />
                ) : (
                  <Button
                    title="Cấp quyền Camera"
                    icon="camera"
                    variant="primary"
                    onPress={requestPermission}
                  />
                )}
              </View>
            ) : (
              <View style={styles.cameraWrap}>
                {isFocused ? (
                  <CameraView
                    testID="qr-camera-view"
                    style={styles.camera}
                    facing="back"
                    enableTorch={torchEnabled}
                    barcodeScannerSettings={{ barcodeTypes: ['qr'] }}
                    onBarcodeScanned={verifying ? undefined : handleBarcodeScanned}
                  />
                ) : (
                  <View style={[styles.camera, styles.cameraPaused]} />
                )}
                <View pointerEvents="none" style={styles.qrFrameOverlay} />
                <Pressable
                  testID="qr-torch-toggle"
                  onPress={() => setTorchEnabled((prev) => !prev)}
                  style={styles.torchBtn}
                  accessibilityRole="button"
                  accessibilityLabel={torchEnabled ? 'Tắt đèn pin' : 'Bật đèn pin'}
                >
                  <Ionicons
                    name={torchEnabled ? 'flash' : 'flash-outline'}
                    size={18}
                    color="#FFFFFF"
                  />
                  <Text style={styles.torchBtnText}>
                    {torchEnabled ? 'Tắt đèn pin' : 'Bật đèn pin'}
                  </Text>
                </Pressable>
                {verifying ? (
                  <View style={styles.verifyingOverlay}>
                    <ActivityIndicator size="large" color="#FFFFFF" />
                    <Text style={styles.verifyingText}>Đang xác nhận mã bàn...</Text>
                  </View>
                ) : null}
              </View>
            )}
            <Text style={[styles.cameraHint, { color: theme.mutedForeground }]}>
              Hướng camera vào mã QR đặt trên bàn của bạn
            </Text>
          </Card>
        ) : null}

        {showManualSection ? (
          <Card style={styles.manualCard}>
            <Text style={[styles.manualTitle, { color: theme.cardForeground }]}>
              Chọn hoặc Nhập số bàn thủ công
            </Text>
            <Text style={[styles.manualSub, { color: theme.mutedForeground }]}>
              Chế độ demo hỗ trợ nhanh khi dùng máy ảo Android / Web:
            </Text>

            <View style={styles.quickGrid}>
              {[1, 2, 3, 4, 5, 6, 7, 8, 9, 10].map((num) => (
                <Pressable
                  key={num}
                  disabled={verifying}
                  onPress={() => handleManualTableSelect(num)}
                  style={[
                    styles.tableQuickBtn,
                    { backgroundColor: theme.muted, borderColor: theme.border },
                  ]}
                >
                  <Text style={[styles.tableQuickText, { color: theme.cardForeground }]}>
                    Bàn {num}
                  </Text>
                </Pressable>
              ))}
            </View>

            <View style={styles.manualInputRow}>
              <TextInput
                value={manualTableNumber}
                onChangeText={setManualTableNumber}
                placeholder="Nhập số bàn khác..."
                placeholderTextColor={theme.mutedForeground}
                keyboardType="numeric"
                style={[
                  styles.manualInput,
                  {
                    backgroundColor: theme.background,
                    borderColor: theme.border,
                    color: theme.foreground,
                  },
                ]}
              />
              <Button
                title="Xác nhận"
                variant="primary"
                loading={verifying}
                disabled={verifying}
                onPress={handleManualSubmit}
              />
            </View>
          </Card>
        ) : null}
      </ScrollView>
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
  backBtn: { width: 40, height: 40, justifyContent: 'center' },
  headerSpacer: { width: 40, height: 40 },
  headerTitle: { fontSize: 19, fontWeight: '800' },
  modeSwitchBtn: {
    borderWidth: 1,
    borderRadius: 999,
    paddingHorizontal: 12,
    paddingVertical: 6,
  },
  container: { padding: 16, gap: 16 },
  errorBanner: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    borderWidth: 1,
    borderRadius: 12,
    padding: 12,
    backgroundColor: '#FEE2E2',
  },
  cameraCard: { gap: 12, alignItems: 'center' },
  permBox: { alignItems: 'center', gap: 12, paddingVertical: 16, width: '100%' },
  permText: { fontSize: 15, textAlign: 'center', lineHeight: 22 },
  webActionRow: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    justifyContent: 'center',
    gap: 10,
    marginTop: 4,
  },
  cameraWrap: {
    width: '100%',
    height: 280,
    borderRadius: 16,
    overflow: 'hidden',
    alignItems: 'center',
    justifyContent: 'center',
  },
  camera: { width: '100%', height: '100%' },
  cameraPaused: { backgroundColor: '#111827' },
  qrFrameOverlay: {
    position: 'absolute',
    width: 190,
    height: 190,
    borderWidth: 3,
    borderColor: '#FBBF24',
    borderRadius: 18,
  },
  torchBtn: {
    position: 'absolute',
    bottom: 12,
    right: 12,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: 'rgba(0,0,0,0.65)',
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: 999,
  },
  torchBtnText: {
    color: '#FFFFFF',
    fontSize: 13,
    fontWeight: '700',
  },
  verifyingOverlay: {
    ...StyleSheet.absoluteFillObject,
    backgroundColor: 'rgba(0,0,0,0.6)',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
  },
  verifyingText: { color: '#FFFFFF', fontWeight: '700' },
  cameraHint: { fontSize: 13, textAlign: 'center' },
  manualCard: { gap: 12 },
  manualTitle: { fontSize: 17, fontWeight: '800' },
  manualSub: { fontSize: 13 },
  quickGrid: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  tableQuickBtn: {
    width: '18%',
    minWidth: 58,
    borderWidth: 1,
    borderRadius: 10,
    paddingVertical: 10,
    alignItems: 'center',
  },
  tableQuickText: { fontSize: 13, fontWeight: '700' },
  manualInputRow: { flexDirection: 'row', gap: 8, alignItems: 'center' },
  manualInput: {
    flex: 1,
    borderWidth: 1,
    borderRadius: 12,
    paddingHorizontal: 12,
    minHeight: 46,
    fontSize: 15,
  },
});

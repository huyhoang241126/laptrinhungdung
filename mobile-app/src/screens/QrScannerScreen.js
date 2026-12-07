import React, { useRef, useState } from 'react';
import {
  ActivityIndicator,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { CameraView, useCameraPermissions } from 'expo-camera';
import { Ionicons } from '@expo/vector-icons';
import Button from '../components/Button';
import Card from '../components/Card';
import { useCart } from '../context/CartContext';
import { useTheme } from '../context/ThemeContext';
import api from '../services/api';
import { getApiErrorMessage } from '../utils/errors';

export default function QrScannerScreen({ navigation }) {
  const theme = useTheme();
  const { setActiveTable } = useCart();
  const [permission, requestPermission] = useCameraPermissions();

  const [verifying, setVerifying] = useState(false);
  const [manualMode, setManualMode] = useState(Platform.OS === 'web');
  const [manualTableNumber, setManualTableNumber] = useState('');
  const [errorMsg, setErrorMsg] = useState(null);

  const scanLockRef = useRef(false);

  const verifyTable = async (params) => {
    if (scanLockRef.current) return;
    scanLockRef.current = true;
    setVerifying(true);
    setErrorMsg(null);

    try {
      const res = await api.get('/customer/tables/verify-qr', { params });
      const tablePayload = res.data?.data ?? res.data;
      setActiveTable(tablePayload);
      navigation.navigate('MainTabs', { screen: 'Menu' });
    } catch (err) {
      setErrorMsg(getApiErrorMessage(err, 'Mã QR bàn không hợp lệ hoặc đã thay đổi.'));
      setTimeout(() => {
        scanLockRef.current = false;
      }, 1500);
    } finally {
      setVerifying(false);
    }
  };

  const handleBarcodeScanned = ({ data }) => {
    if (!data || scanLockRef.current) return;
    verifyTable({ token: String(data).trim() });
  };

  const handleManualTableSelect = (num) => {
    scanLockRef.current = false;
    verifyTable({ table_number: num });
  };

  const handleManualSubmit = () => {
    const num = parseInt(manualTableNumber, 10);
    if (!num || num < 1) {
      setErrorMsg('Vui lòng nhập số bàn hợp lệ (ví dụ từ 1 đến 10).');
      return;
    }
    scanLockRef.current = false;
    verifyTable({ table_number: num });
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.background }]}>
      <View style={styles.header}>
        <Pressable onPress={() => navigation.goBack()} style={styles.backBtn}>
          <Ionicons name="arrow-back" size={22} color={theme.foreground} />
        </Pressable>
        <Text style={[styles.headerTitle, { color: theme.foreground }]}>
          Quét Mã QR Tại Bàn
        </Text>
        <Pressable
          onPress={() => setManualMode((m) => !m)}
          style={[styles.modeSwitchBtn, { borderColor: theme.primary }]}
        >
          <Text style={{ color: theme.primary, fontSize: 12, fontWeight: '700' }}>
            {manualMode ? 'Mở Camera' : 'Nhập số bàn'}
          </Text>
        </Pressable>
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

        {!manualMode && Platform.OS !== 'web' ? (
          <Card style={styles.cameraCard}>
            {!permission ? (
              <ActivityIndicator size="large" color={theme.primary} />
            ) : !permission.granted ? (
              <View style={styles.permBox}>
                <Ionicons name="camera-outline" size={44} color={theme.primary} />
                <Text style={[styles.permText, { color: theme.cardForeground }]}>
                  Cho phép ứng dụng sử dụng Camera để quét mã QR đặt trên bàn của bạn.
                </Text>
                <Button
                  title="Cấp quyền Camera"
                  icon="camera"
                  variant="primary"
                  onPress={requestPermission}
                />
              </View>
            ) : (
              <View style={styles.cameraWrap}>
                <CameraView
                  style={styles.camera}
                  facing="back"
                  barcodeScannerSettings={{ barcodeTypes: ['qr'] }}
                  onBarcodeScanned={verifying ? undefined : handleBarcodeScanned}
                />
                <View style={styles.qrFrameOverlay} />
                {verifying ? (
                  <View style={styles.verifyingOverlay}>
                    <ActivityIndicator size="large" color="#FFFFFF" />
                    <Text style={styles.verifyingText}>Đang xác nhận mã bàn...</Text>
                  </View>
                ) : null}
              </View>
            )}
            <Text style={[styles.cameraHint, { color: theme.mutedForeground }]}>
              Hướng camera vào thẻ mã QR `COFFEE_QR|...` đặt trên bàn
            </Text>
          </Card>
        ) : null}

        {/* Khối Chọn / Nhập số bàn thủ công dành cho Máy ảo Android & Web Preview */}
        <Card style={styles.manualCard}>
          <Text style={[styles.manualTitle, { color: theme.cardForeground }]}>
            Chọn hoặc Nhập số bàn thủ công
          </Text>
          <Text style={[styles.manualSub, { color: theme.mutedForeground }]}>
            Hỗ trợ nhanh khi dùng máy ảo Android / Web không có Camera:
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
  permBox: { alignItems: 'center', gap: 12, paddingVertical: 16 },
  permText: { fontSize: 15, textAlign: 'center', lineHeight: 22 },
  cameraWrap: {
    width: '100%',
    height: 280,
    borderRadius: 16,
    overflow: 'hidden',
    alignItems: 'center',
    justifyContent: 'center',
  },
  camera: { width: '100%', height: '100%' },
  qrFrameOverlay: {
    position: 'absolute',
    width: 190,
    height: 190,
    borderWidth: 3,
    borderColor: '#FBBF24',
    borderRadius: 18,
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


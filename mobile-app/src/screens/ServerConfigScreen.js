import React, { useState } from 'react';
import {
  KeyboardAvoidingView,
  Platform,
  Pressable,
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
import { useAuth } from '../context/AuthContext';
import { useTheme } from '../context/ThemeContext';
import { pingServer } from '../services/api';
import { normalizeServerUrl } from '../services/storage';

export default function ServerConfigScreen({ navigation }) {
  const theme = useTheme();
  const { serverUrl, saveServerConfig } = useAuth();

  const [inputUrl, setInputUrl] = useState(serverUrl || 'http://192.168.1.10:8000');
  const [testing, setTesting] = useState(false);
  const [saving, setSaving] = useState(false);
  const [pingResult, setPingResult] = useState(null);
  const [errorMsg, setErrorMsg] = useState(null);

  const normalizedPreview = normalizeServerUrl(inputUrl);
  const canGoBack = navigation?.canGoBack?.() ?? false;

  const handlePing = async () => {
    setErrorMsg(null);
    setTesting(true);
    try {
      const res = await pingServer(inputUrl);
      setPingResult(res);
    } finally {
      setTesting(false);
    }
  };

  const handleSaveAndContinue = async () => {
    setErrorMsg(null);
    if (!normalizedPreview) {
      setErrorMsg('Địa chỉ máy chủ chưa hợp lệ. Ví dụ đúng: http://192.168.1.10:8000');
      return;
    }

    setSaving(true);
    try {
      await saveServerConfig(inputUrl);
      if (canGoBack) {
        navigation.goBack();
      }
    } catch (err) {
      setErrorMsg(err?.message || 'Không thể lưu cấu hình máy chủ.');
    } finally {
      setSaving(false);
    }
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.background }]}>
      <KeyboardAvoidingView
        style={styles.flex}
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        <ScrollView contentContainerStyle={styles.container} keyboardShouldPersistTaps="handled">
          {canGoBack ? (
            <Pressable onPress={() => navigation.goBack()} style={styles.backBtn}>
              <Ionicons name="arrow-back" size={22} color={theme.foreground} />
              <Text style={[styles.backText, { color: theme.foreground }]}>Quay lại</Text>
            </Pressable>
          ) : null}

          <View style={styles.hero}>
            <View style={[styles.iconBox, { backgroundColor: theme.primary }]}>
              <Ionicons name="cafe" size={34} color={theme.onPrimary} />
            </View>
            <Text style={[styles.title, { color: theme.foreground }]}>
              Kết nối Máy chủ Quán Cà phê
            </Text>
            <Text style={[styles.subtitle, { color: theme.mutedForeground }]}>
              Nhập địa chỉ IP máy tính đang chạy Laravel Backend trong mạng Wi-Fi / Hotspot (cổng 8000)
            </Text>
          </View>

          <Card style={styles.card}>
            <Text style={[styles.label, { color: theme.cardForeground }]}>
              Địa chỉ IP Máy chủ (`@coffee/server_url`)
            </Text>
            <TextInput
              value={inputUrl}
              onChangeText={(txt) => {
                setInputUrl(txt);
                setErrorMsg(null);
                setPingResult(null);
              }}
              placeholder="VD: http://192.168.1.10:8000"
              placeholderTextColor={theme.mutedForeground}
              autoCapitalize="none"
              autoCorrect={false}
              keyboardType="url"
              style={[
                styles.input,
                {
                  backgroundColor: theme.background,
                  borderColor: errorMsg ? theme.destructive : theme.border,
                  color: theme.foreground,
                },
              ]}
            />

            {normalizedPreview ? (
              <Text style={[styles.previewText, { color: theme.info }]}>
                Chuẩn hóa API: {normalizedPreview}/api
              </Text>
            ) : null}

            {errorMsg ? (
              <Text style={[styles.errorText, { color: theme.destructive }]}>{errorMsg}</Text>
            ) : null}

            <View style={styles.presetRow}>
              {['http://127.0.0.1:8000', 'http://10.0.2.2:8000'].map((preset) => (
                <Pressable
                  key={preset}
                  onPress={() => {
                    setInputUrl(preset);
                    setPingResult(null);
                    setErrorMsg(null);
                  }}
                  style={[styles.presetChip, { backgroundColor: theme.muted, borderColor: theme.border }]}
                >
                  <Text style={[styles.presetText, { color: theme.cardForeground }]}>{preset}</Text>
                </Pressable>
              ))}
            </View>

            <Button
              title="Kiểm tra kết nối (GET /api/ping)"
              icon="pulse-outline"
              variant="accent"
              loading={testing}
              disabled={testing || saving || !inputUrl.trim()}
              onPress={handlePing}
            />

            {pingResult ? (
              <View
                style={[
                  styles.pingBanner,
                  {
                    backgroundColor: theme.muted,
                    borderColor: pingResult.ok ? theme.accent : theme.destructive,
                  },
                ]}
              >
                <Ionicons
                  name={pingResult.ok ? 'checkmark-circle' : 'alert-circle'}
                  size={22}
                  color={pingResult.ok ? theme.accent : theme.destructive}
                />
                <Text style={[styles.pingText, { color: theme.cardForeground }]}>
                  {pingResult.message}
                </Text>
              </View>
            ) : null}

            <Button
              title="Lưu & Tiếp tục"
              icon="checkmark-circle-outline"
              variant="primary"
              loading={saving}
              disabled={saving || testing || !inputUrl.trim()}
              onPress={handleSaveAndContinue}
            />
          </Card>
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  flex: { flex: 1 },
  container: { padding: 20, gap: 18, flexGrow: 1, justifyContent: 'center' },
  backBtn: { flexDirection: 'row', alignItems: 'center', gap: 6, minHeight: 40 },
  backText: { fontSize: 15, fontWeight: '600' },
  hero: { alignItems: 'center', gap: 8 },
  iconBox: {
    width: 68,
    height: 68,
    borderRadius: 20,
    alignItems: 'center',
    justifyContent: 'center',
  },
  title: { fontSize: 23, fontWeight: '800', textAlign: 'center' },
  subtitle: { fontSize: 14, lineHeight: 21, textAlign: 'center' },
  card: { gap: 14 },
  label: { fontSize: 15, fontWeight: '700' },
  input: {
    borderWidth: 1,
    borderRadius: 12,
    paddingHorizontal: 14,
    minHeight: 48,
    fontSize: 16,
  },
  previewText: { fontSize: 13, fontWeight: '600' },
  errorText: { fontSize: 14, fontWeight: '600' },
  presetRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  presetChip: {
    borderWidth: 1,
    borderRadius: 999,
    paddingHorizontal: 12,
    paddingVertical: 6,
  },
  presetText: { fontSize: 12, fontWeight: '600' },
  pingBanner: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    borderWidth: 1.5,
    borderRadius: 12,
    padding: 12,
  },
  pingText: { flex: 1, fontSize: 14, fontWeight: '600' },
});


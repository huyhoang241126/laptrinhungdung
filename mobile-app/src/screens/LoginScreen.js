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
import { parseAuthError } from '../utils/errors';

const SHOW_DEMO_LOGIN =
  process.env.EXPO_PUBLIC_SHOW_DEMO_LOGIN !== undefined
    ? String(process.env.EXPO_PUBLIC_SHOW_DEMO_LOGIN).toLowerCase() === 'true'
    : __DEV__;

export default function LoginScreen({ navigation }) {
  const theme = useTheme();
  const { login, serverUrl, authNotice, setAuthNotice } = useAuth();

  const [phone, setPhone] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [generalError, setGeneralError] = useState(null);
  const [fieldErrors, setFieldErrors] = useState({});

  const fillDemoAccount = (demoPhone) => {
    setPhone(demoPhone);
    setPassword('123456');
    setGeneralError(null);
    setFieldErrors({});
  };

  const handleLogin = async () => {
    setGeneralError(null);
    setAuthNotice(null);

    const localErr = {};
    if (!phone.trim()) {
      localErr.phone = 'Vui lòng nhập số điện thoại.';
    }
    if (!password) {
      localErr.password = 'Vui lòng nhập mật khẩu.';
    }
    if (Object.keys(localErr).length > 0) {
      setFieldErrors(localErr);
      return;
    }

    setFieldErrors({});
    setSubmitting(true);
    try {
      await login(phone, password);
    } catch (err) {
      const parsed = parseAuthError(err, 'login');
      setGeneralError(parsed.generalError);
      setFieldErrors(parsed.fieldErrors || {});
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.background }]}>
      <KeyboardAvoidingView
        style={styles.flex}
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        <ScrollView contentContainerStyle={styles.container} keyboardShouldPersistTaps="handled">
          <View style={styles.topRow}>
            <View style={[styles.serverBadge, { backgroundColor: theme.muted, borderColor: theme.border }]}>
              <Ionicons name="server-outline" size={15} color={theme.primary} />
              <Text style={[styles.serverText, { color: theme.cardForeground }]} numberOfLines={1}>
                {serverUrl}
              </Text>
            </View>
            <Pressable
              onPress={() => navigation.navigate('ServerConfigModal')}
              style={[styles.ipButton, { backgroundColor: theme.card, borderColor: theme.border }]}
            >
              <Ionicons name="settings-outline" size={18} color={theme.primary} />
              <Text style={[styles.ipButtonText, { color: theme.primary }]}>Đổi IP</Text>
            </Pressable>
          </View>

          <View style={styles.brandBox}>
            <View style={[styles.logoCircle, { backgroundColor: theme.primary }]}>
              <Ionicons name="qr-code" size={34} color={theme.onPrimary} />
            </View>
            <Text style={[styles.appName, { color: theme.foreground }]}>Coffee QR Order</Text>
            <Text style={[styles.tagline, { color: theme.mutedForeground }]}>
              Quét QR tại bàn • Đặt món trả trước VietQR • Tích điểm đổi quà
            </Text>
          </View>

          <Card style={styles.card}>
            <Text style={[styles.sectionTitle, { color: theme.cardForeground }]}>
              Đăng nhập Thành viên
            </Text>

            {authNotice ? (
              <View style={[styles.banner, { backgroundColor: theme.muted, borderColor: theme.warning }]}>
                <Ionicons name="information-circle" size={20} color={theme.warning} />
                <Text style={[styles.bannerText, { color: theme.cardForeground }]}>{authNotice}</Text>
              </View>
            ) : null}

            {generalError ? (
              <View style={[styles.banner, { backgroundColor: theme.muted, borderColor: theme.destructive }]}>
                <Ionicons name="alert-circle" size={20} color={theme.destructive} />
                <Text style={[styles.bannerText, { color: theme.cardForeground }]}>{generalError}</Text>
              </View>
            ) : null}

            <View style={styles.field}>
              <Text style={[styles.label, { color: theme.cardForeground }]}>Số điện thoại</Text>
              <View
                style={[
                  styles.inputWrap,
                  {
                    backgroundColor: theme.background,
                    borderColor: fieldErrors.phone ? theme.destructive : theme.border,
                  },
                ]}
              >
                <Ionicons name="call-outline" size={19} color={theme.mutedForeground} />
                <TextInput
                  value={phone}
                  onChangeText={(txt) => {
                    setPhone(txt);
                    if (fieldErrors.phone) setFieldErrors((p) => ({ ...p, phone: null }));
                  }}
                  placeholder="Nhập SĐT (VD: 0901234567)"
                  placeholderTextColor={theme.mutedForeground}
                  keyboardType="phone-pad"
                  editable={!submitting}
                  style={[styles.input, { color: theme.foreground }]}
                />
              </View>
              {fieldErrors.phone ? (
                <Text style={[styles.errText, { color: theme.destructive }]}>{fieldErrors.phone}</Text>
              ) : null}
            </View>

            <View style={styles.field}>
              <Text style={[styles.label, { color: theme.cardForeground }]}>Mật khẩu</Text>
              <View
                style={[
                  styles.inputWrap,
                  {
                    backgroundColor: theme.background,
                    borderColor: fieldErrors.password ? theme.destructive : theme.border,
                  },
                ]}
              >
                <Ionicons name="lock-closed-outline" size={19} color={theme.mutedForeground} />
                <TextInput
                  value={password}
                  onChangeText={(txt) => {
                    setPassword(txt);
                    if (fieldErrors.password) setFieldErrors((p) => ({ ...p, password: null }));
                  }}
                  placeholder="Nhập mật khẩu"
                  placeholderTextColor={theme.mutedForeground}
                  secureTextEntry={!showPassword}
                  editable={!submitting}
                  style={[styles.input, { color: theme.foreground }]}
                />
                <Pressable onPress={() => setShowPassword((s) => !s)} style={styles.eyeBtn}>
                  <Ionicons
                    name={showPassword ? 'eye-off-outline' : 'eye-outline'}
                    size={21}
                    color={theme.mutedForeground}
                  />
                </Pressable>
              </View>
              {fieldErrors.password ? (
                <Text style={[styles.errText, { color: theme.destructive }]}>
                  {fieldErrors.password}
                </Text>
              ) : null}
            </View>

            <Button
              title="Đăng nhập"
              icon="log-in-outline"
              variant="primary"
              loading={submitting}
              disabled={submitting}
              onPress={handleLogin}
            />

            <Text style={[styles.forgotHint, { color: theme.mutedForeground }]}>
              Quên mật khẩu? Liên hệ nhân viên tại quầy để được cấp mật khẩu tạm.
            </Text>

            {SHOW_DEMO_LOGIN ? (
              <View style={styles.demoSection}>
                <Text style={[styles.demoLabel, { color: theme.mutedForeground }]}>
                  Điền nhanh tài khoản mẫu để Demo:
                </Text>
                <View style={styles.demoBtnRow}>
                  <Pressable
                    onPress={() => fillDemoAccount('0901234567')}
                    style={[styles.demoChip, { backgroundColor: theme.muted, borderColor: theme.border }]}
                  >
                    <Text style={[styles.demoChipText, { color: theme.primary }]}>
                      0901234567 (50 điểm)
                    </Text>
                  </Pressable>
                  <Pressable
                    onPress={() => fillDemoAccount('0912345678')}
                    style={[styles.demoChip, { backgroundColor: theme.muted, borderColor: theme.border }]}
                  >
                    <Text style={[styles.demoChipText, { color: theme.primary }]}>
                      0912345678 (120 điểm)
                    </Text>
                  </Pressable>
                </View>
              </View>
            ) : null}

            <Pressable
              onPress={() => navigation.navigate('Register')}
              style={styles.switchLink}
            >
              <Text style={[styles.switchLinkText, { color: theme.primary }]}>
                Chưa có tài khoản thành viên? Đăng ký ngay
              </Text>
            </Pressable>
          </Card>
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  flex: { flex: 1 },
  container: { padding: 20, gap: 16, flexGrow: 1 },
  topRow: { flexDirection: 'row', alignItems: 'center', gap: 10 },
  serverBadge: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    borderWidth: 1,
    borderRadius: 10,
    paddingHorizontal: 10,
    paddingVertical: 8,
  },
  serverText: { fontSize: 13, flex: 1 },
  ipButton: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    borderWidth: 1,
    borderRadius: 10,
    paddingHorizontal: 12,
    minHeight: 40,
  },
  ipButtonText: { fontSize: 13, fontWeight: '700' },
  brandBox: { alignItems: 'center', gap: 6, marginVertical: 4 },
  logoCircle: {
    width: 66,
    height: 66,
    borderRadius: 20,
    alignItems: 'center',
    justifyContent: 'center',
  },
  appName: { fontSize: 27, fontWeight: '800' },
  tagline: { fontSize: 14, textAlign: 'center', lineHeight: 20 },
  card: { gap: 14 },
  sectionTitle: { fontSize: 19, fontWeight: '800' },
  banner: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    borderWidth: 1,
    borderRadius: 12,
    padding: 10,
  },
  bannerText: { flex: 1, fontSize: 14, fontWeight: '600' },
  field: { gap: 6 },
  label: { fontSize: 15, fontWeight: '600' },
  inputWrap: {
    flexDirection: 'row',
    alignItems: 'center',
    borderWidth: 1,
    borderRadius: 12,
    paddingHorizontal: 12,
    minHeight: 48,
    gap: 8,
  },
  input: { flex: 1, fontSize: 16, minHeight: 48 },
  eyeBtn: { minWidth: 40, minHeight: 40, alignItems: 'center', justifyContent: 'center' },
  errText: { fontSize: 13, fontWeight: '600' },
  demoSection: { gap: 6, paddingTop: 4 },
  demoLabel: { fontSize: 13, fontWeight: '600' },
  demoBtnRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  demoChip: {
    borderWidth: 1,
    borderRadius: 999,
    paddingHorizontal: 12,
    paddingVertical: 7,
  },
  demoChipText: { fontSize: 13, fontWeight: '700' },
  forgotHint: { fontSize: 13, textAlign: 'center', lineHeight: 18 },
  switchLink: { alignItems: 'center', paddingVertical: 6 },
  switchLinkText: { fontSize: 15, fontWeight: '700' },
});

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

export default function RegisterScreen({ navigation }) {
  const theme = useTheme();
  const { register } = useAuth();

  const [name, setName] = useState('');
  const [phone, setPhone] = useState('');
  const [password, setPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [generalError, setGeneralError] = useState(null);
  const [fieldErrors, setFieldErrors] = useState({});

  const handleRegister = async () => {
    setGeneralError(null);
    const errs = {};
    if (!name.trim()) errs.name = 'Vui lòng nhập họ và tên.';
    if (!phone.trim()) errs.phone = 'Vui lòng nhập số điện thoại.';
    if (password.length < 6) errs.password = 'Mật khẩu phải từ 6 ký tự trở lên.';
    if (password !== confirmPassword) {
      errs.password_confirmation = 'Mật khẩu nhập lại chưa khớp.';
    }

    if (Object.keys(errs).length > 0) {
      setFieldErrors(errs);
      return;
    }

    setFieldErrors({});
    setSubmitting(true);
    try {
      await register(name, phone, password, confirmPassword);
    } catch (err) {
      const parsed = parseAuthError(err, 'register');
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
          <Pressable onPress={() => navigation.goBack()} style={styles.backRow}>
            <Ionicons name="arrow-back" size={22} color={theme.foreground} />
            <Text style={[styles.backText, { color: theme.foreground }]}>Quay lại Đăng nhập</Text>
          </Pressable>

          <Card style={styles.card}>
            <Text style={[styles.title, { color: theme.cardForeground }]}>
              Đăng ký Thành viên Tích điểm
            </Text>
            <Text style={[styles.subtitle, { color: theme.mutedForeground }]}>
              Nhận ngay 1 điểm cho mỗi 10.000đ chi tiêu để đổi Voucher & Đồ uống miễn phí 0đ
            </Text>

            {generalError ? (
              <View style={[styles.banner, { borderColor: theme.destructive, backgroundColor: theme.muted }]}>
                <Text style={{ color: theme.destructive, fontWeight: '600' }}>{generalError}</Text>
              </View>
            ) : null}

            <View style={styles.field}>
              <Text style={[styles.label, { color: theme.cardForeground }]}>Họ và tên</Text>
              <TextInput
                value={name}
                onChangeText={setName}
                placeholder="VD: Nguyễn Minh Anh"
                placeholderTextColor={theme.mutedForeground}
                style={[
                  styles.input,
                  {
                    backgroundColor: theme.background,
                    borderColor: fieldErrors.name ? theme.destructive : theme.border,
                    color: theme.foreground,
                  },
                ]}
              />
              {fieldErrors.name ? (
                <Text style={[styles.errText, { color: theme.destructive }]}>{fieldErrors.name}</Text>
              ) : null}
            </View>

            <View style={styles.field}>
              <Text style={[styles.label, { color: theme.cardForeground }]}>Số điện thoại</Text>
              <TextInput
                value={phone}
                onChangeText={setPhone}
                placeholder="VD: 0988123456"
                placeholderTextColor={theme.mutedForeground}
                keyboardType="phone-pad"
                style={[
                  styles.input,
                  {
                    backgroundColor: theme.background,
                    borderColor: fieldErrors.phone ? theme.destructive : theme.border,
                    color: theme.foreground,
                  },
                ]}
              />
              {fieldErrors.phone ? (
                <Text style={[styles.errText, { color: theme.destructive }]}>{fieldErrors.phone}</Text>
              ) : null}
            </View>

            <View style={styles.field}>
              <Text style={[styles.label, { color: theme.cardForeground }]}>Mật khẩu (tối thiểu 6 ký tự)</Text>
              <TextInput
                value={password}
                onChangeText={setPassword}
                placeholder="Nhập mật khẩu"
                placeholderTextColor={theme.mutedForeground}
                secureTextEntry
                style={[
                  styles.input,
                  {
                    backgroundColor: theme.background,
                    borderColor: fieldErrors.password ? theme.destructive : theme.border,
                    color: theme.foreground,
                  },
                ]}
              />
              {fieldErrors.password ? (
                <Text style={[styles.errText, { color: theme.destructive }]}>
                  {fieldErrors.password}
                </Text>
              ) : null}
            </View>

            <View style={styles.field}>
              <Text style={[styles.label, { color: theme.cardForeground }]}>Xác nhận mật khẩu</Text>
              <TextInput
                value={confirmPassword}
                onChangeText={setConfirmPassword}
                placeholder="Nhập lại mật khẩu"
                placeholderTextColor={theme.mutedForeground}
                secureTextEntry
                style={[
                  styles.input,
                  {
                    backgroundColor: theme.background,
                    borderColor: fieldErrors.password_confirmation ? theme.destructive : theme.border,
                    color: theme.foreground,
                  },
                ]}
              />
              {fieldErrors.password_confirmation ? (
                <Text style={[styles.errText, { color: theme.destructive }]}>
                  {fieldErrors.password_confirmation}
                </Text>
              ) : null}
            </View>

            <Button
              title="Tạo tài khoản & Bắt đầu đặt món"
              icon="person-add-outline"
              variant="primary"
              loading={submitting}
              disabled={submitting}
              onPress={handleRegister}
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
  container: { padding: 20, gap: 16, flexGrow: 1 },
  backRow: { flexDirection: 'row', alignItems: 'center', gap: 6, minHeight: 40 },
  backText: { fontSize: 15, fontWeight: '600' },
  card: { gap: 14 },
  title: { fontSize: 21, fontWeight: '800' },
  subtitle: { fontSize: 14, lineHeight: 20 },
  banner: { borderWidth: 1, borderRadius: 10, padding: 10 },
  field: { gap: 6 },
  label: { fontSize: 15, fontWeight: '600' },
  input: {
    borderWidth: 1,
    borderRadius: 12,
    paddingHorizontal: 14,
    minHeight: 48,
    fontSize: 16,
  },
  errText: { fontSize: 13, fontWeight: '600' },
});


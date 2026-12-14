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
import { useCart } from '../context/CartContext';
import { useTheme } from '../context/ThemeContext';
import { confirmAction, notifyMessage } from '../utils/alert';
import { parseAuthError } from '../utils/errors';

function PasswordInputField({
  label,
  value,
  onChangeText,
  placeholder,
  visible,
  onToggleVisible,
  error,
  editable,
  theme,
}) {
  return (
    <View style={styles.field}>
      <Text style={[styles.label, { color: theme.cardForeground }]}>{label}</Text>
      <View
        style={[
          styles.inputWrap,
          {
            backgroundColor: theme.background,
            borderColor: error ? theme.destructive : theme.border,
          },
        ]}
      >
        <Ionicons name="lock-closed-outline" size={19} color={theme.mutedForeground} />
        <TextInput
          value={value}
          onChangeText={onChangeText}
          placeholder={placeholder}
          placeholderTextColor={theme.mutedForeground}
          secureTextEntry={!visible}
          autoCapitalize="none"
          autoCorrect={false}
          editable={editable}
          style={[styles.input, { color: theme.foreground }]}
        />
        <Pressable onPress={onToggleVisible} style={styles.eyeBtn}>
          <Ionicons
            name={visible ? 'eye-off-outline' : 'eye-outline'}
            size={21}
            color={theme.mutedForeground}
          />
        </Pressable>
      </View>
      {error ? <Text style={[styles.errText, { color: theme.destructive }]}>{error}</Text> : null}
    </View>
  );
}

export default function ChangePasswordScreen({ navigation }) {
  const theme = useTheme();
  const { customer, mustChangePassword, authNotice, changePassword, logout } = useAuth();
  const { resetAllCartState } = useCart();

  const [currentPassword, setCurrentPassword] = useState('');
  const [newPassword, setNewPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');

  const [showCurrent, setShowCurrent] = useState(false);
  const [showNew, setShowNew] = useState(false);
  const [showConfirm, setShowConfirm] = useState(false);

  const [submitting, setSubmitting] = useState(false);
  const [generalError, setGeneralError] = useState(null);
  const [fieldErrors, setFieldErrors] = useState({});

  const validateLocal = () => {
    const errors = {};
    if (!currentPassword) {
      errors.current_password = mustChangePassword
        ? 'Vui lòng nhập mật khẩu tạm đã được cấp.'
        : 'Vui lòng nhập mật khẩu hiện tại.';
    }
    if (!newPassword) {
      errors.new_password = 'Vui lòng nhập mật khẩu mới.';
    } else if (newPassword.length < 6) {
      errors.new_password = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
    } else if (currentPassword && newPassword === currentPassword) {
      errors.new_password = 'Mật khẩu mới phải khác mật khẩu hiện tại.';
    }
    if (!confirmPassword) {
      errors.new_password_confirmation = 'Vui lòng nhập lại mật khẩu mới.';
    } else if (newPassword && confirmPassword !== newPassword) {
      errors.new_password_confirmation = 'Xác nhận mật khẩu mới không khớp.';
    }
    return errors;
  };

  const handleSubmit = async () => {
    setGeneralError(null);
    const localErrors = validateLocal();
    if (Object.keys(localErrors).length > 0) {
      setFieldErrors(localErrors);
      return;
    }

    setFieldErrors({});
    setSubmitting(true);
    try {
      await changePassword(currentPassword, newPassword, confirmPassword);
      notifyMessage(
        'Đổi mật khẩu thành công',
        'Mật khẩu của bạn đã được cập nhật và các thiết bị đăng nhập khác đã được đăng xuất.'
      );
      if (!mustChangePassword && navigation.canGoBack()) {
        navigation.goBack();
      }
    } catch (err) {
      const parsed = parseAuthError(err, 'change-password');
      setGeneralError(parsed.generalError);
      setFieldErrors(parsed.fieldErrors || {});
    } finally {
      setSubmitting(false);
    }
  };

  const handleForcedLogout = () => {
    confirmAction({
      title: 'Đăng xuất tài khoản?',
      message: 'Bạn có chắc chắn muốn đăng xuất và đăng nhập lại bằng tài khoản khác?',
      confirmText: 'Đăng xuất',
      destructive: true,
      onConfirm: async () => {
        resetAllCartState();
        await logout();
      },
    });
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.background }]}>
      <KeyboardAvoidingView
        style={styles.flex}
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        <View style={[styles.header, { borderBottomColor: theme.border, backgroundColor: theme.card }]}>
          {!mustChangePassword ? (
            <Pressable
              onPress={() => navigation.goBack()}
              style={[styles.backBtn, { borderColor: theme.border, backgroundColor: theme.background }]}
            >
              <Ionicons name="arrow-back" size={20} color={theme.foreground} />
            </Pressable>
          ) : (
            <View style={[styles.backBtn, { borderColor: theme.warning, backgroundColor: theme.muted }]}>
              <Ionicons name="shield-checkmark" size={20} color={theme.warning} />
            </View>
          )}
          <View style={styles.flex}>
            <Text style={[styles.headerTitle, { color: theme.foreground }]}>
              {mustChangePassword ? 'Bắt buộc đổi mật khẩu' : 'Đổi mật khẩu'}
            </Text>
            <Text style={[styles.headerSubtitle, { color: theme.mutedForeground }]}>
              {customer?.name ? `${customer.name} • ${customer.phone}` : 'Bảo vệ tài khoản thành viên'}
            </Text>
          </View>
        </View>

        <ScrollView contentContainerStyle={styles.container} keyboardShouldPersistTaps="handled">
          {mustChangePassword ? (
            <View style={[styles.banner, { backgroundColor: theme.muted, borderColor: theme.warning }]}>
              <Ionicons name="warning" size={22} color={theme.warning} />
              <Text style={[styles.bannerText, { color: theme.cardForeground }]}>
                {authNotice ||
                  'Tài khoản của bạn đang sử dụng mật khẩu tạm do quản trị viên cấp. Vui lòng đặt mật khẩu mới để tiếp tục sử dụng ứng dụng.'}
              </Text>
            </View>
          ) : null}

          {generalError ? (
            <View style={[styles.banner, { backgroundColor: theme.muted, borderColor: theme.destructive }]}>
              <Ionicons name="alert-circle" size={20} color={theme.destructive} />
              <Text style={[styles.bannerText, { color: theme.cardForeground }]}>{generalError}</Text>
            </View>
          ) : null}

          <Card style={styles.card}>
            <PasswordInputField
              label={mustChangePassword ? 'Mật khẩu tạm hiện tại' : 'Mật khẩu hiện tại'}
              value={currentPassword}
              onChangeText={(txt) => {
                setCurrentPassword(txt);
                if (fieldErrors.current_password) {
                  setFieldErrors((p) => ({ ...p, current_password: null }));
                }
              }}
              placeholder={mustChangePassword ? 'Nhập mật khẩu tạm' : 'Nhập mật khẩu hiện tại'}
              visible={showCurrent}
              onToggleVisible={() => setShowCurrent((s) => !s)}
              error={fieldErrors.current_password}
              editable={!submitting}
              theme={theme}
            />

            <PasswordInputField
              label="Mật khẩu mới"
              value={newPassword}
              onChangeText={(txt) => {
                setNewPassword(txt);
                if (fieldErrors.new_password) {
                  setFieldErrors((p) => ({ ...p, new_password: null }));
                }
              }}
              placeholder="Tối thiểu 6 ký tự, khác mật khẩu cũ"
              visible={showNew}
              onToggleVisible={() => setShowNew((s) => !s)}
              error={fieldErrors.new_password}
              editable={!submitting}
              theme={theme}
            />

            <PasswordInputField
              label="Nhập lại mật khẩu mới"
              value={confirmPassword}
              onChangeText={(txt) => {
                setConfirmPassword(txt);
                if (fieldErrors.new_password_confirmation) {
                  setFieldErrors((p) => ({ ...p, new_password_confirmation: null }));
                }
              }}
              placeholder="Nhập lại mật khẩu mới"
              visible={showConfirm}
              onToggleVisible={() => setShowConfirm((s) => !s)}
              error={fieldErrors.new_password_confirmation}
              editable={!submitting}
              theme={theme}
            />

            <Text style={[styles.hintText, { color: theme.mutedForeground }]}>
              Sau khi đổi mật khẩu thành công, mọi phiên đăng nhập trên các thiết bị khác sẽ tự động bị đăng xuất.
            </Text>

            <Button
              title={mustChangePassword ? 'Xác nhận đổi mật khẩu & Tiếp tục' : 'Cập nhật mật khẩu'}
              icon="checkmark-circle-outline"
              variant="primary"
              loading={submitting}
              disabled={submitting}
              onPress={handleSubmit}
            />

            {mustChangePassword ? (
              <Button
                title="Đăng xuất tài khoản"
                icon="log-out-outline"
                variant="outline"
                disabled={submitting}
                onPress={handleForcedLogout}
              />
            ) : null}
          </Card>
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  flex: { flex: 1 },
  header: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    paddingHorizontal: 16,
    paddingVertical: 12,
    borderBottomWidth: 1,
  },
  backBtn: {
    width: 40,
    height: 40,
    borderRadius: 12,
    borderWidth: 1,
    alignItems: 'center',
    justifyContent: 'center',
  },
  headerTitle: { fontSize: 18, fontWeight: '800' },
  headerSubtitle: { fontSize: 13, marginTop: 2 },
  container: { padding: 16, gap: 14, flexGrow: 1 },
  banner: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: 10,
    borderWidth: 1,
    borderRadius: 12,
    padding: 12,
  },
  bannerText: { flex: 1, fontSize: 14, fontWeight: '600', lineHeight: 20 },
  card: { gap: 14 },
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
  hintText: { fontSize: 13, lineHeight: 19 },
});

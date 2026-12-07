import React, { useState } from 'react';
import {
  Modal,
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
import api from '../services/api';
import { confirmAction, notifyMessage } from '../utils/alert';
import { getApiErrorMessage } from '../utils/errors';

export default function ProfileScreen({ navigation }) {
  const theme = useTheme();
  const { customer, serverUrl, logout, setCustomer } = useAuth();
  const { resetAllCartState } = useCart();

  const [editModalOpen, setEditModalOpen] = useState(false);
  const [nameInput, setNameInput] = useState(customer?.name || '');
  const [birthdayInput, setBirthdayInput] = useState(customer?.birthday || '');
  const [currentPassword, setCurrentPassword] = useState('');
  const [newPassword, setNewPassword] = useState('');
  const [saving, setSaving] = useState(false);
  const [formError, setFormError] = useState(null);

  const openEditModal = () => {
    setNameInput(customer?.name || '');
    setBirthdayInput(customer?.birthday || '');
    setCurrentPassword('');
    setNewPassword('');
    setFormError(null);
    setEditModalOpen(true);
  };

  const handleSaveProfile = async () => {
    setFormError(null);
    if (!nameInput.trim()) {
      setFormError('Họ và tên không được để trống.');
      return;
    }

    const trimmedBirthday = birthdayInput.trim();
    if (trimmedBirthday && !/^\d{4}-\d{2}-\d{2}$/.test(trimmedBirthday)) {
      setFormError('Ngày sinh phải nhập đúng định dạng YYYY-MM-DD (VD: 2003-08-20).');
      return;
    }

    const payload = {
      name: nameInput.trim(),
      birthday: trimmedBirthday || null,
    };

    if (newPassword) {
      if (!currentPassword) {
        setFormError('Vui lòng nhập mật khẩu hiện tại để đổi mật khẩu mới.');
        return;
      }
      if (newPassword.length < 6) {
        setFormError('Mật khẩu mới phải từ 6 ký tự trở lên.');
        return;
      }
      payload.current_password = currentPassword;
      payload.new_password = newPassword;
    }

    setSaving(true);
    try {
      const res = await api.put('/customer/profile', payload);
      const updated = res.data?.customer ?? res.data?.data;
      if (updated) {
        setCustomer(updated);
      }
      setEditModalOpen(false);
      notifyMessage('Thành công', 'Đã cập nhật thông tin tài khoản thành viên.');
    } catch (err) {
      setFormError(getApiErrorMessage(err, 'Không thể cập nhật hồ sơ.'));
    } finally {
      setSaving(false);
    }
  };

  const handleLogout = () => {
    confirmAction({
      title: 'Đăng xuất tài khoản?',
      message: 'Bạn có chắc chắn muốn đăng xuất khỏi ứng dụng Coffee QR Order?',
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
      <ScrollView contentContainerStyle={styles.container}>
        {/* Thẻ khách hàng, Hạng, Ngày sinh & Điểm tích lũy */}
        <Card style={styles.profileCard}>
          <View style={styles.userRow}>
            <View style={[styles.avatar, { backgroundColor: theme.primary }]}>
              <Ionicons name="person" size={30} color={theme.onPrimary} />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={[styles.name, { color: theme.cardForeground }]}>
                {customer?.name || 'Thành viên Coffee'}
              </Text>
              <Text style={{ color: theme.mutedForeground, fontSize: 15 }}>
                SĐT: {customer?.phone || ''}
              </Text>
              <Text style={{ color: theme.mutedForeground, fontSize: 15 }}>
                Ngày sinh: {customer?.birthday || 'Chưa cập nhật (nhận quà SN)'}
              </Text>
              <View style={styles.badgeWrapRow}>
                <View style={styles.pointTag}>
                  <Ionicons name="star" size={14} color="#B45309" />
                  <Text style={styles.pointTagText}>
                    {customer?.points ?? 0} đ khả dụng
                  </Text>
                </View>
                <View style={styles.tierTag}>
                  <Ionicons name="ribbon" size={14} color="#15803D" />
                  <Text style={styles.tierTagText}>
                    Hạng {customer?.tier?.name || 'Đồng'} (x{customer?.tier?.multiplier ?? 1.0})
                  </Text>
                </View>
              </View>
            </View>
          </View>

          <Button
            title="Xem Sổ cái Lịch sử Điểm thưởng"
            icon="list-outline"
            variant="primary"
            onPress={() => navigation.navigate('PointHistory')}
          />

          <Button
            title="Cập nhật Họ tên, Ngày sinh & Mật khẩu"
            icon="create-outline"
            variant="outline"
            onPress={openEditModal}
          />
        </Card>

        {/* Đổi IP Máy chủ (@coffee/server_url) */}
        <Card style={styles.card}>
          <Text style={[styles.sectionTitle, { color: theme.cardForeground }]}>
            Kết nối Máy chủ (@coffee/server_url)
          </Text>
          <View style={[styles.serverBox, { backgroundColor: theme.muted, borderColor: theme.border }]}>
            <Ionicons name="server-outline" size={18} color={theme.primary} />
            <Text style={[styles.serverText, { color: theme.cardForeground }]} numberOfLines={2}>
              {serverUrl}
            </Text>
          </View>
          <Button
            title="Đổi Địa chỉ IP Máy chủ"
            icon="settings-outline"
            variant="accent"
            onPress={() => navigation.navigate('ServerConfigModal')}
          />
        </Card>

        {/* Chế độ giao diện Sáng / Tối */}
        <Card style={styles.card}>
          <Text style={[styles.sectionTitle, { color: theme.cardForeground }]}>
            Giao diện Hiển thị
          </Text>
          <View style={styles.themeRow}>
            {[
              { id: 'light', label: 'Sáng (Kem)' },
              { id: 'dark', label: 'Tối (Espresso)' },
              { id: 'system', label: 'Hệ thống' },
            ].map((m) => {
              const active = theme.themeMode === m.id;
              return (
                <Pressable
                  key={m.id}
                  onPress={() => theme.setThemeMode(m.id)}
                  style={[
                    styles.themeBtn,
                    {
                      backgroundColor: active ? theme.primary : theme.background,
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
                    {m.label}
                  </Text>
                </Pressable>
              );
            })}
          </View>
        </Card>

        <Button
          title="Đăng xuất Tài khoản"
          icon="log-out-outline"
          variant="destructive"
          onPress={handleLogout}
        />
      </ScrollView>

      {/* Modal sửa họ tên, ngày sinh & đổi mật khẩu */}
      <Modal
        visible={editModalOpen}
        transparent
        animationType="slide"
        onRequestClose={() => setEditModalOpen(false)}
      >
        <View style={styles.modalBackdrop}>
          <Card style={styles.modalCard}>
            <View style={styles.rowBetween}>
              <Text style={[styles.sectionTitle, { color: theme.cardForeground }]}>
                Cập nhật Hồ sơ & Ngày sinh
              </Text>
              <Pressable onPress={() => setEditModalOpen(false)} style={styles.closeBtn}>
                <Ionicons name="close" size={24} color={theme.mutedForeground} />
              </Pressable>
            </View>

            {formError ? (
              <Text style={{ color: theme.destructive, fontWeight: '600', fontSize: 15 }}>
                {formError}
              </Text>
            ) : null}

            <Text style={[styles.label, { color: theme.cardForeground }]}>Họ và tên</Text>
            <TextInput
              value={nameInput}
              onChangeText={setNameInput}
              style={[
                styles.input,
                {
                  backgroundColor: theme.background,
                  borderColor: theme.border,
                  color: theme.foreground,
                },
              ]}
            />

            <Text style={[styles.label, { color: theme.cardForeground }]}>
              Ngày sinh nhận Voucher hằng năm (YYYY-MM-DD, tùy chọn)
            </Text>
            <TextInput
              value={birthdayInput}
              onChangeText={setBirthdayInput}
              placeholder="VD: 2003-08-20"
              placeholderTextColor={theme.mutedForeground}
              style={[
                styles.input,
                {
                  backgroundColor: theme.background,
                  borderColor: theme.border,
                  color: theme.foreground,
                },
              ]}
            />

            <Text style={[styles.label, { color: theme.cardForeground }]}>
              Đổi mật khẩu mới (để trống nếu không đổi)
            </Text>
            <TextInput
              value={currentPassword}
              onChangeText={setCurrentPassword}
              placeholder="Mật khẩu hiện tại"
              placeholderTextColor={theme.mutedForeground}
              secureTextEntry
              style={[
                styles.input,
                {
                  backgroundColor: theme.background,
                  borderColor: theme.border,
                  color: theme.foreground,
                },
              ]}
            />
            <TextInput
              value={newPassword}
              onChangeText={setNewPassword}
              placeholder="Mật khẩu mới (tối thiểu 6 ký tự)"
              placeholderTextColor={theme.mutedForeground}
              secureTextEntry
              style={[
                styles.input,
                {
                  backgroundColor: theme.background,
                  borderColor: theme.border,
                  color: theme.foreground,
                },
              ]}
            />

            <Button
              title="Lưu Thay Đổi"
              icon="save-outline"
              variant="primary"
              loading={saving}
              disabled={saving}
              onPress={handleSaveProfile}
            />
          </Card>
        </View>
      </Modal>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  container: { padding: 16, gap: 14, paddingBottom: 32 },
  profileCard: { gap: 12 },
  userRow: { flexDirection: 'row', alignItems: 'center', gap: 14 },
  avatar: {
    width: 60,
    height: 60,
    borderRadius: 18,
    alignItems: 'center',
    justifyContent: 'center',
  },
  name: { fontSize: 19, fontWeight: '800' },
  badgeWrapRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 6, marginTop: 6 },
  pointTag: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    backgroundColor: '#FEF3C7',
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 999,
  },
  pointTagText: { color: '#92400E', fontSize: 13, fontWeight: '800' },
  tierTag: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    backgroundColor: '#DCFCE7',
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 999,
  },
  tierTagText: { color: '#166534', fontSize: 13, fontWeight: '800' },
  card: { gap: 12 },
  sectionTitle: { fontSize: 16, fontWeight: '800' },
  serverBox: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    borderWidth: 1,
    borderRadius: 12,
    padding: 12,
  },
  serverText: { flex: 1, fontSize: 15, fontWeight: '600' },
  themeRow: { flexDirection: 'row', gap: 8 },
  themeBtn: {
    flex: 1,
    borderWidth: 1,
    borderRadius: 10,
    minHeight: 44,
    alignItems: 'center',
    justifyContent: 'center',
  },
  modalBackdrop: {
    flex: 1,
    backgroundColor: 'rgba(0,0,0,0.55)',
    justifyContent: 'flex-end',
  },
  modalCard: {
    borderBottomLeftRadius: 0,
    borderBottomRightRadius: 0,
    padding: 20,
    gap: 10,
  },
  rowBetween: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  closeBtn: { width: 44, height: 44, alignItems: 'center', justifyContent: 'center' },
  label: { fontSize: 15, fontWeight: '700' },
  input: {
    borderWidth: 1,
    borderRadius: 12,
    paddingHorizontal: 12,
    minHeight: 46,
    fontSize: 15,
  },
});

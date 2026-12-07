import React from 'react';
import { ActivityIndicator, StyleSheet, Text, View } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { useTheme } from '../theme/ThemeContext';
import Button from './Button';
import Card from './Card';

export function LoadingState({ message = 'Đang tải dữ liệu...' }) {
  const theme = useTheme();
  return (
    <View style={styles.centerBox}>
      <ActivityIndicator size="large" color={theme.primary} />
      <Text style={[styles.messageText, { color: theme.mutedForeground }]}>{message}</Text>
    </View>
  );
}

export function ErrorState({
  title = 'Đã xảy ra lỗi',
  message = 'Không thể tải dữ liệu. Vui lòng thử lại.',
  onRetry,
  actionTitle = 'Thử lại',
}) {
  const theme = useTheme();
  return (
    <Card style={[styles.stateCard, { borderColor: theme.destructive }]}>
      <View style={styles.iconCircle}>
        <Ionicons name="alert-circle-outline" size={34} color={theme.destructive} />
      </View>
      <Text style={[styles.titleText, { color: theme.cardForeground }]}>{title}</Text>
      <Text style={[styles.messageText, { color: theme.mutedForeground }]}>{message}</Text>
      {onRetry ? (
        <Button
          title={actionTitle}
          icon="refresh-outline"
          variant="primary"
          onPress={onRetry}
          style={styles.retryBtn}
        />
      ) : null}
    </Card>
  );
}

export function EmptyState({
  icon = 'folder-open-outline',
  title = 'Chưa có dữ liệu',
  message = 'Danh sách hiện đang trống.',
  actionTitle,
  onAction,
}) {
  const theme = useTheme();
  return (
    <Card style={styles.stateCard}>
      <View style={[styles.emptyIconWrap, { backgroundColor: theme.muted }]}>
        <Ionicons name={icon} size={28} color={theme.primary} />
      </View>
      <Text style={[styles.titleText, { color: theme.cardForeground }]}>{title}</Text>
      <Text style={[styles.messageText, { color: theme.mutedForeground }]}>{message}</Text>
      {actionTitle && onAction ? (
        <Button
          title={actionTitle}
          icon="refresh-outline"
          variant="outline"
          onPress={onAction}
          style={styles.retryBtn}
        />
      ) : null}
    </Card>
  );
}

const styles = StyleSheet.create({
  centerBox: {
    paddingVertical: 40,
    paddingHorizontal: 20,
    alignItems: 'center',
    justifyContent: 'center',
    gap: 12,
  },
  stateCard: {
    alignItems: 'center',
    gap: 10,
    paddingVertical: 24,
  },
  iconCircle: {
    alignItems: 'center',
    justifyContent: 'center',
  },
  emptyIconWrap: {
    width: 56,
    height: 56,
    borderRadius: 28,
    alignItems: 'center',
    justifyContent: 'center',
  },
  titleText: {
    fontSize: 17,
    fontWeight: '700',
    textAlign: 'center',
  },
  messageText: {
    fontSize: 15,
    lineHeight: 22,
    textAlign: 'center',
  },
  retryBtn: {
    marginTop: 4,
    alignSelf: 'stretch',
  },
});


import React, { useMemo, useState } from 'react';
import { Image, Modal, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { useTheme } from '../context/ThemeContext';
import { buildImageUrl } from '../services/api';
import { QUESTIONS, recommend } from '../utils/drinkQuiz';
import { formatVnd } from '../utils/format';

const TOTAL = QUESTIONS.length;

/**
 * Quiz 5 câu gợi ý món cho khách hàng.
 * - products: danh sách món lấy từ /customer/products
 * - onPick(product): khi khách bấm "Chọn món này" (mở hộp chọn size/topping)
 */
export default function DrinkQuizModal({ visible, onClose, products, serverUrl, onPick }) {
  const theme = useTheme();
  const [step, setStep] = useState(0);
  const [answers, setAnswers] = useState([]);
  const [seed, setSeed] = useState(0);

  const isCakeFlow = Boolean(answers[0]?.onlyCats);
  const isDone = step >= TOTAL;

  const recommendation = useMemo(() => {
    if (!isDone) return null;
    return recommend(products, answers, 3);
    // seed: cho phép "Làm lại" sinh kết quả mới với các món đồng điểm
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [isDone, products, answers, seed]);

  const reset = () => {
    setStep(0);
    setAnswers([]);
    setSeed((s) => s + 1);
  };

  const handleClose = () => {
    reset();
    onClose?.();
  };

  const choose = (opt) => {
    const next = [...answers];
    next[step] = opt;
    if (step === 0 && opt.onlyCats) {
      next[2] = null; // bánh ngọt: bỏ câu hỏi nóng / lạnh
    }
    setAnswers(next);

    let nextStep = step + 1;
    if (QUESTIONS[nextStep]?.skipForCake && next[0]?.onlyCats) {
      nextStep += 1;
    }
    setStep(nextStep);
  };

  const goBack = () => {
    if (isDone) {
      setStep(TOTAL - 1);
      return;
    }
    if (step === 0) return;
    let prev = step - 1;
    if (QUESTIONS[prev]?.skipForCake && isCakeFlow) {
      prev -= 1;
    }
    setStep(prev);
  };

  const pick = (product) => {
    reset();
    onPick?.(product);
  };

  const progress = isDone ? 1 : step / TOTAL;
  const question = !isDone ? QUESTIONS[step] : null;

  const renderResult = (entry, index) => {
    const p = entry.product;
    const imgUri = buildImageUrl(serverUrl, p.image_path, p.has_image);
    const isTop = index === 0;
    return (
      <View
        key={p.id}
        style={[
          styles.resultCard,
          {
            borderColor: isTop ? theme.primary : theme.border,
            borderWidth: isTop ? 2 : 1,
            backgroundColor: isTop ? theme.muted : theme.card,
          },
        ]}
      >
        {imgUri ? (
          <Image source={{ uri: imgUri }} style={styles.resultImg} resizeMode="cover" />
        ) : (
          <View style={[styles.resultImg, styles.resultPlaceholder, { backgroundColor: theme.muted }]}>
            <Ionicons name="cafe" size={26} color={theme.primary} />
          </View>
        )}
        <View style={styles.resultBody}>
          <Text style={[styles.rank, { color: theme.primary }]}>
            {isTop ? '🏆 HỢP NHẤT VỚI BẠN' : `LỰA CHỌN #${index + 1}`}
          </Text>
          <View style={styles.resultTop}>
            <Text style={[styles.resultName, { color: theme.cardForeground }]}>{p.name}</Text>
            <Text style={[styles.resultPrice, { color: theme.primary }]}>{formatVnd(p.price)}</Text>
          </View>
          {p.description ? (
            <Text style={[styles.resultDesc, { color: theme.mutedForeground }]} numberOfLines={2}>
              {p.description}
            </Text>
          ) : null}
          {entry.reasons.length ? (
            <View style={styles.reasonWrap}>
              {entry.reasons.map((r) => (
                <View key={r} style={[styles.reason, { borderColor: theme.border, backgroundColor: theme.background }]}>
                  <Text style={[styles.reasonText, { color: theme.cardForeground }]}>✓ {r}</Text>
                </View>
              ))}
            </View>
          ) : null}
          <Pressable
            onPress={() => pick(p)}
            accessibilityRole="button"
            style={({ pressed }) => [
              styles.pickBtn,
              { backgroundColor: theme.primary, opacity: pressed ? 0.85 : 1 },
            ]}
          >
            <Ionicons name="add" size={18} color={theme.onPrimary} />
            <Text style={[styles.pickText, { color: theme.onPrimary }]}>Chọn món này</Text>
          </Pressable>
        </View>
      </View>
    );
  };

  return (
    <Modal visible={visible} transparent animationType="slide" onRequestClose={handleClose}>
      <View style={styles.backdrop}>
        <View style={[styles.sheet, { backgroundColor: theme.card, borderColor: theme.border }]}>
          <View style={styles.header}>
            <View style={{ flex: 1 }}>
              <Text style={[styles.title, { color: theme.cardForeground }]}>
                {isDone ? 'Món dành cho bạn ✨' : 'Hôm nay uống gì?'}
              </Text>
              <Text style={[styles.sub, { color: theme.mutedForeground }]}>
                {isDone
                  ? 'Dựa trên câu trả lời của bạn. Chạm "Chọn món này" để thêm vào giỏ.'
                  : 'Chọn đáp án gần với bạn nhất, không có đúng hay sai 😉'}
              </Text>
            </View>
            <Pressable onPress={handleClose} style={styles.closeBtn} accessibilityLabel="Đóng quiz">
              <Ionicons name="close" size={26} color={theme.mutedForeground} />
            </Pressable>
          </View>

          <View style={[styles.progressTrack, { backgroundColor: theme.muted }]}>
            <View style={[styles.progressBar, { width: `${progress * 100}%`, backgroundColor: theme.primary }]} />
          </View>

          <ScrollView style={styles.content} contentContainerStyle={{ paddingBottom: 8 }} showsVerticalScrollIndicator={false}>
            {question ? (
              <>
                <Text style={[styles.question, { color: theme.cardForeground }]}>{question.q}</Text>
                <View style={styles.optionGrid}>
                  {question.options.map((opt) => {
                    const selected = answers[step] === opt;
                    return (
                      <Pressable
                        key={opt.label}
                        onPress={() => choose(opt)}
                        accessibilityRole="button"
                        style={({ pressed }) => [
                          styles.option,
                          {
                            borderColor: selected ? theme.primary : theme.border,
                            backgroundColor: selected || pressed ? theme.muted : theme.background,
                          },
                        ]}
                      >
                        <Text style={styles.optionIcon}>{opt.icon}</Text>
                        <Text style={[styles.optionLabel, { color: theme.cardForeground }]}>{opt.label}</Text>
                        {opt.hint ? (
                          <Text style={[styles.optionHint, { color: theme.mutedForeground }]}>{opt.hint}</Text>
                        ) : null}
                      </Pressable>
                    );
                  })}
                </View>
              </>
            ) : recommendation && recommendation.results.length ? (
              <View style={{ gap: 10 }}>
                {recommendation.results.map(renderResult)}
                {recommendation.pairing ? (
                  <Pressable
                    onPress={() => pick(recommendation.pairing)}
                    style={[styles.pairing, { backgroundColor: theme.muted }]}
                  >
                    <Text style={[styles.pairingText, { color: theme.cardForeground }]}>
                      🍰 Dùng kèm: {recommendation.pairing.name} ({formatVnd(recommendation.pairing.price)})
                    </Text>
                    <Ionicons name="add-circle" size={24} color={theme.primary} />
                  </Pressable>
                ) : null}
              </View>
            ) : (
              <Text style={[styles.empty, { color: theme.mutedForeground }]}>
                Hiện chưa có món phù hợp đang phục vụ. Bạn thử đổi câu trả lời nhé!
              </Text>
            )}
          </ScrollView>

          <View style={styles.footer}>
            <Pressable
              onPress={goBack}
              disabled={!isDone && step === 0}
              style={[styles.footBtn, { borderColor: theme.border, opacity: !isDone && step === 0 ? 0.4 : 1 }]}
            >
              <Text style={{ color: theme.foreground, fontWeight: '600' }}>
                {isDone ? '← Sửa câu trả lời' : '← Quay lại'}
              </Text>
            </Pressable>
            {isDone ? (
              <Pressable onPress={reset} style={[styles.footBtn, { backgroundColor: theme.primary, borderColor: theme.primary }]}>
                <Text style={{ color: theme.onPrimary, fontWeight: '700' }}>🔁 Làm lại</Text>
              </Pressable>
            ) : (
              <Text style={{ color: theme.mutedForeground }}>
                Câu {step + 1} / {TOTAL}
              </Text>
            )}
          </View>
        </View>
      </View>
    </Modal>
  );
}

const styles = StyleSheet.create({
  backdrop: { flex: 1, backgroundColor: 'rgba(0,0,0,0.5)', justifyContent: 'flex-end' },
  sheet: {
    maxHeight: '90%',
    borderTopLeftRadius: 22,
    borderTopRightRadius: 22,
    borderWidth: 1,
    padding: 18,
    paddingBottom: 26,
  },
  header: { flexDirection: 'row', alignItems: 'flex-start', gap: 8 },
  title: { fontSize: 20, fontWeight: '800' },
  sub: { fontSize: 14, marginTop: 2 },
  closeBtn: { width: 44, height: 44, alignItems: 'center', justifyContent: 'center' },
  progressTrack: { height: 6, borderRadius: 999, overflow: 'hidden', marginVertical: 14 },
  progressBar: { height: '100%', borderRadius: 999 },
  content: { flexGrow: 0 },
  question: { fontSize: 17, fontWeight: '700', marginBottom: 12 },
  optionGrid: { flexDirection: 'row', flexWrap: 'wrap', gap: 10 },
  option: {
    width: '48%',
    flexGrow: 1,
    minHeight: 84,
    borderWidth: 1.5,
    borderRadius: 14,
    padding: 12,
  },
  optionIcon: { fontSize: 22, marginBottom: 2 },
  optionLabel: { fontSize: 15, fontWeight: '700' },
  optionHint: { fontSize: 12.5, marginTop: 2 },
  resultCard: { flexDirection: 'row', gap: 12, padding: 10, borderRadius: 14 },
  resultImg: { width: 68, height: 68, borderRadius: 10 },
  resultPlaceholder: { alignItems: 'center', justifyContent: 'center' },
  resultBody: { flex: 1, gap: 2 },
  rank: { fontSize: 11.5, fontWeight: '800', letterSpacing: 0.3 },
  resultTop: { flexDirection: 'row', justifyContent: 'space-between', gap: 8 },
  resultName: { flex: 1, fontSize: 16, fontWeight: '700' },
  resultPrice: { fontSize: 15, fontWeight: '800' },
  resultDesc: { fontSize: 13, lineHeight: 18 },
  reasonWrap: { flexDirection: 'row', flexWrap: 'wrap', gap: 4, marginTop: 4 },
  reason: { borderWidth: 1, borderRadius: 999, paddingHorizontal: 8, paddingVertical: 2 },
  reasonText: { fontSize: 11.5, fontWeight: '600' },
  pickBtn: {
    marginTop: 8,
    alignSelf: 'flex-start',
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    borderRadius: 999,
    paddingHorizontal: 14,
    minHeight: 38,
  },
  pickText: { fontSize: 14, fontWeight: '700' },
  pairing: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 8,
    borderRadius: 12,
    padding: 12,
    minHeight: 48,
  },
  pairingText: { flex: 1, fontSize: 14, fontWeight: '600' },
  empty: { textAlign: 'center', padding: 16, fontSize: 15 },
  footer: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginTop: 14,
    gap: 10,
  },
  footBtn: {
    minHeight: 44,
    borderWidth: 1,
    borderRadius: 999,
    paddingHorizontal: 16,
    alignItems: 'center',
    justifyContent: 'center',
  },
});


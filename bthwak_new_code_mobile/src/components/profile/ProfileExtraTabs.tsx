import React, { useState, useEffect } from 'react';
import {
  View,
  Text,
  StyleSheet,
  TouchableOpacity,
  ActivityIndicator,
  Alert,
  Modal,
  ScrollView,
  TextInput,
} from 'react-native';
import { Feather, Ionicons } from '@expo/vector-icons';
import { Colors, Shadows } from '@/theme';
import {
  useSubscriptionQuery,
  useTermsQuery,
  useUpdateTermsMutation,
  useCharteredQuery,
  useCharteredMutations,
} from '@/api/profile';

export const ProfileSubscriptionSection: React.FC<{ renewDate?: string }> = ({ renewDate }) => {
  const { data: subscriptions = [], isLoading, isError, refetch } = useSubscriptionQuery(true);

  return (
    <View style={{ gap: 14 }}>
      <View style={styles.card}>
        <View style={styles.planBanner}>
          <View style={styles.planIconWrap}>
            <Ionicons name="shield-checkmark" size={24} color="#059669" />
          </View>
          <View style={{ flex: 1 }}>
            <Text style={styles.planTitle}>Bthawk Business Plan</Text>
            <Text style={styles.planSub}>
              Renewal Date: <Text style={styles.bold}>{renewDate || 'N/A'}</Text>
            </Text>
          </View>
          <View style={styles.activeBadge}>
            <Text style={styles.activeBadgeText}>{renewDate ? 'Active' : 'Plan'}</Text>
          </View>
        </View>

        <Text style={styles.sectionHeading}>Subscription History</Text>

        {isLoading ? (
          <View style={styles.centerBox}>
            <ActivityIndicator color={Colors.primary} />
          </View>
        ) : isError ? (
          <View style={styles.emptyBox}>
            <Text style={styles.emptyText}>Unable to load subscription history</Text>
            <TouchableOpacity onPress={() => refetch()}>
              <Text style={styles.retryLink}>Tap to retry</Text>
            </TouchableOpacity>
          </View>
        ) : subscriptions.length === 0 ? (
          <View style={styles.emptyBox}>
            <Ionicons name="receipt-outline" size={26} color="#94A3B8" />
            <Text style={styles.emptyText}>No subscription transactions found</Text>
          </View>
        ) : (
          <View style={{ gap: 10 }}>
            {subscriptions.map((sub, idx) => (
              <View key={sub.txn_id || idx} style={styles.subCard}>
                <View style={styles.rowBetween}>
                  <Text style={styles.subTxnId}>{sub.bt_txn_id || `TXN #${sub.txn_id}`}</Text>
                  <View
                    style={[
                      styles.statusPill,
                      String(sub.txn_status).toLowerCase() === 'success' ||
                      String(sub.txn_status).toLowerCase() === 'complete'
                        ? styles.statusSuccess
                        : styles.statusPending,
                    ]}
                  >
                    <Text style={styles.statusPillText}>{sub.txn_status || 'Completed'}</Text>
                  </View>
                </View>
                <View style={[styles.rowBetween, { marginTop: 6 }]}>
                  <Text style={styles.subMeta}>
                    {sub.txn_type || 'Plan'} • {sub.transaction_date || '—'}
                  </Text>
                  <Text style={styles.subAmt}>₹{Number(sub.transaction_amount || 0).toFixed(2)}</Text>
                </View>
              </View>
            ))}
          </View>
        )}
      </View>
    </View>
  );
};

export const ProfileTermsSection: React.FC<{
  onToast: (msg: string, type: 'success' | 'error') => void;
}> = ({ onToast }) => {
  const { data: termsData, isLoading, refetch } = useTermsQuery(true);
  const updateTerms = useUpdateTermsMutation();
  const [lang, setLang] = useState<'English' | 'Hindi'>('English');
  const [editOpen, setEditOpen] = useState(false);
  const [values, setValues] = useState<Record<string, string>>({});

  const currentRecord =
    lang === 'English' ? termsData?.english_data?.[0] : termsData?.hindi_data?.[0];

  useEffect(() => {
    if (!editOpen) return;
    const next: Record<string, string> = {};
    for (let i = 1; i <= 7; i++) {
      next[`terms_cond_${i}`] = currentRecord?.[`termsCondition${i}`] || '';
    }
    setValues(next);
  }, [editOpen, currentRecord]);

  const handleSave = async () => {
    try {
      const res = await updateTerms.mutateAsync({ lang, ...values });
      onToast(res.message || 'Terms updated successfully', 'success');
      setEditOpen(false);
    } catch (err: any) {
      onToast(err?.message || 'Failed to update terms', 'error');
    }
  };

  return (
    <View style={styles.card}>
      <View style={styles.rowBetween}>
        <View style={styles.titleRow}>
          <View style={[styles.iconBox, { backgroundColor: '#EEF2FF' }]}>
            <Feather name="file-text" size={17} color="#4F46E5" />
          </View>
          <Text style={styles.cardTitle}>Terms & Conditions</Text>
        </View>
        <TouchableOpacity style={styles.editBtn} onPress={() => setEditOpen(true)}>
          <Feather name="edit-2" size={14} color="#FFFFFF" />
          <Text style={styles.editBtnText}>Edit</Text>
        </TouchableOpacity>
      </View>

      <View style={styles.langRow}>
        {(['English', 'Hindi'] as const).map((l) => (
          <TouchableOpacity
            key={l}
            style={[styles.langTab, lang === l && styles.langTabActive]}
            onPress={() => setLang(l)}
          >
            <Text style={[styles.langText, lang === l && styles.langTextActive]}>
              {l === 'Hindi' ? 'हिंदी' : 'English'}
            </Text>
          </TouchableOpacity>
        ))}
      </View>

      {isLoading ? (
        <View style={styles.centerBox}>
          <ActivityIndicator color={Colors.primary} />
        </View>
      ) : !currentRecord ? (
        <View style={styles.emptyBox}>
          <Text style={styles.emptyText}>No terms configured for {lang}</Text>
          <TouchableOpacity onPress={() => refetch()}>
            <Text style={styles.retryLink}>Refresh</Text>
          </TouchableOpacity>
        </View>
      ) : (
        <View style={{ gap: 8 }}>
          {[1, 2, 3, 4, 5, 6, 7].map((i) => {
            const txt = currentRecord?.[`termsCondition${i}`];
            if (!txt) return null;
            return (
              <View key={i} style={styles.termRow}>
                <View style={styles.termIndex}>
                  <Text style={styles.termIndexText}>{i}</Text>
                </View>
                <Text style={styles.termText}>{txt}</Text>
              </View>
            );
          })}
        </View>
      )}

      <Modal visible={editOpen} animationType="slide" transparent onRequestClose={() => setEditOpen(false)}>
        <View style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <View style={styles.rowBetween}>
              <Text style={styles.modalTitle}>Edit {lang} Terms</Text>
              <TouchableOpacity onPress={() => setEditOpen(false)}>
                <Feather name="x" size={22} color="#475569" />
              </TouchableOpacity>
            </View>
            <ScrollView style={{ maxHeight: 400, marginTop: 10 }} showsVerticalScrollIndicator={false}>
              {[1, 2, 3, 4, 5, 6, 7].map((i) => (
                <View key={i} style={{ marginBottom: 10 }}>
                  <Text style={styles.inputLabel}>Condition {i}</Text>
                  <TextInput
                    style={styles.input}
                    placeholder={`Enter condition ${i}`}
                    value={values[`terms_cond_${i}`] || ''}
                    onChangeText={(t) => setValues((prev) => ({ ...prev, [`terms_cond_${i}`]: t }))}
                  />
                </View>
              ))}
            </ScrollView>
            <TouchableOpacity
              style={[styles.submitBtn, updateTerms.isPending && { opacity: 0.7 }]}
              onPress={handleSave}
              disabled={updateTerms.isPending}
            >
              {updateTerms.isPending ? (
                <ActivityIndicator color="#FFF" />
              ) : (
                <Text style={styles.submitBtnText}>Save Terms</Text>
              )}
            </TouchableOpacity>
          </View>
        </View>
      </Modal>
    </View>
  );
};

export const ProfileCharteredSection: React.FC<{
  onToast: (msg: string, type: 'success' | 'error') => void;
}> = ({ onToast }) => {
  const { data: caList = [], isLoading } = useCharteredQuery(true);
  const { addCa, deleteCa } = useCharteredMutations();
  const [addOpen, setAddOpen] = useState(false);
  const [name, setName] = useState('');
  const [phone, setPhone] = useState('');
  const [email, setEmail] = useState('');
  const [type, setType] = useState('External');

  const handleAddCa = async () => {
    if (name.trim().length < 2) return onToast('CA Name is required', 'error');
    if (!/^[6-9]\d{9}$/.test(phone.trim())) return onToast('Enter valid 10-digit phone', 'error');
    if (!/^\S+@\S+\.\S+$/.test(email.trim())) return onToast('Enter valid email address', 'error');
    try {
      const res = await addCa.mutateAsync({
        name: name.trim(),
        phone: phone.trim(),
        email: email.trim(),
        type,
      });
      onToast(res?.data?.message || res?.message || 'Chartered Accountant added', 'success');
      setName('');
      setPhone('');
      setEmail('');
      setAddOpen(false);
    } catch (err: any) {
      onToast(err?.message || 'Failed to add CA', 'error');
    }
  };

  const handleDeleteCa = (id: number, caName: string) => {
    Alert.alert('Remove CA', `Remove ${caName}?`, [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Remove',
        style: 'destructive',
        onPress: async () => {
          try {
            const res = await deleteCa.mutateAsync(id);
            onToast(res?.message || 'Chartered Accountant removed', 'success');
          } catch (err: any) {
            onToast(err?.message || 'Failed to remove CA', 'error');
          }
        },
      },
    ]);
  };

  return (
    <View style={styles.card}>
      <View style={styles.rowBetween}>
        <View style={styles.titleRow}>
          <View style={[styles.iconBox, { backgroundColor: '#ECFDF5' }]}>
            <Ionicons name="briefcase-outline" size={17} color="#059669" />
          </View>
          <View>
            <Text style={styles.cardTitle}>Chartered Accountant</Text>
            <Text style={styles.planSub}>Finance & Tax Advisor</Text>
          </View>
        </View>
        {caList.length === 0 && (
          <TouchableOpacity style={styles.editBtn} onPress={() => setAddOpen(true)}>
            <Feather name="plus" size={14} color="#FFFFFF" />
            <Text style={styles.editBtnText}>Add CA</Text>
          </TouchableOpacity>
        )}
      </View>

      {isLoading ? (
        <View style={styles.centerBox}>
          <ActivityIndicator color={Colors.primary} />
        </View>
      ) : caList.length === 0 ? (
        <View style={[styles.emptyBox, { marginTop: 12 }]}>
          <Ionicons name="person-outline" size={26} color="#94A3B8" />
          <Text style={styles.emptyText}>No Chartered Accountant added</Text>
        </View>
      ) : (
        <View style={{ gap: 10, marginTop: 12 }}>
          {caList.map((ca) => (
            <View key={ca.id} style={styles.subCard}>
              <View style={styles.rowBetween}>
                <View style={{ flex: 1 }}>
                  <Text style={styles.subTxnId}>{ca.name}</Text>
                  <Text style={styles.subMeta}>{ca.phone} • {ca.email}</Text>
                </View>
                <TouchableOpacity
                  style={styles.deleteBtn}
                  onPress={() => handleDeleteCa(ca.id, ca.name)}
                >
                  <Feather name="trash-2" size={16} color="#DC2626" />
                </TouchableOpacity>
              </View>
            </View>
          ))}
        </View>
      )}

      <Modal visible={addOpen} animationType="fade" transparent onRequestClose={() => setAddOpen(false)}>
        <View style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <View style={styles.rowBetween}>
              <Text style={styles.modalTitle}>Add Chartered Accountant</Text>
              <TouchableOpacity onPress={() => setAddOpen(false)}>
                <Feather name="x" size={22} color="#475569" />
              </TouchableOpacity>
            </View>
            <Text style={styles.inputLabel}>Full Name *</Text>
            <TextInput style={styles.input} placeholder="CA Name" value={name} onChangeText={setName} />
            <Text style={styles.inputLabel}>Phone Number *</Text>
            <TextInput style={styles.input} placeholder="10-digit mobile" keyboardType="phone-pad" maxLength={10} value={phone} onChangeText={setPhone} />
            <Text style={styles.inputLabel}>Email *</Text>
            <TextInput style={styles.input} placeholder="ca@domain.com" keyboardType="email-address" autoCapitalize="none" value={email} onChangeText={setEmail} />
            <Text style={styles.inputLabel}>Type</Text>
            <View style={styles.langRow}>
              {['Internal', 'External'].map((t) => (
                <TouchableOpacity
                  key={t}
                  style={[styles.langTab, type === t && styles.langTabActive]}
                  onPress={() => setType(t)}
                >
                  <Text style={[styles.langText, type === t && styles.langTextActive]}>{t}</Text>
                </TouchableOpacity>
              ))}
            </View>
            <TouchableOpacity
              style={[styles.submitBtn, addCa.isPending && { opacity: 0.7 }]}
              onPress={handleAddCa}
              disabled={addCa.isPending}
            >
              {addCa.isPending ? <ActivityIndicator color="#FFF" /> : <Text style={styles.submitBtnText}>Save CA</Text>}
            </TouchableOpacity>
          </View>
        </View>
      </Modal>
    </View>
  );
};

const styles = StyleSheet.create({
  card: {
    backgroundColor: '#FFFFFF',
    borderRadius: 16,
    padding: 16,
    borderWidth: 1,
    borderColor: '#E2E8F0',
    ...Shadows.card,
  },
  planBanner: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    backgroundColor: '#ECFDF5',
    borderRadius: 14,
    padding: 14,
    borderWidth: 1,
    borderColor: '#A7F3D0',
    marginBottom: 16,
  },
  planIconWrap: {
    width: 42,
    height: 42,
    borderRadius: 12,
    backgroundColor: '#D1FAE5',
    justifyContent: 'center',
    alignItems: 'center',
  },
  planTitle: { fontSize: 15, fontWeight: '700', color: '#065F46' },
  planSub: { fontSize: 12, color: '#64748B', marginTop: 2 },
  bold: { fontWeight: '700', color: '#065F46' },
  activeBadge: { backgroundColor: '#10B981', paddingHorizontal: 10, paddingVertical: 4, borderRadius: 999 },
  activeBadgeText: { color: '#FFFFFF', fontSize: 11, fontWeight: '700' },
  sectionHeading: { fontSize: 14, fontWeight: '700', color: '#0E204E', marginBottom: 10 },
  centerBox: { paddingVertical: 22, alignItems: 'center' },
  emptyBox: {
    paddingVertical: 20,
    alignItems: 'center',
    gap: 6,
    backgroundColor: '#F8FAFC',
    borderRadius: 12,
  },
  emptyText: { fontSize: 13, color: '#64748B' },
  retryLink: { fontSize: 12, color: '#0047AB', fontWeight: '600' },
  subCard: {
    backgroundColor: '#F8FAFC',
    borderRadius: 12,
    padding: 12,
    borderWidth: 1,
    borderColor: '#E2E8F0',
  },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  titleRow: { flexDirection: 'row', alignItems: 'center', gap: 10 },
  iconBox: { width: 36, height: 36, borderRadius: 10, justifyContent: 'center', alignItems: 'center' },
  cardTitle: { fontSize: 15, fontWeight: '700', color: '#0E204E' },
  subTxnId: { fontSize: 13, fontWeight: '700', color: '#0E204E' },
  subMeta: { fontSize: 12, color: '#64748B' },
  subAmt: { fontSize: 14, fontWeight: '700', color: '#0047AB' },
  statusPill: { paddingHorizontal: 8, paddingVertical: 3, borderRadius: 999 },
  statusSuccess: { backgroundColor: '#DCFCE7' },
  statusPending: { backgroundColor: '#FEF3C7' },
  statusPillText: { fontSize: 11, fontWeight: '600', color: '#1E293B' },
  editBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    backgroundColor: '#0047AB',
    paddingHorizontal: 12,
    paddingVertical: 7,
    borderRadius: 10,
  },
  editBtnText: { color: '#FFFFFF', fontSize: 12, fontWeight: '600' },
  langRow: { flexDirection: 'row', gap: 8, marginVertical: 12 },
  langTab: {
    flex: 1,
    paddingVertical: 8,
    borderRadius: 10,
    borderWidth: 1,
    borderColor: '#CBD5E1',
    alignItems: 'center',
    backgroundColor: '#F8FAFC',
  },
  langTabActive: { backgroundColor: '#0047AB', borderColor: '#0047AB' },
  langText: { fontSize: 13, fontWeight: '600', color: '#475569' },
  langTextActive: { color: '#FFFFFF' },
  termRow: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: 10,
    backgroundColor: '#F8FAFC',
    padding: 10,
    borderRadius: 10,
    borderWidth: 1,
    borderColor: '#E2E8F0',
  },
  termIndex: {
    width: 22,
    height: 22,
    borderRadius: 11,
    backgroundColor: '#DBEAFE',
    justifyContent: 'center',
    alignItems: 'center',
  },
  termIndexText: { fontSize: 11, fontWeight: '700', color: '#1D4ED8' },
  termText: { flex: 1, fontSize: 13, color: '#1E293B', lineHeight: 19 },
  deleteBtn: { padding: 6, borderRadius: 8, backgroundColor: '#FEF2F2' },
  modalBackdrop: {
    flex: 1,
    backgroundColor: 'rgba(15, 23, 42, 0.55)',
    justifyContent: 'center',
    padding: 18,
  },
  modalCard: { backgroundColor: '#FFFFFF', borderRadius: 18, padding: 18, ...Shadows.card },
  modalTitle: { fontSize: 16, fontWeight: '700', color: '#0E204E' },
  inputLabel: { fontSize: 12, fontWeight: '600', color: '#334155', marginBottom: 4, marginTop: 6 },
  input: {
    borderWidth: 1,
    borderColor: '#CBD5E1',
    borderRadius: 10,
    paddingHorizontal: 12,
    paddingVertical: 10,
    fontSize: 14,
    color: '#0F172A',
    backgroundColor: '#F8FAFC',
  },
  submitBtn: {
    marginTop: 14,
    backgroundColor: '#0047AB',
    paddingVertical: 13,
    borderRadius: 12,
    alignItems: 'center',
  },
  submitBtnText: { color: '#FFFFFF', fontSize: 14, fontWeight: '700' },
});

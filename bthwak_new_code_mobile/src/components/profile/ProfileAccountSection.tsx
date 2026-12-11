import React, { useState } from 'react';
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
  useBankDetailsQuery,
  useUpiDetailsQuery,
  useBankMutations,
  useUpiMutations,
} from '@/api/profile';

interface ProfileAccountSectionProps {
  onToast: (message: string, type: 'success' | 'error') => void;
}

export const ProfileAccountSection: React.FC<ProfileAccountSectionProps> = ({ onToast }) => {
  const { data: banks = [], isLoading: banksLoading, refetch: refetchBanks } = useBankDetailsQuery(true);
  const { data: upis = [], isLoading: upisLoading, refetch: refetchUpis } = useUpiDetailsQuery(true);
  const { addBank, deleteBank } = useBankMutations();
  const { addUpi, deleteUpi } = useUpiMutations();

  const [bankModalVisible, setBankModalVisible] = useState(false);
  const [upiModalVisible, setUpiModalVisible] = useState(false);

  // Add Bank form state
  const [bankName, setBankName] = useState('');
  const [accountName, setAccountName] = useState('');
  const [accountNo, setAccountNo] = useState('');
  const [branchName, setBranchName] = useState('');
  const [ifscNo, setIfscNo] = useState('');
  const [swiftCode, setSwiftCode] = useState('');
  const [accountType, setAccountType] = useState<'Saving' | 'Current'>('Current');
  const [bankType, setBankType] = useState<'Primary' | 'Secondary'>('Primary');
  const [openingAmount, setOpeningAmount] = useState('0');

  // Add UPI form state
  const [upiIdInput, setUpiIdInput] = useState('');
  const [upiType, setUpiType] = useState<'Primary' | 'Secondary'>('Primary');

  const resetBankForm = () => {
    setBankName('');
    setAccountName('');
    setAccountNo('');
    setBranchName('');
    setIfscNo('');
    setSwiftCode('');
    setAccountType('Current');
    setBankType('Primary');
    setOpeningAmount('0');
  };

  const handleAddBank = async () => {
    if (bankName.trim().length < 3) return onToast('Bank name must be at least 3 characters', 'error');
    if (accountName.trim().length < 3) return onToast('Account holder name is required', 'error');
    if (!/^\d{9,18}$/.test(accountNo.trim())) return onToast('Account number must be 9–18 digits', 'error');
    if (branchName.trim().length < 2) return onToast('Branch name is required', 'error');
    if (!/^[A-Z]{4}0[A-Z0-9]{6}$/.test(ifscNo.trim().toUpperCase())) {
      return onToast('Invalid IFSC code (e.g. SBIN0001234)', 'error');
    }
    if (!/^\d+(\.\d{1,2})?$/.test(openingAmount.trim())) {
      return onToast('Enter valid opening amount', 'error');
    }

    try {
      const res = await addBank.mutateAsync({
        bank_name: bankName.trim(),
        account_name: accountName.trim(),
        account_no: accountNo.trim(),
        branch_name: branchName.trim(),
        ifsc_no: ifscNo.trim().toUpperCase(),
        swift_code: swiftCode.trim().toUpperCase(),
        account_type: accountType,
        bank_type: bankType,
        opening_amount: openingAmount.trim(),
      });
      onToast(res.message || 'Bank added successfully', 'success');
      resetBankForm();
      setBankModalVisible(false);
    } catch (err: any) {
      onToast(err?.message || 'Failed to add bank', 'error');
    }
  };

  const handleDeleteBank = (id: number, name: string) => {
    Alert.alert('Delete Bank Account', `Remove ${name}?`, [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Delete',
        style: 'destructive',
        onPress: async () => {
          try {
            const res = await deleteBank.mutateAsync(id);
            onToast(res.message || 'Bank deleted', 'success');
          } catch (err: any) {
            onToast(err?.message || 'Failed to delete bank', 'error');
          }
        },
      },
    ]);
  };

  const handleAddUpi = async () => {
    const trimmed = upiIdInput.trim();
    if (!/^[a-zA-Z0-9.\-_]{2,256}@[a-zA-Z]{2,64}$/.test(trimmed)) {
      return onToast('Invalid UPI ID format (e.g. name@okaxis)', 'error');
    }
    try {
      const res = await addUpi.mutateAsync({ upi_id: trimmed, bank_type: upiType });
      onToast(res.message || 'UPI added successfully', 'success');
      setUpiIdInput('');
      setUpiType('Primary');
      setUpiModalVisible(false);
    } catch (err: any) {
      onToast(err?.message || 'Failed to add UPI', 'error');
    }
  };

  const handleDeleteUpi = (id: number, upiStr: string) => {
    Alert.alert('Delete UPI ID', `Remove ${upiStr}?`, [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Delete',
        style: 'destructive',
        onPress: async () => {
          try {
            const res = await deleteUpi.mutateAsync(id);
            onToast(res.message || 'UPI deleted', 'success');
          } catch (err: any) {
            onToast(err?.message || 'Failed to delete UPI', 'error');
          }
        },
      },
    ]);
  };

  return (
    <View style={{ gap: 14 }}>
      {/* BANK ACCOUNTS CARD */}
      <View style={styles.card}>
        <View style={styles.cardHeader}>
          <View style={styles.cardTitleRow}>
            <View style={styles.iconCircle}>
              <Ionicons name="business-outline" size={17} color={Colors.primary} />
            </View>
            <View>
              <Text style={styles.cardTitle}>Bank Accounts</Text>
              <Text style={styles.cardSubtitle}>{banks.length} linked account(s)</Text>
            </View>
          </View>
          <TouchableOpacity
            style={styles.addBtn}
            onPress={() => setBankModalVisible(true)}
            activeOpacity={0.8}
          >
            <Feather name="plus" size={15} color="#FFFFFF" />
            <Text style={styles.addBtnText}>Add Bank</Text>
          </TouchableOpacity>
        </View>

        {banksLoading ? (
          <View style={styles.centerBox}>
            <ActivityIndicator color={Colors.primary} />
          </View>
        ) : banks.length === 0 ? (
          <View style={styles.emptyBox}>
            <Ionicons name="card-outline" size={28} color="#94A3B8" />
            <Text style={styles.emptyText}>No bank accounts added yet</Text>
            <TouchableOpacity onPress={() => refetchBanks()}>
              <Text style={styles.retryLink}>Refresh</Text>
            </TouchableOpacity>
          </View>
        ) : (
          <View style={{ gap: 10 }}>
            {banks.map((b) => (
              <View key={b.bankMasterId} style={styles.itemCard}>
                <View style={styles.itemTop}>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.itemTitle}>{b.bankName}</Text>
                    <Text style={styles.itemSub}>{b.accountName} • {b.accountType}</Text>
                  </View>
                  <View style={[styles.typeBadge, b.type === 'Primary' ? styles.primaryBadge : styles.secondaryBadge]}>
                    <Text style={[styles.typeBadgeText, b.type === 'Primary' ? styles.primaryBadgeText : styles.secondaryBadgeText]}>
                      {b.type}
                    </Text>
                  </View>
                  <TouchableOpacity
                    style={styles.deleteBtn}
                    onPress={() => handleDeleteBank(b.bankMasterId, b.bankName)}
                  >
                    <Feather name="trash-2" size={16} color="#DC2626" />
                  </TouchableOpacity>
                </View>
                <View style={styles.metaGrid}>
                  <View style={styles.metaItem}>
                    <Text style={styles.metaLabel}>Account No</Text>
                    <Text style={styles.metaValue}>{b.accountNo}</Text>
                  </View>
                  <View style={styles.metaItem}>
                    <Text style={styles.metaLabel}>IFSC</Text>
                    <Text style={styles.metaValue}>{b.ifscNo}</Text>
                  </View>
                  <View style={styles.metaItem}>
                    <Text style={styles.metaLabel}>Branch</Text>
                    <Text style={styles.metaValue}>{b.branchName}</Text>
                  </View>
                </View>
              </View>
            ))}
          </View>
        )}
      </View>

      {/* UPI DETAILS CARD */}
      <View style={styles.card}>
        <View style={styles.cardHeader}>
          <View style={styles.cardTitleRow}>
            <View style={[styles.iconCircle, { backgroundColor: '#FFF7ED' }]}>
              <Ionicons name="qr-code-outline" size={17} color="#EA580C" />
            </View>
            <View>
              <Text style={styles.cardTitle}>UPI IDs</Text>
              <Text style={styles.cardSubtitle}>{upis.length} linked UPI ID(s)</Text>
            </View>
          </View>
          <TouchableOpacity
            style={[styles.addBtn, { backgroundColor: '#EA580C' }]}
            onPress={() => setUpiModalVisible(true)}
            activeOpacity={0.8}
          >
            <Feather name="plus" size={15} color="#FFFFFF" />
            <Text style={styles.addBtnText}>Add UPI</Text>
          </TouchableOpacity>
        </View>

        {upisLoading ? (
          <View style={styles.centerBox}>
            <ActivityIndicator color={Colors.primary} />
          </View>
        ) : upis.length === 0 ? (
          <View style={styles.emptyBox}>
            <Ionicons name="phone-portrait-outline" size={28} color="#94A3B8" />
            <Text style={styles.emptyText}>No UPI IDs added yet</Text>
            <TouchableOpacity onPress={() => refetchUpis()}>
              <Text style={styles.retryLink}>Refresh</Text>
            </TouchableOpacity>
          </View>
        ) : (
          <View style={{ gap: 10 }}>
            {upis.map((u) => (
              <View key={u.upiId} style={[styles.itemCard, styles.upiRow]}>
                <View style={{ flex: 1 }}>
                  <Text style={styles.itemTitle}>{u.upiDetail}</Text>
                </View>
                <View style={[styles.typeBadge, u.type === 'Primary' ? styles.primaryBadge : styles.secondaryBadge]}>
                  <Text style={[styles.typeBadgeText, u.type === 'Primary' ? styles.primaryBadgeText : styles.secondaryBadgeText]}>
                    {u.type}
                  </Text>
                </View>
                <TouchableOpacity
                  style={styles.deleteBtn}
                  onPress={() => handleDeleteUpi(u.upiId, u.upiDetail)}
                >
                  <Feather name="trash-2" size={16} color="#DC2626" />
                </TouchableOpacity>
              </View>
            ))}
          </View>
        )}
      </View>

      {/* ADD BANK MODAL */}
      <Modal visible={bankModalVisible} animationType="slide" transparent onRequestClose={() => setBankModalVisible(false)}>
        <View style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>Add Bank Account</Text>
              <TouchableOpacity onPress={() => setBankModalVisible(false)}>
                <Feather name="x" size={22} color="#475569" />
              </TouchableOpacity>
            </View>
            <ScrollView style={{ maxHeight: 420 }} showsVerticalScrollIndicator={false}>
              <Text style={styles.inputLabel}>Bank Name *</Text>
              <TextInput style={styles.input} placeholder="e.g. State Bank of India" value={bankName} onChangeText={setBankName} />

              <Text style={styles.inputLabel}>Account Holder Name *</Text>
              <TextInput style={styles.input} placeholder="Account holder name" value={accountName} onChangeText={setAccountName} />

              <Text style={styles.inputLabel}>Account Number *</Text>
              <TextInput style={styles.input} placeholder="9–18 digits" keyboardType="number-pad" value={accountNo} onChangeText={setAccountNo} />

              <Text style={styles.inputLabel}>Branch Name *</Text>
              <TextInput style={styles.input} placeholder="Branch name" value={branchName} onChangeText={setBranchName} />

              <Text style={styles.inputLabel}>IFSC Code *</Text>
              <TextInput
                style={styles.input}
                placeholder="e.g. SBIN0001234"
                autoCapitalize="characters"
                maxLength={11}
                value={ifscNo}
                onChangeText={(t) => setIfscNo(t.toUpperCase())}
              />

              <Text style={styles.inputLabel}>Opening Amount *</Text>
              <TextInput style={styles.input} placeholder="0" keyboardType="decimal-pad" value={openingAmount} onChangeText={setOpeningAmount} />

              <Text style={styles.inputLabel}>Account Type</Text>
              <View style={styles.segmentRow}>
                {(['Current', 'Saving'] as const).map((t) => (
                  <TouchableOpacity
                    key={t}
                    style={[styles.segBtn, accountType === t && styles.segBtnActive]}
                    onPress={() => setAccountType(t)}
                  >
                    <Text style={[styles.segText, accountType === t && styles.segTextActive]}>{t}</Text>
                  </TouchableOpacity>
                ))}
              </View>

              <Text style={styles.inputLabel}>Priority</Text>
              <View style={styles.segmentRow}>
                {(['Primary', 'Secondary'] as const).map((t) => (
                  <TouchableOpacity
                    key={t}
                    style={[styles.segBtn, bankType === t && styles.segBtnActive]}
                    onPress={() => setBankType(t)}
                  >
                    <Text style={[styles.segText, bankType === t && styles.segTextActive]}>{t}</Text>
                  </TouchableOpacity>
                ))}
              </View>
            </ScrollView>

            <TouchableOpacity
              style={[styles.submitBtn, addBank.isPending && { opacity: 0.7 }]}
              onPress={handleAddBank}
              disabled={addBank.isPending}
            >
              {addBank.isPending ? <ActivityIndicator color="#FFF" /> : <Text style={styles.submitBtnText}>Save Bank Account</Text>}
            </TouchableOpacity>
          </View>
        </View>
      </Modal>

      {/* ADD UPI MODAL */}
      <Modal visible={upiModalVisible} animationType="fade" transparent onRequestClose={() => setUpiModalVisible(false)}>
        <View style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>Add UPI ID</Text>
              <TouchableOpacity onPress={() => setUpiModalVisible(false)}>
                <Feather name="x" size={22} color="#475569" />
              </TouchableOpacity>
            </View>
            <Text style={styles.inputLabel}>UPI ID *</Text>
            <TextInput
              style={styles.input}
              placeholder="e.g. business@okhdfcbank"
              autoCapitalize="none"
              value={upiIdInput}
              onChangeText={setUpiIdInput}
            />
            <Text style={styles.inputLabel}>Priority</Text>
            <View style={styles.segmentRow}>
              {(['Primary', 'Secondary'] as const).map((t) => (
                <TouchableOpacity
                  key={t}
                  style={[styles.segBtn, upiType === t && styles.segBtnActive]}
                  onPress={() => setUpiType(t)}
                >
                  <Text style={[styles.segText, upiType === t && styles.segTextActive]}>{t}</Text>
                </TouchableOpacity>
              ))}
            </View>
            <TouchableOpacity
              style={[styles.submitBtn, addUpi.isPending && { opacity: 0.7 }]}
              onPress={handleAddUpi}
              disabled={addUpi.isPending}
            >
              {addUpi.isPending ? <ActivityIndicator color="#FFF" /> : <Text style={styles.submitBtnText}>Save UPI ID</Text>}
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
  cardHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 14,
  },
  cardTitleRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
  },
  iconCircle: {
    width: 36,
    height: 36,
    borderRadius: 10,
    backgroundColor: '#EFF6FF',
    justifyContent: 'center',
    alignItems: 'center',
  },
  cardTitle: {
    fontSize: 15,
    fontWeight: '700',
    color: '#0E204E',
  },
  cardSubtitle: {
    fontSize: 12,
    color: '#64748B',
  },
  addBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: '#0047AB',
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: 10,
  },
  addBtnText: {
    color: '#FFFFFF',
    fontSize: 12,
    fontWeight: '600',
  },
  centerBox: {
    paddingVertical: 24,
    alignItems: 'center',
  },
  emptyBox: {
    paddingVertical: 20,
    alignItems: 'center',
    gap: 6,
    backgroundColor: '#F8FAFC',
    borderRadius: 12,
  },
  emptyText: {
    fontSize: 13,
    color: '#64748B',
  },
  retryLink: {
    fontSize: 12,
    color: '#0047AB',
    fontWeight: '600',
  },
  itemCard: {
    backgroundColor: '#F8FAFC',
    borderRadius: 12,
    padding: 12,
    borderWidth: 1,
    borderColor: '#E2E8F0',
  },
  upiRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  itemTop: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    marginBottom: 10,
  },
  itemTitle: {
    fontSize: 14,
    fontWeight: '700',
    color: '#0E204E',
  },
  itemSub: {
    fontSize: 12,
    color: '#64748B',
    marginTop: 2,
  },
  typeBadge: {
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 999,
  },
  primaryBadge: { backgroundColor: '#DCFCE7' },
  secondaryBadge: { backgroundColor: '#E2E8F0' },
  typeBadgeText: { fontSize: 11, fontWeight: '600' },
  primaryBadgeText: { color: '#15803D' },
  secondaryBadgeText: { color: '#475569' },
  deleteBtn: {
    padding: 6,
    borderRadius: 8,
    backgroundColor: '#FEF2F2',
  },
  metaGrid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 12,
    borderTopWidth: 1,
    borderTopColor: '#E2E8F0',
    paddingTop: 8,
  },
  metaItem: {
    minWidth: '28%',
  },
  metaLabel: {
    fontSize: 10,
    color: '#64748B',
    textTransform: 'uppercase',
  },
  metaValue: {
    fontSize: 12,
    fontWeight: '600',
    color: '#1E293B',
    marginTop: 1,
  },
  modalBackdrop: {
    flex: 1,
    backgroundColor: 'rgba(15, 23, 42, 0.55)',
    justifyContent: 'center',
    padding: 18,
  },
  modalCard: {
    backgroundColor: '#FFFFFF',
    borderRadius: 18,
    padding: 18,
    ...Shadows.card,
  },
  modalHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 12,
  },
  modalTitle: {
    fontSize: 16,
    fontWeight: '700',
    color: '#0E204E',
  },
  inputLabel: {
    fontSize: 12,
    fontWeight: '600',
    color: '#334155',
    marginBottom: 4,
    marginTop: 10,
  },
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
  segmentRow: {
    flexDirection: 'row',
    gap: 8,
    marginTop: 4,
  },
  segBtn: {
    flex: 1,
    paddingVertical: 9,
    borderRadius: 10,
    borderWidth: 1,
    borderColor: '#CBD5E1',
    alignItems: 'center',
    backgroundColor: '#F8FAFC',
  },
  segBtnActive: {
    backgroundColor: '#0047AB',
    borderColor: '#0047AB',
  },
  segText: {
    fontSize: 13,
    fontWeight: '600',
    color: '#475569',
  },
  segTextActive: {
    color: '#FFFFFF',
  },
  submitBtn: {
    marginTop: 16,
    backgroundColor: '#0047AB',
    paddingVertical: 13,
    borderRadius: 12,
    alignItems: 'center',
  },
  submitBtnText: {
    color: '#FFFFFF',
    fontSize: 14,
    fontWeight: '700',
  },
});

import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useRouter } from 'expo-router';
import { Feather, Ionicons } from '@expo/vector-icons';
import {
  bulkDsrApproveApi,
  bulkDsrRejectApi,
  getSalesExecutiveApprovedDayEndApi,
  getSalesExecutivePendingDayEndApi,
  singleDsrApproveApi,
  singleDsrRejectApi,
  type DsrDayEndRow,
} from '@/api/dsr';
import { HomeBackgroundDecorations } from '@/components/dashboard/HomeBackgroundDecorations';

type TabKey = 'pending' | 'approved';

function formatMoney(val?: number | null): string {
  if (val === null || val === undefined) return '-';
  return `₹${Number(val).toLocaleString('en-IN')}`;
}

export default function SalesExecutiveDayEndScreen() {
  const router = useRouter();
  const [date, setDate] = useState<string>(() =>
    new Date().toISOString().slice(0, 10)
  );
  const [activeTab, setActiveTab] = useState<TabKey>('pending');
  const [pending, setPending] = useState<DsrDayEndRow[]>([]);
  const [approved, setApproved] = useState<DsrDayEndRow[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [actionBusy, setActionBusy] = useState(false);
  const [errorMsg, setErrorMsg] = useState('');
  const [selected, setSelected] = useState<{ dsr_id: number; user_id: number }[]>(
    []
  );

  const loadData = useCallback(
    async (isPull = false) => {
      try {
        if (isPull) setRefreshing(true);
        else setLoading(true);
        setErrorMsg('');

        const [pendingRows, approvedRows] = await Promise.all([
          getSalesExecutivePendingDayEndApi(date),
          getSalesExecutiveApprovedDayEndApi(date),
        ]);
        setPending(pendingRows);
        setApproved(approvedRows);
        setSelected([]);
      } catch (err: unknown) {
        setErrorMsg(
          err instanceof Error ? err.message : 'Failed to load DSR records'
        );
      } finally {
        setLoading(false);
        setRefreshing(false);
      }
    },
    [date]
  );

  useEffect(() => {
    let active = true;
    Promise.all([
      getSalesExecutivePendingDayEndApi(date),
      getSalesExecutiveApprovedDayEndApi(date),
    ])
      .then(([pendingRows, approvedRows]) => {
        if (!active) return;
        setPending(pendingRows);
        setApproved(approvedRows);
        setSelected([]);
        setErrorMsg('');
      })
      .catch((err: unknown) => {
        if (!active) return;
        setErrorMsg(
          err instanceof Error ? err.message : 'Failed to load DSR records'
        );
      })
      .finally(() => {
        if (active) setLoading(false);
      });

    return () => {
      active = false;
    };
  }, [date]);

  const toggleSelect = (row: DsrDayEndRow) => {
    if (!row.dsr_id) return;
    setSelected((prev) => {
      const exists = prev.some((s) => s.dsr_id === row.dsr_id);
      return exists
        ? prev.filter((s) => s.dsr_id !== row.dsr_id)
        : [...prev, { dsr_id: row.dsr_id!, user_id: row.user_id }];
    });
  };

  const handleBulkAction = async (mode: 'approve' | 'reject') => {
    if (selected.length === 0 || actionBusy) return;
    try {
      setActionBusy(true);
      if (mode === 'approve') {
        await bulkDsrApproveApi(selected);
        Alert.alert('Approved', `${selected.length} DSR(s) approved.`);
      } else {
        await bulkDsrRejectApi(selected);
        Alert.alert('Rejected', `${selected.length} DSR(s) rejected.`);
      }
      await loadData(false);
    } catch (err: unknown) {
      Alert.alert(
        'Error',
        err instanceof Error ? err.message : 'Action failed'
      );
    } finally {
      setActionBusy(false);
    }
  };

  const handleSingleAction = async (
    mode: 'approve' | 'reject',
    row: DsrDayEndRow
  ) => {
    if (!row.dsr_id || actionBusy) return;
    try {
      setActionBusy(true);
      if (mode === 'approve') {
        await singleDsrApproveApi(row.dsr_id, row.user_id);
        Alert.alert('Approved', `${row.user_name}'s DSR approved.`);
      } else {
        await singleDsrRejectApi(row.dsr_id, row.user_id);
        Alert.alert('Rejected', `${row.user_name}'s DSR rejected.`);
      }
      await loadData(false);
    } catch (err: unknown) {
      Alert.alert(
        'Error',
        err instanceof Error ? err.message : 'Action failed'
      );
    } finally {
      setActionBusy(false);
    }
  };

  const rows = activeTab === 'pending' ? pending : approved;

  return (
    <View style={styles.rootWrapper}>
      <HomeBackgroundDecorations />
      <SafeAreaView style={styles.safeArea} edges={['top', 'left', 'right']}>
        {/* Header */}
        <View style={styles.header}>
          <TouchableOpacity
            onPress={() => router.back()}
            style={styles.backBtn}
            activeOpacity={0.7}
          >
            <Feather name="arrow-left" size={20} color="#0E204E" />
          </TouchableOpacity>
          <View style={styles.headerCenter}>
            <Text style={styles.headerTitle}>
              FSE <Text style={{ color: '#FF6E00' }}>Day End</Text>
            </Text>
          </View>
          <TouchableOpacity
            onPress={() => loadData(true)}
            style={styles.refreshIconBtn}
            activeOpacity={0.7}
          >
            <Feather name="refresh-cw" size={17} color="#0047AB" />
          </TouchableOpacity>
        </View>

        <ScrollView
          style={styles.scrollView}
          contentContainerStyle={styles.scrollContent}
          showsVerticalScrollIndicator={false}
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => loadData(true)}
              colors={['#0047AB', '#FF6E00']}
              tintColor="#0047AB"
            />
          }
        >
          {/* Date Filter Card */}
          <View style={styles.filterCard}>
            <View style={{ flex: 1 }}>
              <Text style={styles.filterTitle}>Sales Executive Day End</Text>
              <Text style={styles.filterSub}>
                Review, approve or reject submitted DSRs
              </Text>
            </View>
            <View style={styles.dateInputWrap}>
              <Feather name="calendar" size={14} color="#0047AB" />
              <TextInput
                value={date}
                onChangeText={setDate}
                placeholder="YYYY-MM-DD"
                maxLength={10}
                style={styles.dateInput}
              />
            </View>
          </View>

          {/* Tabs */}
          <View style={styles.tabsRow}>
            <TouchableOpacity
              onPress={() => setActiveTab('pending')}
              style={[
                styles.tabPill,
                activeTab === 'pending'
                  ? styles.tabPillActive
                  : styles.tabPillInactive,
              ]}
              activeOpacity={0.8}
            >
              <Text
                style={[
                  styles.tabText,
                  activeTab === 'pending'
                    ? styles.tabTextActive
                    : styles.tabTextInactive,
                ]}
              >
                Pending DSR ({pending.length})
              </Text>
            </TouchableOpacity>

            <TouchableOpacity
              onPress={() => setActiveTab('approved')}
              style={[
                styles.tabPill,
                activeTab === 'approved'
                  ? styles.tabPillActive
                  : styles.tabPillInactive,
              ]}
              activeOpacity={0.8}
            >
              <Text
                style={[
                  styles.tabText,
                  activeTab === 'approved'
                    ? styles.tabTextActive
                    : styles.tabTextInactive,
                ]}
              >
                Accepted DSR ({approved.length})
              </Text>
            </TouchableOpacity>
          </View>

          {/* Bulk Action Bar */}
          {activeTab === 'pending' && pending.length > 0 && (
            <View style={styles.bulkBar}>
              <TouchableOpacity
                disabled={selected.length === 0 || actionBusy}
                onPress={() => handleBulkAction('approve')}
                style={[
                  styles.bulkApproveBtn,
                  (selected.length === 0 || actionBusy) && { opacity: 0.5 },
                ]}
                activeOpacity={0.8}
              >
                <Feather name="check" size={14} color="#FFFFFF" />
                <Text style={styles.bulkBtnText}>
                  Bulk Approve ({selected.length})
                </Text>
              </TouchableOpacity>

              <TouchableOpacity
                disabled={selected.length === 0 || actionBusy}
                onPress={() => handleBulkAction('reject')}
                style={[
                  styles.bulkRejectBtn,
                  (selected.length === 0 || actionBusy) && { opacity: 0.5 },
                ]}
                activeOpacity={0.8}
              >
                <Feather name="x" size={14} color="#FFFFFF" />
                <Text style={styles.bulkBtnText}>
                  Bulk Reject ({selected.length})
                </Text>
              </TouchableOpacity>
            </View>
          )}

          {Boolean(errorMsg) && (
            <View style={styles.errorBox}>
              <Text style={styles.errorText}>{errorMsg}</Text>
            </View>
          )}

          {loading ? (
            <View style={styles.centerState}>
              <ActivityIndicator size="large" color="#0047AB" />
              <Text style={styles.mutedText}>Loading DSR records...</Text>
            </View>
          ) : rows.length === 0 ? (
            <View style={styles.emptyCard}>
              <View style={styles.emptyIconBox}>
                <Ionicons name="checkmark-done-outline" size={24} color="#0047AB" />
              </View>
              <Text style={styles.emptyTitle}>No Data Available</Text>
              <Text style={styles.mutedText}>
                No {activeTab === 'pending' ? 'pending' : 'accepted'} DSR
                entries for {date}.
              </Text>
            </View>
          ) : (
            <View style={{ gap: 12 }}>
              {rows.map((row, idx) => {
                const isSelected = selected.some(
                  (s) => s.dsr_id === row.dsr_id
                );
                const statusLabel = row.dsr_status ?? row.status_text ?? 'Pending';
                const isAccepted =
                  statusLabel.toLowerCase() === 'accept' ||
                  statusLabel.toLowerCase() === 'approved';
                return (
                  <View
                    key={`${row.dsr_id ?? row.user_id}-${idx}`}
                    style={styles.dsrCard}
                  >
                    <View style={styles.dsrCardTop}>
                      {activeTab === 'pending' && Boolean(row.dsr_id) && (
                        <TouchableOpacity
                          onPress={() => toggleSelect(row)}
                          style={[
                            styles.checkbox,
                            isSelected && styles.checkboxChecked,
                          ]}
                        >
                          {isSelected && (
                            <Feather name="check" size={13} color="#FFFFFF" />
                          )}
                        </TouchableOpacity>
                      )}
                      <View style={{ flex: 1 }}>
                        <Text style={styles.userName}>{row.user_name}</Text>
                        <Text style={styles.userMeta}>
                          {row.user_phone} •{' '}
                          {row.date
                            ? `${row.date} ${row.time || ''}`
                            : row.date_time || '--'}
                        </Text>
                      </View>
                      <View
                        style={[
                          styles.statusBadge,
                          isAccepted
                            ? styles.statusBadgeSuccess
                            : styles.statusBadgeWarn,
                        ]}
                      >
                        <Text
                          style={[
                            styles.statusBadgeText,
                            isAccepted
                              ? { color: '#15803D' }
                              : { color: '#B45309' },
                          ]}
                        >
                          {statusLabel}
                        </Text>
                      </View>
                    </View>

                    <View style={styles.amountsRow}>
                      <View style={styles.amtCell}>
                        <Text style={styles.amtLabel}>Total</Text>
                        <Text style={styles.amtVal}>
                          {formatMoney(row.total_amount)}
                        </Text>
                      </View>
                      <View style={styles.amtCell}>
                        <Text style={styles.amtLabel}>Cash</Text>
                        <Text style={styles.amtVal}>
                          {formatMoney(row.cash_detail)}
                        </Text>
                      </View>
                      <View style={styles.amtCell}>
                        <Text style={styles.amtLabel}>Cheque</Text>
                        <Text style={styles.amtVal}>
                          {formatMoney(row.cheque_detail)}
                        </Text>
                      </View>
                      <View style={styles.amtCell}>
                        <Text style={styles.amtLabel}>Online</Text>
                        <Text style={styles.amtVal}>
                          {formatMoney(row.online_amt)}
                        </Text>
                      </View>
                    </View>

                    {(row.canApprove || row.canReject) && row.dsr_id && (
                      <View style={styles.cardActions}>
                        {row.canApprove && (
                          <TouchableOpacity
                            disabled={actionBusy}
                            onPress={() => handleSingleAction('approve', row)}
                            style={styles.approveBtn}
                            activeOpacity={0.8}
                          >
                            <Feather name="check" size={14} color="#FFFFFF" />
                            <Text style={styles.actionBtnText}>Approve</Text>
                          </TouchableOpacity>
                        )}
                        {row.canReject && (
                          <TouchableOpacity
                            disabled={actionBusy}
                            onPress={() => handleSingleAction('reject', row)}
                            style={styles.rejectBtn}
                            activeOpacity={0.8}
                          >
                            <Feather name="x" size={14} color="#FFFFFF" />
                            <Text style={styles.actionBtnText}>Reject</Text>
                          </TouchableOpacity>
                        )}
                      </View>
                    )}
                  </View>
                );
              })}
            </View>
          )}
        </ScrollView>
      </SafeAreaView>
    </View>
  );
}

const styles = StyleSheet.create({
  rootWrapper: { flex: 1, backgroundColor: '#F4F8FD' },
  safeArea: { flex: 1 },
  header: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 16,
    paddingVertical: 12,
    backgroundColor: 'rgba(255,255,255,0.92)',
    borderBottomWidth: 1,
    borderBottomColor: '#E2E8F0',
  },
  backBtn: {
    width: 38,
    height: 38,
    borderRadius: 12,
    backgroundColor: '#F1F5F9',
    alignItems: 'center',
    justifyContent: 'center',
  },
  headerCenter: { flex: 1, alignItems: 'center' },
  headerTitle: {
    fontSize: 17,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0E204E',
  },
  refreshIconBtn: {
    width: 38,
    height: 38,
    borderRadius: 12,
    backgroundColor: '#EFF6FF',
    alignItems: 'center',
    justifyContent: 'center',
  },
  scrollView: { flex: 1 },
  scrollContent: { padding: 16, paddingBottom: 36, gap: 14 },
  filterCard: {
    backgroundColor: '#FFFFFF',
    borderRadius: 16,
    padding: 14,
    borderWidth: 1,
    borderColor: '#E2E8F0',
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 10,
  },
  filterTitle: {
    fontSize: 15,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0E204E',
  },
  filterSub: {
    fontSize: 11,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#5A6B87',
    marginTop: 2,
  },
  dateInputWrap: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    borderWidth: 1,
    borderColor: '#DFE7F2',
    borderRadius: 10,
    backgroundColor: '#F8FAFC',
    paddingHorizontal: 10,
    height: 38,
  },
  dateInput: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_600SemiBold',
    color: '#0E204E',
    width: 84,
  },
  tabsRow: { flexDirection: 'row', gap: 10 },
  tabPill: {
    flex: 1,
    paddingVertical: 10,
    borderRadius: 999,
    borderWidth: 1,
    alignItems: 'center',
  },
  tabPillActive: { backgroundColor: '#0047AB', borderColor: '#0047AB' },
  tabPillInactive: { backgroundColor: '#FFFFFF', borderColor: '#DFE7F2' },
  tabText: { fontSize: 12, fontFamily: 'PlusJakartaSans_700Bold' },
  tabTextActive: { color: '#FFFFFF' },
  tabTextInactive: { color: '#0E204E' },
  bulkBar: { flexDirection: 'row', gap: 10 },
  bulkApproveBtn: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    backgroundColor: '#16A34A',
    paddingVertical: 10,
    borderRadius: 11,
  },
  bulkRejectBtn: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    backgroundColor: '#DC2626',
    paddingVertical: 10,
    borderRadius: 11,
  },
  bulkBtnText: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#FFFFFF',
  },
  errorBox: {
    backgroundColor: '#FEF2F2',
    borderWidth: 1,
    borderColor: '#FECACA',
    borderRadius: 12,
    padding: 12,
  },
  errorText: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#DC2626',
  },
  centerState: { paddingVertical: 40, alignItems: 'center', gap: 10 },
  emptyCard: {
    backgroundColor: '#FFFFFF',
    borderRadius: 18,
    padding: 28,
    borderWidth: 1,
    borderColor: '#E2E8F0',
    alignItems: 'center',
    gap: 8,
  },
  emptyIconBox: {
    width: 48,
    height: 48,
    borderRadius: 14,
    backgroundColor: '#EFF6FF',
    alignItems: 'center',
    justifyContent: 'center',
  },
  emptyTitle: {
    fontSize: 15,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0E204E',
  },
  mutedText: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#5A6B87',
    textAlign: 'center',
  },
  dsrCard: {
    backgroundColor: '#FFFFFF',
    borderRadius: 16,
    padding: 14,
    borderWidth: 1,
    borderColor: '#E2E8F0',
    gap: 12,
    shadowColor: '#0E204E',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.04,
    shadowRadius: 8,
    elevation: 2,
  },
  dsrCardTop: { flexDirection: 'row', alignItems: 'center', gap: 10 },
  checkbox: {
    width: 22,
    height: 22,
    borderRadius: 6,
    borderWidth: 1.5,
    borderColor: '#94A3B8',
    alignItems: 'center',
    justifyContent: 'center',
  },
  checkboxChecked: { backgroundColor: '#0047AB', borderColor: '#0047AB' },
  userName: {
    fontSize: 14,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0E204E',
  },
  userMeta: {
    fontSize: 11,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#5A6B87',
    marginTop: 2,
  },
  statusBadge: {
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 999,
    borderWidth: 1,
  },
  statusBadgeSuccess: { backgroundColor: '#DCFCE7', borderColor: '#BBF7D0' },
  statusBadgeWarn: { backgroundColor: '#FEF3C7', borderColor: '#FCD34D' },
  statusBadgeText: { fontSize: 11, fontFamily: 'PlusJakartaSans_700Bold' },
  amountsRow: {
    flexDirection: 'row',
    backgroundColor: '#F8FAFC',
    borderRadius: 12,
    padding: 10,
    borderWidth: 1,
    borderColor: '#EEF2F7',
  },
  amtCell: { flex: 1, alignItems: 'center', gap: 2 },
  amtLabel: {
    fontSize: 10,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#5A6B87',
  },
  amtVal: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0E204E',
  },
  cardActions: { flexDirection: 'row', gap: 10 },
  approveBtn: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 5,
    backgroundColor: '#16A34A',
    paddingVertical: 9,
    borderRadius: 10,
  },
  rejectBtn: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 5,
    backgroundColor: '#DC2626',
    paddingVertical: 9,
    borderRadius: 10,
  },
  actionBtnText: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#FFFFFF',
  },
});

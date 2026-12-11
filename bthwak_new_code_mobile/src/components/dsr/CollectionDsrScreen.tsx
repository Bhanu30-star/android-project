import React, { useState, useEffect, useCallback, useMemo } from 'react';
import {
  View,
  Text,
  StyleSheet,
  TouchableOpacity,
  FlatList,
  TextInput,
  Alert,
  RefreshControl,
} from 'react-native';
import { SafeAreaView, useSafeAreaInsets } from 'react-native-safe-area-context';
import { LinearGradient } from 'expo-linear-gradient';
import { useRouter } from 'expo-router';
import { Feather } from '@expo/vector-icons';
import { formatYmd, formatReadable } from '@/utils/dateUtils';
import { useNetworkStatus } from '@/hooks/useNetworkStatus';
import { OfflineBanner } from '@/components/common/OfflineBanner';
import { LoadingState, ErrorState, EmptyState } from '@/components/common/StateView';
import { CalendarPickerModal } from '@/components/common/CalendarPickerModal';
import {
  getCollectionDsrApi,
  dayOpenDsrApi,
  dayEndDsrApi,
  CollectionDsrHeader,
} from '@/api/dsr';
import { Shadows } from '@/theme';

export const CollectionDsrScreen: React.FC = () => {
  const router = useRouter();
  const insets = useSafeAreaInsets();
  const isOnline = useNetworkStatus();
  const [selectedDate, setSelectedDate] = useState(formatYmd(new Date()));
  const [datePickerVisible, setDatePickerVisible] = useState(false);
  const [search, setSearch] = useState('');
  const [headers, setHeaders] = useState<CollectionDsrHeader[]>([]);
  const [rows, setRows] = useState<Record<string, any>[]>([]);
  const [isDayEnded, setIsDayEnded] = useState(true);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [actionLoading, setActionLoading] = useState(false);
  const [errorMsg, setErrorMsg] = useState<string | null>(null);

  const loadData = useCallback(
    async (isPull = false) => {
      if (isPull) setRefreshing(true);
      else setLoading(true);
      setErrorMsg(null);
      try {
        const res = await getCollectionDsrApi(selectedDate);
        setHeaders(res.headers);
        setRows(res.rows);
        setIsDayEnded(res.flagDayEnd === 1);
      } catch (err: any) {
        setErrorMsg(err?.message || 'Unable to load Collection DSR. Please try again.');
      } finally {
        setLoading(false);
        setRefreshing(false);
      }
    },
    [selectedDate]
  );

  useEffect(() => {
    loadData();
  }, [loadData]);

  const handleDayAction = (action: 'open' | 'end') => {
    const isOpening = action === 'open';
    Alert.alert(
      isOpening ? 'Confirm Day Open' : 'Confirm Day Close',
      `Are you sure you want to ${isOpening ? 'OPEN' : 'CLOSE'} the day (${selectedDate})?`,
      [
        { text: 'Cancel', style: 'cancel' },
        {
          text: isOpening ? 'Open Day' : 'Close Day',
          style: isOpening ? 'default' : 'destructive',
          onPress: async () => {
            setActionLoading(true);
            try {
              const msg = isOpening
                ? await dayOpenDsrApi(selectedDate)
                : await dayEndDsrApi(selectedDate);
              Alert.alert('Success', msg);
              setIsDayEnded(!isOpening);
              loadData(true);
            } catch (err: any) {
              Alert.alert('Error', err?.message || 'Failed to update day status');
            } finally {
              setActionLoading(false);
            }
          },
        },
      ]
    );
  };

  const filteredRows = useMemo(() => {
    if (!search.trim()) return rows;
    const q = search.trim().toLowerCase();
    return rows.filter((r) =>
      String(r.sales_exec || r.sales_executive || r.user_name || '')
        .toLowerCase()
        .includes(q)
    );
  }, [rows, search]);

  const totals = useMemo(() => {
    return filteredRows.reduce(
      (acc, r) => ({
        today: acc.today + Number(r.today_amt || 0),
        cash: acc.cash + Number(r.cash || 0),
        online: acc.online + Number(r.cheque_online || 0),
        credit: acc.credit + Number(r.credit || 0),
      }),
      { today: 0, cash: 0, online: 0, credit: 0 }
    );
  }, [filteredRows]);

  const kpiCards = [
    { label: 'Today Collection', value: totals.today, color: '#0047AB', bg: '#EFF6FF', icon: 'trending-up' as const },
    { label: 'Cash', value: totals.cash, color: '#059669', bg: '#ECFDF5', icon: 'dollar-sign' as const },
    { label: 'Online / Cheque', value: totals.online, color: '#2563EB', bg: '#EEF2FF', icon: 'credit-card' as const },
    { label: 'Credit', value: totals.credit, color: '#D97706', bg: '#FFFBEB', icon: 'clock' as const },
  ];

  return (
    <SafeAreaView style={styles.safeArea} edges={['left', 'right', 'bottom']}>
      {/* HERO GRADIENT HEADER */}
      <LinearGradient
        colors={['#052565', '#0B3F9E', '#1458C8']}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 1 }}
        style={[styles.header, { paddingTop: Math.max(insets.top, 14) }]}
      >
        <TouchableOpacity onPress={() => router.back()} style={styles.backBtn} activeOpacity={0.8}>
          <Feather name="chevron-left" size={22} color="#0E204E" />
        </TouchableOpacity>
        <View style={{ flex: 1 }}>
          <Text style={styles.headerTitle}>Collection DSR</Text>
          <Text style={styles.headerSub}>Daily Sales & Collection Sheet</Text>
        </View>
        <TouchableOpacity
          style={[
            styles.dayBtn,
            { backgroundColor: isDayEnded ? '#16A34A' : '#DC2626' },
            actionLoading && { opacity: 0.6 },
          ]}
          disabled={actionLoading}
          onPress={() => handleDayAction(isDayEnded ? 'open' : 'end')}
          activeOpacity={0.85}
        >
          <Feather name={isDayEnded ? 'unlock' : 'lock'} size={14} color="#FFFFFF" />
          <Text style={styles.dayBtnText}>{isDayEnded ? 'Day Open' : 'Day End'}</Text>
        </TouchableOpacity>
      </LinearGradient>

      {/* FILTER BAR */}
      <View style={styles.filterBar}>
        <TouchableOpacity
          style={styles.datePickerBtn}
          onPress={() => setDatePickerVisible(true)}
          activeOpacity={0.8}
        >
          <Feather name="calendar" size={15} color="#0047AB" />
          <Text style={styles.datePickerText} numberOfLines={1}>
            {formatReadable(selectedDate)}
          </Text>
        </TouchableOpacity>

        <View style={styles.searchBox}>
          <Feather name="search" size={15} color="#64748B" />
          <TextInput
            style={styles.searchInput}
            value={search}
            onChangeText={setSearch}
            placeholder="Search executive..."
            placeholderTextColor="#94A3B8"
          />
          {Boolean(search) && (
            <TouchableOpacity onPress={() => setSearch('')}>
              <Feather name="x-circle" size={15} color="#94A3B8" />
            </TouchableOpacity>
          )}
        </View>

        <TouchableOpacity style={styles.goBtn} onPress={() => loadData(true)} activeOpacity={0.8}>
          <Feather name="refresh-cw" size={16} color="#FFFFFF" />
        </TouchableOpacity>
      </View>

      {/* 2x2 KPI GRID */}
      <View style={styles.kpiGrid}>
        {kpiCards.map((k) => (
          <View key={k.label} style={[styles.kpiCard, { borderLeftColor: k.color }]}>
            <View style={styles.kpiTop}>
              <Text style={styles.kpiLabel}>{k.label}</Text>
              <View style={[styles.kpiIcon, { backgroundColor: k.bg }]}>
                <Feather name={k.icon} size={13} color={k.color} />
              </View>
            </View>
            <Text style={[styles.kpiVal, { color: k.color }]}>
              ₹{k.value.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}
            </Text>
          </View>
        ))}
      </View>

      <OfflineBanner isOffline={!isOnline} />

      {loading ? (
        <LoadingState message="Loading Collection DSR..." />
      ) : errorMsg ? (
        <ErrorState message={errorMsg} onRetry={() => loadData(false)} />
      ) : (
        <FlatList
          data={filteredRows}
          keyExtractor={(_, idx) => String(idx)}
          contentContainerStyle={{ padding: 14, paddingBottom: 40, flexGrow: 1 }}
          refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => loadData(true)} />}
          ListEmptyComponent={
            <EmptyState
              iconName="receipt-outline"
              title={`No Collection DSR for ${selectedDate}`}
              subtitle="Pull down to refresh or choose another date."
              actionLabel="Refresh"
              onAction={() => loadData(true)}
            />
          }
          renderItem={({ item, index }) => (
            <View style={styles.card}>
              <View style={styles.cardHeader}>
                <View style={styles.srBadge}>
                  <Text style={styles.srBadgeText}>{index + 1}</Text>
                </View>
                <Text style={styles.execName} numberOfLines={1}>
                  {item.sales_exec || item.sales_executive || item.user_name || 'Executive'}
                </Text>
                <View style={styles.todayPill}>
                  <Text style={styles.todayAmt}>₹{Number(item.today_amt || 0).toFixed(2)}</Text>
                </View>
              </View>

              <View style={styles.metricsBox}>
                <View style={styles.metricCell}>
                  <Text style={styles.metricLabel}>Prev</Text>
                  <Text style={styles.metricVal}>₹{Number(item.prev_amt || 0).toFixed(2)}</Text>
                </View>
                <View style={styles.metricCell}>
                  <Text style={styles.metricLabel}>Cash</Text>
                  <Text style={[styles.metricVal, { color: '#059669' }]}>₹{Number(item.cash || 0).toFixed(2)}</Text>
                </View>
                <View style={styles.metricCell}>
                  <Text style={styles.metricLabel}>Online</Text>
                  <Text style={[styles.metricVal, { color: '#2563EB' }]}>₹{Number(item.cheque_online || 0).toFixed(2)}</Text>
                </View>
                <View style={styles.metricCell}>
                  <Text style={styles.metricLabel}>Credit</Text>
                  <Text style={[styles.metricVal, { color: '#D97706' }]}>₹{Number(item.credit || 0).toFixed(2)}</Text>
                </View>
              </View>

              {headers.some((h) => h.key.startsWith('denom_')) && (
                <View style={styles.denomWrap}>
                  {headers
                    .filter((h) => h.key.startsWith('denom_') && Number(item[h.key] || 0) > 0)
                    .map((h) => (
                      <View key={h.key} style={styles.denomChip}>
                        <Text style={styles.denomText}>
                          {h.label}: {item[h.key]}
                        </Text>
                      </View>
                    ))}
                </View>
              )}
            </View>
          )}
        />
      )}

      <CalendarPickerModal
        visible={datePickerVisible}
        onClose={() => setDatePickerVisible(false)}
        selectedDate={selectedDate}
        onSelectDate={(ymd) => setSelectedDate(ymd)}
        title="Select DSR Date"
      />
    </SafeAreaView>
  );
};

const styles = StyleSheet.create({
  safeArea: { flex: 1, backgroundColor: '#F1F5F9' },
  header: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: 16,
    paddingBottom: 16,
    gap: 12,
    borderBottomLeftRadius: 22,
    borderBottomRightRadius: 22,
  },
  backBtn: {
    width: 40,
    height: 40,
    borderRadius: 20,
    backgroundColor: '#FFFFFF',
    justifyContent: 'center',
    alignItems: 'center',
  },
  headerTitle: { color: '#FFFFFF', fontSize: 18, fontWeight: '700' },
  headerSub: { color: 'rgba(255,255,255,0.8)', fontSize: 11, marginTop: 1 },
  dayBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: 999,
  },
  dayBtnText: { color: '#FFFFFF', fontSize: 12, fontWeight: '700' },
  filterBar: {
    flexDirection: 'row',
    gap: 8,
    paddingHorizontal: 14,
    paddingTop: 12,
    paddingBottom: 6,
  },
  datePickerBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: '#EFF6FF',
    borderWidth: 1,
    borderColor: '#BFDBFE',
    borderRadius: 12,
    paddingHorizontal: 11,
    paddingVertical: 10,
  },
  datePickerText: { fontSize: 12, fontWeight: '700', color: '#0047AB' },
  searchBox: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: '#FFFFFF',
    borderWidth: 1,
    borderColor: '#E2E8F0',
    borderRadius: 12,
    paddingHorizontal: 10,
  },
  searchInput: { flex: 1, fontSize: 13, color: '#0E204E', paddingVertical: 8 },
  goBtn: {
    backgroundColor: '#0047AB',
    paddingHorizontal: 13,
    borderRadius: 12,
    alignItems: 'center',
    justifyContent: 'center',
  },
  kpiGrid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    paddingHorizontal: 14,
    paddingTop: 8,
    gap: 8,
  },
  kpiCard: {
    width: '48.8%',
    backgroundColor: '#FFFFFF',
    borderRadius: 12,
    padding: 10,
    borderLeftWidth: 4,
    borderWidth: 1,
    borderColor: '#E2E8F0',
    ...Shadows.card,
  },
  kpiTop: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  kpiIcon: { width: 24, height: 24, borderRadius: 7, justifyContent: 'center', alignItems: 'center' },
  kpiLabel: { fontSize: 11, color: '#64748B', fontWeight: '600' },
  kpiVal: { fontSize: 14, fontWeight: '800', marginTop: 4 },
  card: {
    backgroundColor: '#FFFFFF',
    borderRadius: 16,
    padding: 14,
    marginBottom: 10,
    borderWidth: 1,
    borderColor: '#E2E8F0',
    ...Shadows.card,
  },
  cardHeader: { flexDirection: 'row', alignItems: 'center', gap: 8 },
  srBadge: {
    width: 24,
    height: 24,
    borderRadius: 12,
    backgroundColor: '#EFF6FF',
    justifyContent: 'center',
    alignItems: 'center',
  },
  srBadgeText: { fontSize: 11, fontWeight: '700', color: '#0047AB' },
  execName: { fontSize: 14, fontWeight: '700', color: '#0E204E', flex: 1 },
  todayPill: {
    backgroundColor: '#EFF6FF',
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 999,
  },
  todayAmt: { fontSize: 13, fontWeight: '800', color: '#0047AB' },
  metricsBox: {
    flexDirection: 'row',
    backgroundColor: '#F8FAFC',
    borderRadius: 10,
    padding: 8,
    marginTop: 10,
    gap: 6,
  },
  metricCell: { flex: 1, alignItems: 'center' },
  metricLabel: { fontSize: 10, color: '#64748B', fontWeight: '500' },
  metricVal: { fontSize: 12, fontWeight: '700', color: '#0E204E', marginTop: 2 },
  denomWrap: { flexDirection: 'row', flexWrap: 'wrap', gap: 6, marginTop: 8 },
  denomChip: { backgroundColor: '#F1F5F9', paddingHorizontal: 8, paddingVertical: 3, borderRadius: 6 },
  denomText: { fontSize: 11, color: '#334155', fontWeight: '600' },
});

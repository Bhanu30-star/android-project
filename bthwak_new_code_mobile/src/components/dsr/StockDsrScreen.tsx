import React, { useState, useEffect, useCallback, useMemo } from 'react';
import {
  View,
  Text,
  StyleSheet,
  TouchableOpacity,
  FlatList,
  ScrollView,
  TextInput,
  Alert,
  RefreshControl,
} from 'react-native';
import { SafeAreaView, useSafeAreaInsets } from 'react-native-safe-area-context';
import { LinearGradient } from 'expo-linear-gradient';
import { useRouter } from 'expo-router';
import { Feather, Ionicons } from '@expo/vector-icons';
import { formatYmd, formatReadable } from '@/utils/dateUtils';
import { useNetworkStatus } from '@/hooks/useNetworkStatus';
import { OfflineBanner } from '@/components/common/OfflineBanner';
import { LoadingState, ErrorState, EmptyState } from '@/components/common/StateView';
import { CalendarPickerModal } from '@/components/common/CalendarPickerModal';
import { getStockDsrApi, dayOpenDsrApi, dayEndDsrApi } from '@/api/dsr';
import { Shadows } from '@/theme';

export const StockDsrScreen: React.FC = () => {
  const router = useRouter();
  const insets = useSafeAreaInsets();
  const isOnline = useNetworkStatus();
  const todayYmd = useMemo(() => formatYmd(new Date()), []);
  const [selectedDate, setSelectedDate] = useState(todayYmd);
  const [datePickerVisible, setDatePickerVisible] = useState(false);
  const [viewMode, setViewMode] = useState<'cards' | 'table'>('cards');
  const [search, setSearch] = useState('');
  const [headers, setHeaders] = useState<string[]>([]);
  const [rows, setRows] = useState<Record<string, any>[]>([]);
  const [dayOpen, setDayOpen] = useState(false);
  const [dayEnd, setDayEnd] = useState(false);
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
        const res = await getStockDsrApi(selectedDate);
        setHeaders(res.headers);
        setRows(res.data);
        setDayOpen(res.day_open);
        setDayEnd(res.day_end);
      } catch (err: any) {
        setErrorMsg(err?.message || 'Unable to load Stock DSR. Please try again.');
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
      isOpening ? 'Confirm Day Open' : 'Confirm Day End',
      `Are you sure you want to ${isOpening ? 'OPEN' : 'END'} Stock DSR for ${selectedDate}?`,
      [
        { text: 'Cancel', style: 'cancel' },
        {
          text: isOpening ? 'Open Day' : 'End Day',
          style: isOpening ? 'default' : 'destructive',
          onPress: async () => {
            setActionLoading(true);
            try {
              const msg = isOpening
                ? await dayOpenDsrApi(selectedDate)
                : await dayEndDsrApi(selectedDate);
              Alert.alert('Success', msg);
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
    return rows.filter((r) => JSON.stringify(r).toLowerCase().includes(q));
  }, [rows, search]);

  const isToday = selectedDate === todayYmd;
  const tableColumns = useMemo(() => {
    if (headers.length > 0) return headers;
    if (filteredRows.length > 0) return Object.keys(filteredRows[0]);
    return [];
  }, [headers, filteredRows]);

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
          <Text style={styles.headerTitle}>Stock DSR</Text>
          <Text style={styles.headerSub}>Daily Stock Opening & Closing Report</Text>
        </View>
        <View style={{ flexDirection: 'row', gap: 6, alignItems: 'center' }}>
          {isToday && !dayOpen && (
            <TouchableOpacity
              style={[styles.dayBtn, { backgroundColor: '#16A34A' }]}
              disabled={actionLoading}
              onPress={() => handleDayAction('open')}
              activeOpacity={0.85}
            >
              <Feather name="unlock" size={13} color="#FFFFFF" />
              <Text style={styles.dayBtnText}>Day Open</Text>
            </TouchableOpacity>
          )}
          {isToday && dayOpen && !dayEnd && (
            <TouchableOpacity
              style={[styles.dayBtn, { backgroundColor: '#DC2626' }]}
              disabled={actionLoading}
              onPress={() => handleDayAction('end')}
              activeOpacity={0.85}
            >
              <Feather name="lock" size={13} color="#FFFFFF" />
              <Text style={styles.dayBtnText}>Day End</Text>
            </TouchableOpacity>
          )}
        </View>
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
            placeholder="Search product / executive..."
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

      {/* STATUS & VIEW TOGGLE STRIP */}
      <View style={styles.statusRow}>
        <View style={[styles.statusCard, { borderLeftColor: dayOpen ? '#16A34A' : '#94A3B8' }]}>
          <Text style={styles.statusLabel}>Day Open</Text>
          <Text style={[styles.statusVal, { color: dayOpen ? '#16A34A' : '#64748B' }]}>
            {dayOpen ? 'OPEN' : 'NO'}
          </Text>
        </View>
        <View style={[styles.statusCard, { borderLeftColor: dayEnd ? '#0047AB' : '#D97706' }]}>
          <Text style={styles.statusLabel}>Day End</Text>
          <Text style={[styles.statusVal, { color: dayEnd ? '#0047AB' : '#D97706' }]}>
            {dayEnd ? 'CLOSED' : 'PENDING'}
          </Text>
        </View>
        <View style={[styles.statusCard, { borderLeftColor: '#7C3AED' }]}>
          <Text style={styles.statusLabel}>Total Rows</Text>
          <Text style={[styles.statusVal, { color: '#7C3AED' }]}>{filteredRows.length}</Text>
        </View>
        <TouchableOpacity
          style={styles.viewToggleBtn}
          onPress={() => setViewMode((v) => (v === 'cards' ? 'table' : 'cards'))}
          activeOpacity={0.8}
        >
          <Ionicons
            name={viewMode === 'cards' ? 'grid-outline' : 'list-outline'}
            size={16}
            color="#0047AB"
          />
          <Text style={styles.viewToggleText}>{viewMode === 'cards' ? 'Table' : 'Cards'}</Text>
        </TouchableOpacity>
      </View>

      <OfflineBanner isOffline={!isOnline} />

      {loading ? (
        <LoadingState message="Loading Stock DSR..." />
      ) : errorMsg ? (
        <ErrorState message={errorMsg} onRetry={() => loadData(false)} />
      ) : filteredRows.length === 0 ? (
        <EmptyState
          iconName="cube-outline"
          title={`No Stock DSR for ${selectedDate}`}
          subtitle="Pull down to refresh or select another date."
          actionLabel="Refresh"
          onAction={() => loadData(true)}
        />
      ) : viewMode === 'table' ? (
        <ScrollView
          style={{ flex: 1 }}
          contentContainerStyle={{ padding: 14, paddingBottom: 40 }}
          refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => loadData(true)} />}
        >
          <ScrollView horizontal showsHorizontalScrollIndicator>
            <View style={styles.tableBox}>
              <View style={styles.tableHeaderRow}>
                <Text style={[styles.tableHeaderCell, { width: 42 }]}>#</Text>
                {tableColumns.map((col) => (
                  <Text key={col} style={styles.tableHeaderCell}>
                    {col.replace(/_/g, ' ')}
                  </Text>
                ))}
              </View>
              {filteredRows.map((row, idx) => (
                <View
                  key={idx}
                  style={[styles.tableDataRow, idx % 2 === 1 && { backgroundColor: '#F8FAFC' }]}
                >
                  <Text style={[styles.tableDataCell, { width: 42, fontWeight: '700' }]}>
                    {idx + 1}
                  </Text>
                  {tableColumns.map((col) => (
                    <Text key={col} style={styles.tableDataCell} numberOfLines={2}>
                      {String(row[col] ?? 0)}
                    </Text>
                  ))}
                </View>
              ))}
            </View>
          </ScrollView>
        </ScrollView>
      ) : (
        <FlatList
          data={filteredRows}
          keyExtractor={(_, idx) => String(idx)}
          contentContainerStyle={{ padding: 14, paddingBottom: 40, flexGrow: 1 }}
          refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => loadData(true)} />}
          renderItem={({ item, index }) => {
            const keys = tableColumns;
            const titleKey = keys[0];
            const restKeys = keys.slice(1);
            return (
              <View style={styles.card}>
                <View style={styles.cardHeaderRow}>
                  <View style={styles.srBadge}>
                    <Text style={styles.srBadgeText}>{index + 1}</Text>
                  </View>
                  <Text style={styles.cardTitle} numberOfLines={2}>
                    {String(item[titleKey] ?? item.product_name ?? item.sales_executive ?? 'Row')}
                  </Text>
                </View>
                <View style={styles.kvWrap}>
                  {restKeys.map((k) => (
                    <View key={k} style={styles.kvChip}>
                      <Text style={styles.kvLabel}>{k.replace(/_/g, ' ')}</Text>
                      <Text style={styles.kvVal}>{String(item[k] ?? 0)}</Text>
                    </View>
                  ))}
                </View>
              </View>
            );
          }}
        />
      )}

      <CalendarPickerModal
        visible={datePickerVisible}
        onClose={() => setDatePickerVisible(false)}
        selectedDate={selectedDate}
        onSelectDate={(ymd) => setSelectedDate(ymd)}
        title="Select Stock DSR Date"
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
    paddingBottom: 8,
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
  statusRow: {
    flexDirection: 'row',
    paddingHorizontal: 14,
    gap: 6,
    alignItems: 'center',
  },
  statusCard: {
    flex: 1,
    backgroundColor: '#FFFFFF',
    borderRadius: 10,
    paddingVertical: 8,
    paddingHorizontal: 8,
    borderLeftWidth: 3,
    borderWidth: 1,
    borderColor: '#E2E8F0',
  },
  statusLabel: { fontSize: 10, color: '#64748B', fontWeight: '600' },
  statusVal: { fontSize: 12, fontWeight: '800', marginTop: 2 },
  viewToggleBtn: {
    backgroundColor: '#EFF6FF',
    borderRadius: 10,
    paddingVertical: 9,
    paddingHorizontal: 10,
    borderWidth: 1,
    borderColor: '#BFDBFE',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 2,
  },
  viewToggleText: { fontSize: 10, fontWeight: '700', color: '#0047AB' },
  card: {
    backgroundColor: '#FFFFFF',
    borderRadius: 16,
    padding: 14,
    marginBottom: 10,
    borderWidth: 1,
    borderColor: '#E2E8F0',
    ...Shadows.card,
  },
  cardHeaderRow: { flexDirection: 'row', alignItems: 'center', gap: 8, marginBottom: 10 },
  srBadge: {
    width: 24,
    height: 24,
    borderRadius: 12,
    backgroundColor: '#EFF6FF',
    justifyContent: 'center',
    alignItems: 'center',
  },
  srBadgeText: { fontSize: 11, fontWeight: '700', color: '#0047AB' },
  cardTitle: { flex: 1, fontSize: 14, fontWeight: '700', color: '#0E204E' },
  kvWrap: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  kvChip: {
    backgroundColor: '#F8FAFC',
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: 10,
    borderWidth: 1,
    borderColor: '#E2E8F0',
    minWidth: '30%',
  },
  kvLabel: { fontSize: 10, color: '#64748B', textTransform: 'capitalize' },
  kvVal: { fontSize: 13, fontWeight: '700', color: '#0E204E', marginTop: 1 },
  tableBox: {
    backgroundColor: '#FFFFFF',
    borderRadius: 14,
    overflow: 'hidden',
    borderWidth: 1,
    borderColor: '#E2E8F0',
    ...Shadows.card,
  },
  tableHeaderRow: {
    flexDirection: 'row',
    backgroundColor: '#0E204E',
    paddingVertical: 10,
    paddingHorizontal: 8,
  },
  tableHeaderCell: {
    width: 115,
    fontSize: 11,
    fontWeight: '700',
    color: '#FFFFFF',
    textTransform: 'capitalize',
    paddingHorizontal: 6,
  },
  tableDataRow: {
    flexDirection: 'row',
    paddingVertical: 9,
    paddingHorizontal: 8,
    borderBottomWidth: 1,
    borderBottomColor: '#F1F5F9',
  },
  tableDataCell: {
    width: 115,
    fontSize: 12,
    color: '#1E293B',
    paddingHorizontal: 6,
  },
});

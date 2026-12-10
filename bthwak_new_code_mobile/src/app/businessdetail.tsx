import React, { useEffect, useState } from 'react';
import {
  ActivityIndicator,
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
  fetchBusinessLowStockApi,
  fetchBusinessPeriodSaleApi,
  fetchBusinessSaleDetailsApi,
  fetchBusinessStockDetailsApi,
  fetchBusinessStockListApi,
  fetchBusinessSummaryApi,
  type BusinessPeriodSaleRow,
  type BusinessSaleUser,
  type BusinessStockRow,
  type BusinessSummaryBlock,
  type BusinessSummaryResponse,
} from '@/api/business';
import { HomeBackgroundDecorations } from '@/components/dashboard/HomeBackgroundDecorations';

type BusinessTab = 'stock' | 'sales' | 'target' | 'low-stock' | 'ftd';

const TABS: { key: BusinessTab; label: string; icon: keyof typeof Feather.glyphMap }[] = [
  { key: 'stock', label: 'Stock', icon: 'box' },
  { key: 'sales', label: 'Sales Executive', icon: 'users' },
  { key: 'target', label: 'Purchase Sale Target', icon: 'target' },
  { key: 'low-stock', label: 'Low Stock List', icon: 'alert-triangle' },
  { key: 'ftd', label: 'FTD / MTD / YTD Sale', icon: 'bar-chart-2' },
];

function formatMoney(val: number | string | undefined): string {
  return `₹${Number(val || 0).toLocaleString('en-IN')}`;
}

function StockCardList({
  rows,
  emptyTitle,
  highlightLow = false,
}: {
  rows: BusinessStockRow[];
  emptyTitle: string;
  highlightLow?: boolean;
}) {
  if (rows.length === 0) {
    return (
      <View style={styles.emptyCard}>
        <Feather name="inbox" size={24} color="#0047AB" />
        <Text style={styles.emptyTitle}>{emptyTitle}</Text>
      </View>
    );
  }

  return (
    <View style={{ gap: 10 }}>
      {rows.map((item, idx) => (
        <View
          key={`${item.productName}-${idx}`}
          style={[
            styles.itemCard,
            highlightLow && { borderLeftWidth: 4, borderLeftColor: '#EA580C' },
          ]}
        >
          <View style={styles.itemHeader}>
            <Text style={styles.itemTitle}>{item.productName || '--'}</Text>
            <View style={styles.typeBadge}>
              <Text style={styles.typeBadgeText}>{item.product_type || '--'}</Text>
            </View>
          </View>
          <View style={styles.stockMetricsRow}>
            <View style={styles.stockMetricCell}>
              <Text style={styles.stockMetricLabel}>Closing Stock</Text>
              <Text style={styles.stockMetricValue}>{item.closingQty ?? 0}</Text>
            </View>
            <View style={styles.stockMetricCell}>
              <Text style={styles.stockMetricLabel}>FSE Stock</Text>
              <Text style={styles.stockMetricValue}>{item.fseStock ?? 0}</Text>
            </View>
            <View style={styles.stockMetricCell}>
              <Text style={styles.stockMetricLabel}>Total Available</Text>
              <Text style={[styles.stockMetricValue, { color: '#0047AB' }]}>
                {item.total_stock ?? 0}
              </Text>
            </View>
          </View>
        </View>
      ))}
    </View>
  );
}

function SummaryGrid({ block }: { block?: BusinessSummaryBlock }) {
  return (
    <View style={styles.summaryGrid}>
      <View style={[styles.summaryCard, { borderLeftColor: '#0047AB' }]}>
        <Text style={styles.summaryLabel}>Purchase Invoice</Text>
        <Text style={[styles.summaryValue, { color: '#0047AB' }]}>
          {block?.purchaseInvoice ?? 0}
        </Text>
      </View>
      <View style={[styles.summaryCard, { borderLeftColor: '#16A34A' }]}>
        <Text style={styles.summaryLabel}>Sale Invoice</Text>
        <Text style={[styles.summaryValue, { color: '#15803D' }]}>
          {block?.saleInvoice ?? 0}
        </Text>
      </View>
      <View style={[styles.summaryCard, { borderLeftColor: '#FF6E00' }]}>
        <Text style={styles.summaryLabel}>Purchase Amount</Text>
        <Text style={[styles.summaryValue, { color: '#C2410C' }]}>
          {formatMoney(block?.purchaseAmount)}
        </Text>
      </View>
      <View style={[styles.summaryCard, { borderLeftColor: '#7C3AED' }]}>
        <Text style={styles.summaryLabel}>Sale Amount</Text>
        <Text style={[styles.summaryValue, { color: '#6D28D9' }]}>
          {formatMoney(block?.saleAmount)}
        </Text>
      </View>
    </View>
  );
}

function PeriodSaleSection({
  title,
  accent,
  rows,
}: {
  title: string;
  accent: string;
  rows: BusinessPeriodSaleRow[];
}) {
  return (
    <View style={styles.card}>
      <View style={styles.sectionHeaderRow}>
        <View style={[styles.sectionDot, { backgroundColor: accent }]} />
        <Text style={styles.sectionTitle}>{title}</Text>
      </View>
      {rows.length === 0 ? (
        <Text style={styles.mutedText}>No sale records found.</Text>
      ) : (
        <View style={styles.tableBox}>
          <View style={styles.tableHeader}>
            <Text style={[styles.tableHeaderText, { flex: 1 }]}>Product Name</Text>
            <Text style={styles.tableHeaderText}>Quantity</Text>
          </View>
          {rows.map((r, idx) => (
            <View
              key={`${r.product_name}-${idx}`}
              style={[
                styles.tableRow,
                idx === rows.length - 1 && { borderBottomWidth: 0 },
              ]}
            >
              <Text style={[styles.tableCell, { flex: 1 }]}>
                {r.product_name || '--'}
              </Text>
              <Text style={styles.tableQtyCell}>{r.quantity ?? 0}</Text>
            </View>
          ))}
        </View>
      )}
    </View>
  );
}

export default function BusinessDetailScreen() {
  const router = useRouter();
  const [activeTab, setActiveTab] = useState<BusinessTab>('stock');
  const [search, setSearch] = useState('');
  const [refreshTick, setRefreshTick] = useState(0);

  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [errorMsg, setErrorMsg] = useState('');

  const [stockRows, setStockRows] = useState<BusinessStockRow[]>([]);
  const [saleUsers, setSaleUsers] = useState<BusinessSaleUser[]>([]);
  const [saleRows, setSaleRows] = useState<Record<string, any>[]>([]);
  const [execStockRows, setExecStockRows] = useState<BusinessStockRow[]>([]);
  const [summaryData, setSummaryData] = useState<BusinessSummaryResponse>({});
  const [lowStockRows, setLowStockRows] = useState<BusinessStockRow[]>([]);
  const [ftdRows, setFtdRows] = useState<BusinessPeriodSaleRow[]>([]);
  const [mtdRows, setMtdRows] = useState<BusinessPeriodSaleRow[]>([]);
  const [ytdRows, setYtdRows] = useState<BusinessPeriodSaleRow[]>([]);

  useEffect(() => {
    let active = true;
    const run = async () => {
      try {
        setErrorMsg('');
        if (activeTab === 'stock') {
          const res = await fetchBusinessStockListApi(search);
          if (active) setStockRows(res.stock_list);
        } else if (activeTab === 'sales') {
          const [saleRes, stockRes] = await Promise.all([
            fetchBusinessSaleDetailsApi(search),
            fetchBusinessStockDetailsApi(search),
          ]);
          if (active) {
            setSaleUsers(saleRes.users);
            setSaleRows(saleRes.rows);
            setExecStockRows(stockRes.rows);
          }
        } else if (activeTab === 'target') {
          const res = await fetchBusinessSummaryApi();
          if (active) setSummaryData(res);
        } else if (activeTab === 'low-stock') {
          const res = await fetchBusinessLowStockApi(search);
          if (active) setLowStockRows(res.rows);
        } else {
          const [ftdRes, mtdRes, ytdRes] = await Promise.all([
            fetchBusinessPeriodSaleApi('ftd', search),
            fetchBusinessPeriodSaleApi('mtd', search),
            fetchBusinessPeriodSaleApi('ytd', search),
          ]);
          if (active) {
            setFtdRows(ftdRes.data);
            setMtdRows(mtdRes.data);
            setYtdRows(ytdRes.data);
          }
        }
      } catch (err: unknown) {
        if (active) {
          setErrorMsg(
            err instanceof Error ? err.message : 'Failed to load business details'
          );
        }
      } finally {
        if (active) {
          setLoading(false);
          setRefreshing(false);
        }
      }
    };

    void run();
    return () => {
      active = false;
    };
  }, [activeTab, search, refreshTick]);

  const triggerRefresh = () => {
    setRefreshing(true);
    setRefreshTick((t) => t + 1);
  };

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
              Business <Text style={{ color: '#FF6E00' }}>Details</Text>
            </Text>
          </View>
          <TouchableOpacity
            onPress={triggerRefresh}
            style={styles.refreshIconBtn}
            activeOpacity={0.7}
          >
            <Feather name="refresh-cw" size={17} color="#0047AB" />
          </TouchableOpacity>
        </View>

        {/* Tabs */}
        <View style={styles.tabsContainer}>
          <ScrollView
            horizontal
            showsHorizontalScrollIndicator={false}
            contentContainerStyle={styles.tabsRow}
          >
            {TABS.map((t) => {
              const active = activeTab === t.key;
              return (
                <TouchableOpacity
                  key={t.key}
                  onPress={() => {
                    if (t.key !== activeTab) {
                      setLoading(true);
                      setActiveTab(t.key);
                    }
                  }}
                  style={[
                    styles.tabPill,
                    active ? styles.tabPillActive : styles.tabPillInactive,
                  ]}
                  activeOpacity={0.8}
                >
                  <Feather
                    name={t.icon}
                    size={13}
                    color={active ? '#FFFFFF' : '#0E204E'}
                  />
                  <Text
                    style={[
                      styles.tabPillText,
                      active ? styles.tabTextActive : styles.tabTextInactive,
                    ]}
                  >
                    {t.label}
                  </Text>
                </TouchableOpacity>
              );
            })}
          </ScrollView>
        </View>

        <ScrollView
          style={styles.scrollView}
          contentContainerStyle={styles.scrollContent}
          showsVerticalScrollIndicator={false}
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={triggerRefresh}
              colors={['#0047AB', '#FF6E00']}
              tintColor="#0047AB"
            />
          }
        >
          {activeTab !== 'target' && (
            <View style={styles.searchWrap}>
              <Feather name="search" size={16} color="#8FA0B8" />
              <TextInput
                value={search}
                onChangeText={setSearch}
                placeholder="Search product..."
                placeholderTextColor="#8FA0B8"
                style={styles.searchInput}
              />
              {Boolean(search) && (
                <TouchableOpacity onPress={() => setSearch('')}>
                  <Feather name="x" size={16} color="#8FA0B8" />
                </TouchableOpacity>
              )}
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
              <Text style={styles.mutedText}>Loading business details...</Text>
            </View>
          ) : (
            <>
              {/* TAB 1: STOCK */}
              {activeTab === 'stock' && (
                <View style={{ gap: 12 }}>
                  <Text style={styles.sectionHeading}>Stock List</Text>
                  <StockCardList
                    rows={stockRows}
                    emptyTitle="No stock records found"
                  />
                </View>
              )}

              {/* TAB 2: SALES EXECUTIVE */}
              {activeTab === 'sales' && (
                <View style={{ gap: 16 }}>
                  <View style={styles.card}>
                    <Text style={styles.sectionHeading}>Sale Details</Text>
                    {saleRows.length === 0 ? (
                      <Text style={styles.mutedText}>
                        No executive sale details found.
                      </Text>
                    ) : (
                      <View style={{ gap: 10 }}>
                        {saleRows.map((row, idx) => (
                          <View key={idx} style={styles.itemCard}>
                            <Text style={styles.itemTitle}>
                              {row.product_name || '--'}
                            </Text>
                            <View style={styles.execWrap}>
                              {saleUsers.map((u) => {
                                const key = `${u.userName} ${u.userPhone}`;
                                return (
                                  <View key={key} style={styles.execChip}>
                                    <Text style={styles.execName}>
                                      {u.userName}
                                    </Text>
                                    <Text style={styles.execQty}>
                                      {row[key] ?? 0}
                                    </Text>
                                  </View>
                                );
                              })}
                            </View>
                          </View>
                        ))}
                      </View>
                    )}
                  </View>

                  <View style={{ gap: 10 }}>
                    <Text style={styles.sectionHeading}>Stock Details</Text>
                    <StockCardList
                      rows={execStockRows}
                      emptyTitle="No stock details found"
                    />
                  </View>
                </View>
              )}

              {/* TAB 3: PURCHASE SALE TARGET */}
              {activeTab === 'target' && (
                <View style={{ gap: 14 }}>
                  <View style={styles.summarySection}>
                    <View
                      style={[
                        styles.summaryStrip,
                        { backgroundColor: '#EEF2FF' },
                      ]}
                    >
                      <Text
                        style={[styles.summaryStripTitle, { color: '#3730A3' }]}
                      >
                        FTD SUMMARY
                      </Text>
                      <TouchableOpacity
                        onPress={triggerRefresh}
                        style={styles.reloadPill}
                      >
                        <Text style={styles.reloadPillText}>Reload</Text>
                      </TouchableOpacity>
                    </View>
                    <SummaryGrid block={summaryData.ftd} />
                  </View>

                  <View style={styles.summarySection}>
                    <View
                      style={[
                        styles.summaryStrip,
                        { backgroundColor: '#ECFDF5' },
                      ]}
                    >
                      <Text
                        style={[styles.summaryStripTitle, { color: '#065F46' }]}
                      >
                        MTD SUMMARY
                      </Text>
                      <Ionicons
                        name="trending-up"
                        size={16}
                        color="#059669"
                      />
                    </View>
                    <SummaryGrid block={summaryData.mtd} />
                  </View>
                </View>
              )}

              {/* TAB 4: LOW STOCK LIST */}
              {activeTab === 'low-stock' && (
                <View style={{ gap: 12 }}>
                  <Text style={styles.sectionHeading}>Low Stock List</Text>
                  <StockCardList
                    rows={lowStockRows}
                    emptyTitle="No low stock items"
                    highlightLow
                  />
                </View>
              )}

              {/* TAB 5: FTD / MTD / YTD SALE */}
              {activeTab === 'ftd' && (
                <View style={{ gap: 14 }}>
                  <PeriodSaleSection title="FTD" accent="#0047AB" rows={ftdRows} />
                  <PeriodSaleSection title="MTD" accent="#16A34A" rows={mtdRows} />
                  <PeriodSaleSection title="YTD" accent="#FF6E00" rows={ytdRows} />
                </View>
              )}
            </>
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
    backgroundColor: 'rgba(255,255,255,0.94)',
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
  tabsContainer: {
    backgroundColor: 'rgba(255,255,255,0.9)',
    borderBottomWidth: 1,
    borderBottomColor: '#E2E8F0',
    paddingVertical: 10,
  },
  tabsRow: { paddingHorizontal: 16, gap: 8 },
  tabPill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    paddingHorizontal: 13,
    paddingVertical: 8,
    borderRadius: 999,
    borderWidth: 1,
  },
  tabPillActive: { backgroundColor: '#0047AB', borderColor: '#0047AB' },
  tabPillInactive: { backgroundColor: '#FFFFFF', borderColor: '#DFE7F2' },
  tabPillText: { fontSize: 12, fontFamily: 'PlusJakartaSans_700Bold' },
  tabTextActive: { color: '#FFFFFF' },
  tabTextInactive: { color: '#0E204E' },
  scrollView: { flex: 1 },
  scrollContent: { padding: 16, paddingBottom: 36, gap: 14 },
  searchWrap: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    backgroundColor: '#FFFFFF',
    borderWidth: 1,
    borderColor: '#E2E8F0',
    borderRadius: 12,
    paddingHorizontal: 12,
    height: 42,
  },
  searchInput: {
    flex: 1,
    fontSize: 13,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#0E204E',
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
  sectionHeading: {
    fontSize: 16,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0E204E',
  },
  card: {
    backgroundColor: '#FFFFFF',
    borderRadius: 16,
    padding: 14,
    borderWidth: 1,
    borderColor: '#E2E8F0',
    gap: 12,
  },
  emptyCard: {
    backgroundColor: '#FFFFFF',
    borderRadius: 16,
    padding: 26,
    borderWidth: 1,
    borderColor: '#E2E8F0',
    alignItems: 'center',
    gap: 8,
  },
  emptyTitle: {
    fontSize: 14,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0E204E',
  },
  mutedText: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#5A6B87',
    textAlign: 'center',
  },
  itemCard: {
    backgroundColor: '#FFFFFF',
    borderRadius: 14,
    padding: 13,
    borderWidth: 1,
    borderColor: '#E2E8F0',
    gap: 10,
  },
  itemHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    gap: 8,
  },
  itemTitle: {
    flex: 1,
    fontSize: 14,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0E204E',
  },
  typeBadge: {
    backgroundColor: '#EFF6FF',
    paddingHorizontal: 9,
    paddingVertical: 3,
    borderRadius: 999,
  },
  typeBadgeText: {
    fontSize: 11,
    fontFamily: 'PlusJakartaSans_600SemiBold',
    color: '#0047AB',
  },
  stockMetricsRow: {
    flexDirection: 'row',
    backgroundColor: '#F8FAFC',
    borderRadius: 10,
    padding: 9,
    borderWidth: 1,
    borderColor: '#EEF2F7',
  },
  stockMetricCell: { flex: 1, alignItems: 'center', gap: 2 },
  stockMetricLabel: {
    fontSize: 10,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#5A6B87',
  },
  stockMetricValue: {
    fontSize: 13,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0E204E',
  },
  execWrap: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  execChip: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: '#F8FAFC',
    borderWidth: 1,
    borderColor: '#E2E8F0',
    borderRadius: 999,
    paddingHorizontal: 10,
    paddingVertical: 4,
  },
  execName: {
    fontSize: 11,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#5A6B87',
  },
  execQty: {
    fontSize: 11,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0E204E',
  },
  summarySection: {
    backgroundColor: '#FFFFFF',
    borderRadius: 16,
    borderWidth: 1,
    borderColor: '#E2E8F0',
    overflow: 'hidden',
  },
  summaryStrip: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 14,
    paddingVertical: 10,
  },
  summaryStripTitle: {
    fontSize: 13,
    fontFamily: 'PlusJakartaSans_700Bold',
  },
  reloadPill: {
    backgroundColor: '#EF4444',
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 999,
  },
  reloadPillText: {
    fontSize: 11,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#FFFFFF',
  },
  summaryGrid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 10,
    padding: 12,
  },
  summaryCard: {
    width: '48%',
    backgroundColor: '#F8FAFC',
    borderRadius: 12,
    padding: 12,
    borderWidth: 1,
    borderColor: '#E2E8F0',
    borderLeftWidth: 4,
    gap: 4,
  },
  summaryLabel: {
    fontSize: 11,
    fontFamily: 'PlusJakartaSans_600SemiBold',
    color: '#5A6B87',
  },
  summaryValue: {
    fontSize: 17,
    fontFamily: 'PlusJakartaSans_800ExtraBold',
  },
  sectionHeaderRow: { flexDirection: 'row', alignItems: 'center', gap: 8 },
  sectionDot: { width: 8, height: 8, borderRadius: 999 },
  sectionTitle: {
    fontSize: 15,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0E204E',
  },
  tableBox: {
    borderWidth: 1,
    borderColor: '#E2E8F0',
    borderRadius: 12,
    overflow: 'hidden',
  },
  tableHeader: {
    flexDirection: 'row',
    backgroundColor: '#EFF6FF',
    paddingHorizontal: 12,
    paddingVertical: 9,
    borderBottomWidth: 1,
    borderBottomColor: '#E2E8F0',
  },
  tableHeaderText: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0047AB',
  },
  tableRow: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: 12,
    paddingVertical: 10,
    borderBottomWidth: 1,
    borderBottomColor: '#EEF2F7',
    gap: 10,
  },
  tableCell: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_600SemiBold',
    color: '#0E204E',
  },
  tableQtyCell: {
    fontSize: 13,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0047AB',
  },
});

import React, { useEffect, useState, useCallback } from 'react';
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
import { SafeAreaView, useSafeAreaInsets } from 'react-native-safe-area-context';
import { LinearGradient } from 'expo-linear-gradient';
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
import { Shadows } from '@/theme';

type BusinessTab = 'stock' | 'sales' | 'target' | 'low-stock' | 'ftd';
type PeriodFilter = 'all' | 'ftd' | 'mtd' | 'ytd';
type ExecFilter = 'all' | 'sale' | 'stock';

const PAGE_SIZE = 25;

const TABS: { key: BusinessTab; label: string; icon: keyof typeof Feather.glyphMap }[] = [
  { key: 'stock', label: 'Stock', icon: 'box' },
  { key: 'sales', label: 'Sales Executive', icon: 'users' },
  { key: 'target', label: 'Purchase Sale Target', icon: 'target' },
  { key: 'low-stock', label: 'Low Stock List', icon: 'alert-triangle' },
  { key: 'ftd', label: 'FTD / MTD / YTD', icon: 'bar-chart-2' },
];

function formatMoney(val: number | string | undefined): string {
  return `₹${Number(val || 0).toLocaleString('en-IN')}`;
}

function StockCardList({
  rows,
  total,
  emptyTitle,
  highlightLow = false,
  loadingMore = false,
  onLoadMore,
}: {
  rows: BusinessStockRow[];
  total: number;
  emptyTitle: string;
  highlightLow?: boolean;
  loadingMore?: boolean;
  onLoadMore?: () => void;
}) {
  if (rows.length === 0) {
    return (
      <View style={styles.emptyCard}>
        <View style={styles.emptyIconCircle}>
          <Feather name="inbox" size={24} color="#0047AB" />
        </View>
        <Text style={styles.emptyTitle}>{emptyTitle}</Text>
        <Text style={styles.emptySub}>Try clearing search or pull down to refresh</Text>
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
            <View style={styles.srBadge}>
              <Text style={styles.srBadgeText}>{idx + 1}</Text>
            </View>
            <Text style={styles.itemTitle} numberOfLines={2}>
              {item.productName || '--'}
            </Text>
            <View style={[styles.typeBadge, highlightLow && { backgroundColor: '#FFF7ED' }]}>
              <Text style={[styles.typeBadgeText, highlightLow && { color: '#C2410C' }]}>
                {item.product_type || '--'}
              </Text>
            </View>
          </View>
          <View style={styles.stockMetricsRow}>
            <View style={styles.stockMetricCell}>
              <Text style={styles.stockMetricLabel}>Closing</Text>
              <Text style={styles.stockMetricValue}>{item.closingQty ?? 0}</Text>
            </View>
            <View style={styles.stockMetricDivider} />
            <View style={styles.stockMetricCell}>
              <Text style={styles.stockMetricLabel}>FSE Stock</Text>
              <Text style={styles.stockMetricValue}>{item.fseStock ?? 0}</Text>
            </View>
            <View style={styles.stockMetricDivider} />
            <View style={styles.stockMetricCell}>
              <Text style={styles.stockMetricLabel}>Total Available</Text>
              <Text
                style={[
                  styles.stockMetricValue,
                  { color: highlightLow ? '#EA580C' : '#0047AB' },
                ]}
              >
                {item.total_stock ?? 0}
              </Text>
            </View>
          </View>
        </View>
      ))}

      {rows.length < total && onLoadMore && (
        <TouchableOpacity
          style={styles.loadMoreBtn}
          onPress={onLoadMore}
          disabled={loadingMore}
          activeOpacity={0.8}
        >
          {loadingMore ? (
            <ActivityIndicator size="small" color="#0047AB" />
          ) : (
            <Text style={styles.loadMoreText}>
              Load More ({rows.length} of {total})
            </Text>
          )}
        </TouchableOpacity>
      )}
    </View>
  );
}

function SummaryGrid({ block }: { block?: BusinessSummaryBlock }) {
  const cards = [
    {
      label: 'Purchase Invoice',
      value: String(block?.purchaseInvoice ?? 0),
      color: '#0047AB',
      bg: '#EFF6FF',
      icon: 'trending-up' as const,
    },
    {
      label: 'Sale Invoice',
      value: String(block?.saleInvoice ?? 0),
      color: '#059669',
      bg: '#ECFDF5',
      icon: 'file-text' as const,
    },
    {
      label: 'Purchase Amount',
      value: formatMoney(block?.purchaseAmount),
      color: '#EA580C',
      bg: '#FFF7ED',
      icon: 'shopping-bag' as const,
    },
    {
      label: 'Sale Amount',
      value: formatMoney(block?.saleAmount),
      color: '#7C3AED',
      bg: '#F3E8FF',
      icon: 'bar-chart-2' as const,
    },
  ];

  return (
    <View style={styles.summaryGrid}>
      {cards.map((c) => (
        <View key={c.label} style={[styles.summaryCard, { borderLeftColor: c.color }]}>
          <View style={styles.summaryCardTop}>
            <Text style={styles.summaryLabel}>{c.label}</Text>
            <View style={[styles.summaryIconChip, { backgroundColor: c.bg }]}>
              <Feather name={c.icon} size={14} color={c.color} />
            </View>
          </View>
          <Text style={[styles.summaryValue, { color: c.color }]}>{c.value}</Text>
        </View>
      ))}
    </View>
  );
}

function PeriodSaleSection({
  title,
  accent,
  rows,
  total,
}: {
  title: string;
  accent: string;
  rows: BusinessPeriodSaleRow[];
  total: number;
}) {
  return (
    <View style={styles.card}>
      <View style={styles.sectionHeaderBetween}>
        <View style={styles.sectionHeaderRow}>
          <View style={[styles.sectionDot, { backgroundColor: accent }]} />
          <Text style={styles.sectionTitle}>{title}</Text>
        </View>
        <View style={styles.countBadge}>
          <Text style={styles.countBadgeText}>{total || rows.length} items</Text>
        </View>
      </View>
      {rows.length === 0 ? (
        <Text style={styles.mutedText}>No sale records found.</Text>
      ) : (
        <View style={styles.tableBox}>
          <View style={styles.tableHeader}>
            <Text style={[styles.tableHeaderText, { width: 28 }]}>#</Text>
            <Text style={[styles.tableHeaderText, { flex: 1 }]}>Product Name</Text>
            <Text style={styles.tableHeaderText}>Qty</Text>
          </View>
          {rows.map((r, idx) => (
            <View
              key={`${r.product_name}-${idx}`}
              style={[
                styles.tableRow,
                idx === rows.length - 1 && { borderBottomWidth: 0 },
              ]}
            >
              <Text style={[styles.tableIndex, { width: 28 }]}>{idx + 1}</Text>
              <Text style={[styles.tableCell, { flex: 1 }]} numberOfLines={2}>
                {r.product_name || '--'}
              </Text>
              <View style={styles.qtyPill}>
                <Text style={styles.tableQtyCell}>{r.quantity ?? 0}</Text>
              </View>
            </View>
          ))}
        </View>
      )}
    </View>
  );
}

export default function BusinessDetailScreen() {
  const router = useRouter();
  const insets = useSafeAreaInsets();
  const [activeTab, setActiveTab] = useState<BusinessTab>('stock');
  const [search, setSearch] = useState('');
  const [debouncedSearch, setDebouncedSearch] = useState('');
  const [refreshTick, setRefreshTick] = useState(0);

  const [periodFilter, setPeriodFilter] = useState<PeriodFilter>('all');
  const [execFilter, setExecFilter] = useState<ExecFilter>('all');

  const [loading, setLoading] = useState(true);
  const [loadingMore, setLoadingMore] = useState(false);
  const [refreshing, setRefreshing] = useState(false);
  const [errorMsg, setErrorMsg] = useState('');

  // Stock Tab
  const [stockRows, setStockRows] = useState<BusinessStockRow[]>([]);
  const [stockTotal, setStockTotal] = useState(0);
  const [stockPage, setStockPage] = useState(1);

  // Sales Executive Tab
  const [saleUsers, setSaleUsers] = useState<BusinessSaleUser[]>([]);
  const [saleRows, setSaleRows] = useState<Record<string, any>[]>([]);
  const [saleTotal, setSaleTotal] = useState(0);
  const [execStockRows, setExecStockRows] = useState<BusinessStockRow[]>([]);
  const [execStockTotal, setExecStockTotal] = useState(0);

  // Summary Tab
  const [summaryData, setSummaryData] = useState<BusinessSummaryResponse>({});

  // Low Stock Tab
  const [lowStockRows, setLowStockRows] = useState<BusinessStockRow[]>([]);
  const [lowStockTotal, setLowStockTotal] = useState(0);
  const [lowStockPage, setLowStockPage] = useState(1);

  // Period Sale Tab
  const [ftdRows, setFtdRows] = useState<BusinessPeriodSaleRow[]>([]);
  const [ftdTotal, setFtdTotal] = useState(0);
  const [mtdRows, setMtdRows] = useState<BusinessPeriodSaleRow[]>([]);
  const [mtdTotal, setMtdTotal] = useState(0);
  const [ytdRows, setYtdRows] = useState<BusinessPeriodSaleRow[]>([]);
  const [ytdTotal, setYtdTotal] = useState(0);

  // Debounce search input (350ms)
  useEffect(() => {
    const t = setTimeout(() => {
      setDebouncedSearch(search.trim());
    }, 350);
    return () => clearTimeout(t);
  }, [search]);

  useEffect(() => {
    let active = true;
    const run = async () => {
      try {
        setErrorMsg('');
        if (activeTab === 'stock') {
          setStockPage(1);
          const res = await fetchBusinessStockListApi(debouncedSearch, 1, PAGE_SIZE);
          if (active) {
            setStockRows(res.stock_list);
            setStockTotal(res.total);
          }
        } else if (activeTab === 'sales') {
          const [saleRes, stockRes] = await Promise.all([
            fetchBusinessSaleDetailsApi(debouncedSearch, 1, PAGE_SIZE),
            fetchBusinessStockDetailsApi(debouncedSearch, 1, PAGE_SIZE),
          ]);
          if (active) {
            setSaleUsers(saleRes.users);
            setSaleRows(saleRes.rows);
            setSaleTotal(saleRes.total);
            setExecStockRows(stockRes.rows);
            setExecStockTotal(stockRes.total);
          }
        } else if (activeTab === 'target') {
          const res = await fetchBusinessSummaryApi();
          if (active) setSummaryData(res);
        } else if (activeTab === 'low-stock') {
          setLowStockPage(1);
          const res = await fetchBusinessLowStockApi(debouncedSearch, 1, PAGE_SIZE);
          if (active) {
            setLowStockRows(res.rows);
            setLowStockTotal(res.total);
          }
        } else {
          const [ftdRes, mtdRes, ytdRes] = await Promise.all([
            fetchBusinessPeriodSaleApi('ftd', debouncedSearch, 1, 50),
            fetchBusinessPeriodSaleApi('mtd', debouncedSearch, 1, 50),
            fetchBusinessPeriodSaleApi('ytd', debouncedSearch, 1, 50),
          ]);
          if (active) {
            setFtdRows(ftdRes.data);
            setFtdTotal(ftdRes.total);
            setMtdRows(mtdRes.data);
            setMtdTotal(mtdRes.total);
            setYtdRows(ytdRes.data);
            setYtdTotal(ytdRes.total);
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
  }, [activeTab, debouncedSearch, refreshTick]);

  const handleLoadMoreStock = useCallback(async () => {
    if (loadingMore) return;
    setLoadingMore(true);
    try {
      const nextPage = stockPage + 1;
      const res = await fetchBusinessStockListApi(debouncedSearch, nextPage, PAGE_SIZE);
      setStockRows((prev) => [...prev, ...res.stock_list]);
      setStockPage(nextPage);
    } catch {
      // ignore transient error
    } finally {
      setLoadingMore(false);
    }
  }, [loadingMore, stockPage, debouncedSearch]);

  const handleLoadMoreLowStock = useCallback(async () => {
    if (loadingMore) return;
    setLoadingMore(true);
    try {
      const nextPage = lowStockPage + 1;
      const res = await fetchBusinessLowStockApi(debouncedSearch, nextPage, PAGE_SIZE);
      setLowStockRows((prev) => [...prev, ...res.rows]);
      setLowStockPage(nextPage);
    } catch {
      // ignore transient error
    } finally {
      setLoadingMore(false);
    }
  }, [loadingMore, lowStockPage, debouncedSearch]);

  const triggerRefresh = () => {
    setRefreshing(true);
    setRefreshTick((t) => t + 1);
  };

  return (
    <View style={styles.rootWrapper}>
      {/* HERO GRADIENT HEADER */}
      <LinearGradient
        colors={['#052565', '#0B3F9E', '#1458C8']}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 1 }}
        style={[styles.heroHeader, { paddingTop: Math.max(insets.top, 14) }]}
      >
        <View style={styles.headerRow}>
          <TouchableOpacity
            onPress={() => router.back()}
            style={styles.backBtn}
            activeOpacity={0.8}
          >
            <Feather name="chevron-left" size={22} color="#0E204E" />
          </TouchableOpacity>
          <View style={styles.headerCenter}>
            <Text style={styles.headerTitle}>
              Business <Text style={{ color: '#FF8C2E' }}>Details</Text>
            </Text>
            <Text style={styles.headerSub}>Stock, Sales Executive, Targets & Analytics</Text>
          </View>
          <TouchableOpacity
            onPress={triggerRefresh}
            style={styles.refreshIconBtn}
            activeOpacity={0.8}
          >
            <Feather name="refresh-cw" size={17} color="#FFFFFF" />
          </TouchableOpacity>
        </View>
      </LinearGradient>

      <SafeAreaView style={styles.safeArea} edges={['left', 'right', 'bottom']}>
        {/* TABS */}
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
                    color={active ? '#FFFFFF' : '#475569'}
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
              <Feather name="search" size={16} color="#64748B" />
              <TextInput
                value={search}
                onChangeText={setSearch}
                placeholder="Search product name..."
                placeholderTextColor="#94A3B8"
                style={styles.searchInput}
              />
              {Boolean(search) && (
                <TouchableOpacity onPress={() => setSearch('')}>
                  <Feather name="x-circle" size={16} color="#94A3B8" />
                </TouchableOpacity>
              )}
            </View>
          )}

          {Boolean(errorMsg) && (
            <View style={styles.errorBox}>
              <Feather name="alert-circle" size={16} color="#DC2626" />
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
                  <View style={styles.sectionHeaderBetween}>
                    <Text style={styles.sectionHeading}>Stock List</Text>
                    <View style={styles.countBadge}>
                      <Text style={styles.countBadgeText}>
                        {stockRows.length} / {stockTotal || stockRows.length} items
                      </Text>
                    </View>
                  </View>
                  <StockCardList
                    rows={stockRows}
                    total={stockTotal}
                    emptyTitle="No stock records found"
                    loadingMore={loadingMore}
                    onLoadMore={handleLoadMoreStock}
                  />
                </View>
              )}

              {/* TAB 2: SALES EXECUTIVE */}
              {activeTab === 'sales' && (
                <View style={{ gap: 14 }}>
                  <View style={styles.subFilterRow}>
                    {(
                      [
                        { k: 'all', label: 'All' },
                        { k: 'sale', label: `Sale Details (${saleTotal || saleRows.length})` },
                        { k: 'stock', label: `Stock Details (${execStockTotal || execStockRows.length})` },
                      ] as const
                    ).map((f) => (
                      <TouchableOpacity
                        key={f.k}
                        style={[styles.subFilterPill, execFilter === f.k && styles.subFilterPillActive]}
                        onPress={() => setExecFilter(f.k)}
                      >
                        <Text
                          style={[
                            styles.subFilterText,
                            execFilter === f.k && styles.subFilterTextActive,
                          ]}
                        >
                          {f.label}
                        </Text>
                      </TouchableOpacity>
                    ))}
                  </View>

                  {(execFilter === 'all' || execFilter === 'sale') && (
                    <View style={styles.card}>
                      <View style={styles.sectionHeaderBetween}>
                        <Text style={styles.sectionHeading}>Sale Details</Text>
                        <View style={styles.countBadge}>
                          <Text style={styles.countBadgeText}>{saleTotal || saleRows.length}</Text>
                        </View>
                      </View>
                      {saleRows.length === 0 ? (
                        <Text style={styles.mutedText}>No executive sale details found.</Text>
                      ) : (
                        <View style={{ gap: 10, marginTop: 8 }}>
                          {saleRows.map((row, idx) => (
                            <View key={idx} style={styles.innerItemCard}>
                              <Text style={styles.itemTitle}>{row.product_name || '--'}</Text>
                              <View style={styles.execWrap}>
                                {saleUsers.map((u) => {
                                  const key = `${u.userName} ${u.userPhone}`;
                                  return (
                                    <View key={key} style={styles.execChip}>
                                      <Text style={styles.execName}>{u.userName}</Text>
                                      <Text style={styles.execQty}>{row[key] ?? 0}</Text>
                                    </View>
                                  );
                                })}
                              </View>
                            </View>
                          ))}
                        </View>
                      )}
                    </View>
                  )}

                  {(execFilter === 'all' || execFilter === 'stock') && (
                    <View style={{ gap: 10 }}>
                      <View style={styles.sectionHeaderBetween}>
                        <Text style={styles.sectionHeading}>Stock Details</Text>
                        <View style={styles.countBadge}>
                          <Text style={styles.countBadgeText}>
                            {execStockTotal || execStockRows.length} items
                          </Text>
                        </View>
                      </View>
                      <StockCardList
                        rows={execStockRows}
                        total={execStockTotal}
                        emptyTitle="No stock details found"
                      />
                    </View>
                  )}
                </View>
              )}

              {/* TAB 3: PURCHASE SALE TARGET */}
              {activeTab === 'target' && (
                <View style={{ gap: 14 }}>
                  <View style={styles.summarySection}>
                    <View style={[styles.summaryStrip, { backgroundColor: '#EEF2FF' }]}>
                      <View style={styles.sectionHeaderRow}>
                        <Ionicons name="today-outline" size={16} color="#3730A3" />
                        <Text style={[styles.summaryStripTitle, { color: '#3730A3' }]}>
                          FTD SUMMARY (Today)
                        </Text>
                      </View>
                      <TouchableOpacity onPress={triggerRefresh} style={styles.reloadPill}>
                        <Text style={styles.reloadPillText}>Reload</Text>
                      </TouchableOpacity>
                    </View>
                    <SummaryGrid block={summaryData.ftd} />
                  </View>

                  <View style={styles.summarySection}>
                    <View style={[styles.summaryStrip, { backgroundColor: '#ECFDF5' }]}>
                      <View style={styles.sectionHeaderRow}>
                        <Ionicons name="calendar-outline" size={16} color="#065F46" />
                        <Text style={[styles.summaryStripTitle, { color: '#065F46' }]}>
                          MTD SUMMARY (Month)
                        </Text>
                      </View>
                      <Ionicons name="trending-up" size={16} color="#059669" />
                    </View>
                    <SummaryGrid block={summaryData.mtd} />
                  </View>
                </View>
              )}

              {/* TAB 4: LOW STOCK LIST */}
              {activeTab === 'low-stock' && (
                <View style={{ gap: 12 }}>
                  <View style={styles.sectionHeaderBetween}>
                    <Text style={styles.sectionHeading}>Low Stock Alert</Text>
                    <View style={[styles.countBadge, { backgroundColor: '#FFF7ED' }]}>
                      <Text style={[styles.countBadgeText, { color: '#C2410C' }]}>
                        {lowStockRows.length} / {lowStockTotal || lowStockRows.length} low
                      </Text>
                    </View>
                  </View>
                  <StockCardList
                    rows={lowStockRows}
                    total={lowStockTotal}
                    emptyTitle="No low stock items"
                    highlightLow
                    loadingMore={loadingMore}
                    onLoadMore={handleLoadMoreLowStock}
                  />
                </View>
              )}

              {/* TAB 5: FTD / MTD / YTD SALE */}
              {activeTab === 'ftd' && (
                <View style={{ gap: 12 }}>
                  <View style={styles.subFilterRow}>
                    {(
                      [
                        { k: 'all', label: 'All' },
                        { k: 'ftd', label: `FTD (${ftdTotal || ftdRows.length})` },
                        { k: 'mtd', label: `MTD (${mtdTotal || mtdRows.length})` },
                        { k: 'ytd', label: `YTD (${ytdTotal || ytdRows.length})` },
                      ] as const
                    ).map((f) => (
                      <TouchableOpacity
                        key={f.k}
                        style={[styles.subFilterPill, periodFilter === f.k && styles.subFilterPillActive]}
                        onPress={() => setPeriodFilter(f.k)}
                      >
                        <Text
                          style={[
                            styles.subFilterText,
                            periodFilter === f.k && styles.subFilterTextActive,
                          ]}
                        >
                          {f.label}
                        </Text>
                      </TouchableOpacity>
                    ))}
                  </View>

                  {(periodFilter === 'all' || periodFilter === 'ftd') && (
                    <PeriodSaleSection title="FTD Sale" accent="#0047AB" rows={ftdRows} total={ftdTotal} />
                  )}
                  {(periodFilter === 'all' || periodFilter === 'mtd') && (
                    <PeriodSaleSection title="MTD Sale" accent="#059669" rows={mtdRows} total={mtdTotal} />
                  )}
                  {(periodFilter === 'all' || periodFilter === 'ytd') && (
                    <PeriodSaleSection title="YTD Sale" accent="#7C3AED" rows={ytdRows} total={ytdTotal} />
                  )}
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
  rootWrapper: { flex: 1, backgroundColor: '#F1F5F9' },
  heroHeader: {
    paddingHorizontal: 16,
    paddingBottom: 20,
    borderBottomLeftRadius: 22,
    borderBottomRightRadius: 22,
  },
  headerRow: { flexDirection: 'row', alignItems: 'center', gap: 12 },
  backBtn: {
    width: 40,
    height: 40,
    borderRadius: 20,
    backgroundColor: '#FFFFFF',
    justifyContent: 'center',
    alignItems: 'center',
    ...Shadows.card,
  },
  headerCenter: { flex: 1 },
  headerTitle: { fontSize: 18, fontWeight: '700', color: '#FFFFFF' },
  headerSub: { fontSize: 11, color: 'rgba(255,255,255,0.8)', marginTop: 2 },
  refreshIconBtn: {
    width: 38,
    height: 38,
    borderRadius: 19,
    backgroundColor: 'rgba(255,255,255,0.18)',
    justifyContent: 'center',
    alignItems: 'center',
  },
  safeArea: { flex: 1 },
  tabsContainer: { paddingTop: 12, paddingBottom: 6 },
  tabsRow: { paddingHorizontal: 16, gap: 8 },
  tabPill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    paddingHorizontal: 13,
    paddingVertical: 9,
    borderRadius: 999,
    borderWidth: 1,
  },
  tabPillActive: { backgroundColor: '#0047AB', borderColor: '#0047AB' },
  tabPillInactive: { backgroundColor: '#FFFFFF', borderColor: '#E2E8F0' },
  tabPillText: { fontSize: 12, fontWeight: '600' },
  tabTextActive: { color: '#FFFFFF' },
  tabTextInactive: { color: '#475569' },
  scrollView: { flex: 1 },
  scrollContent: { padding: 16, gap: 14, paddingBottom: 32 },
  searchWrap: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    backgroundColor: '#FFFFFF',
    borderRadius: 12,
    paddingHorizontal: 12,
    paddingVertical: 10,
    borderWidth: 1,
    borderColor: '#E2E8F0',
  },
  searchInput: { flex: 1, fontSize: 14, color: '#0F172A', padding: 0 },
  errorBox: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    backgroundColor: '#FEF2F2',
    borderRadius: 12,
    padding: 12,
    borderWidth: 1,
    borderColor: '#FECACA',
  },
  errorText: { flex: 1, fontSize: 13, color: '#B91C1C' },
  centerState: { paddingVertical: 40, alignItems: 'center', gap: 10 },
  mutedText: { fontSize: 13, color: '#64748B' },
  sectionHeaderBetween: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  sectionHeaderRow: { flexDirection: 'row', alignItems: 'center', gap: 8 },
  sectionHeading: { fontSize: 15, fontWeight: '700', color: '#0E204E' },
  sectionTitle: { fontSize: 15, fontWeight: '700', color: '#0E204E' },
  sectionDot: { width: 9, height: 9, borderRadius: 5 },
  countBadge: {
    backgroundColor: '#EFF6FF',
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 999,
  },
  countBadgeText: { fontSize: 11, fontWeight: '700', color: '#0047AB' },
  emptyCard: {
    backgroundColor: '#FFFFFF',
    borderRadius: 16,
    padding: 26,
    alignItems: 'center',
    gap: 6,
    borderWidth: 1,
    borderColor: '#E2E8F0',
  },
  emptyIconCircle: {
    width: 48,
    height: 48,
    borderRadius: 24,
    backgroundColor: '#EFF6FF',
    justifyContent: 'center',
    alignItems: 'center',
    marginBottom: 4,
  },
  emptyTitle: { fontSize: 14, fontWeight: '700', color: '#0E204E' },
  emptySub: { fontSize: 12, color: '#64748B' },
  itemCard: {
    backgroundColor: '#FFFFFF',
    borderRadius: 14,
    padding: 14,
    borderWidth: 1,
    borderColor: '#E2E8F0',
    ...Shadows.card,
  },
  innerItemCard: {
    backgroundColor: '#F8FAFC',
    borderRadius: 12,
    padding: 12,
    borderWidth: 1,
    borderColor: '#E2E8F0',
  },
  itemHeader: { flexDirection: 'row', alignItems: 'center', gap: 8, marginBottom: 10 },
  srBadge: {
    width: 24,
    height: 24,
    borderRadius: 12,
    backgroundColor: '#EFF6FF',
    justifyContent: 'center',
    alignItems: 'center',
  },
  srBadgeText: { fontSize: 11, fontWeight: '700', color: '#0047AB' },
  itemTitle: { flex: 1, fontSize: 14, fontWeight: '700', color: '#0E204E' },
  typeBadge: {
    backgroundColor: '#F1F5F9',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 999,
  },
  typeBadgeText: { fontSize: 11, fontWeight: '600', color: '#475569' },
  stockMetricsRow: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#F8FAFC',
    borderRadius: 10,
    paddingVertical: 8,
    paddingHorizontal: 6,
  },
  stockMetricCell: { flex: 1, alignItems: 'center' },
  stockMetricDivider: { width: 1, height: 26, backgroundColor: '#E2E8F0' },
  stockMetricLabel: { fontSize: 10, color: '#64748B', fontWeight: '500' },
  stockMetricValue: { fontSize: 14, fontWeight: '700', color: '#0E204E', marginTop: 2 },
  loadMoreBtn: {
    backgroundColor: '#FFFFFF',
    borderRadius: 12,
    paddingVertical: 12,
    alignItems: 'center',
    borderWidth: 1,
    borderColor: '#0047AB',
  },
  loadMoreText: { fontSize: 13, fontWeight: '700', color: '#0047AB' },
  card: {
    backgroundColor: '#FFFFFF',
    borderRadius: 16,
    padding: 14,
    borderWidth: 1,
    borderColor: '#E2E8F0',
    ...Shadows.card,
  },
  execWrap: { flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginTop: 8 },
  execChip: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: '#FFFFFF',
    borderWidth: 1,
    borderColor: '#E2E8F0',
    borderRadius: 8,
    paddingHorizontal: 10,
    paddingVertical: 5,
  },
  execName: { fontSize: 12, color: '#475569', fontWeight: '500' },
  execQty: { fontSize: 12, color: '#0047AB', fontWeight: '700' },
  summarySection: {
    backgroundColor: '#FFFFFF',
    borderRadius: 16,
    overflow: 'hidden',
    borderWidth: 1,
    borderColor: '#E2E8F0',
    ...Shadows.card,
  },
  summaryStrip: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingHorizontal: 14,
    paddingVertical: 10,
  },
  summaryStripTitle: { fontSize: 13, fontWeight: '700' },
  reloadPill: {
    backgroundColor: '#DC2626',
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 999,
  },
  reloadPillText: { color: '#FFFFFF', fontSize: 11, fontWeight: '700' },
  summaryGrid: { flexDirection: 'row', flexWrap: 'wrap', padding: 12, gap: 10 },
  summaryCard: {
    width: '48%',
    backgroundColor: '#F8FAFC',
    borderRadius: 12,
    padding: 12,
    borderLeftWidth: 4,
    borderWidth: 1,
    borderColor: '#E2E8F0',
  },
  summaryCardTop: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 6,
  },
  summaryIconChip: {
    width: 26,
    height: 26,
    borderRadius: 8,
    justifyContent: 'center',
    alignItems: 'center',
  },
  summaryLabel: { fontSize: 11, fontWeight: '600', color: '#475569', flex: 1 },
  summaryValue: { fontSize: 16, fontWeight: '800' },
  subFilterRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  subFilterPill: {
    backgroundColor: '#FFFFFF',
    paddingHorizontal: 12,
    paddingVertical: 7,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: '#E2E8F0',
  },
  subFilterPillActive: { backgroundColor: '#0E204E', borderColor: '#0E204E' },
  subFilterText: { fontSize: 12, fontWeight: '600', color: '#475569' },
  subFilterTextActive: { color: '#FFFFFF' },
  tableBox: {
    marginTop: 10,
    borderWidth: 1,
    borderColor: '#E2E8F0',
    borderRadius: 12,
    overflow: 'hidden',
  },
  tableHeader: {
    flexDirection: 'row',
    backgroundColor: '#F1F5F9',
    paddingHorizontal: 12,
    paddingVertical: 8,
  },
  tableHeaderText: { fontSize: 11, fontWeight: '700', color: '#475569' },
  tableRow: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: 12,
    paddingVertical: 9,
    borderBottomWidth: 1,
    borderBottomColor: '#F1F5F9',
  },
  tableIndex: { fontSize: 12, color: '#64748B', fontWeight: '600' },
  tableCell: { fontSize: 13, color: '#0E204E', fontWeight: '500', paddingRight: 8 },
  qtyPill: {
    backgroundColor: '#EFF6FF',
    paddingHorizontal: 9,
    paddingVertical: 3,
    borderRadius: 999,
  },
  tableQtyCell: { fontSize: 12, fontWeight: '700', color: '#0047AB' },
});

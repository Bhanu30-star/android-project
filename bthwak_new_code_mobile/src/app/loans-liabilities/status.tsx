import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  Modal,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useLocalSearchParams, useRouter } from 'expo-router';
import { Feather, Ionicons } from '@expo/vector-icons';
import { LinearGradient } from 'expo-linear-gradient';
import {
  fetchVoltApplicationStatus,
  fetchVoltDetails,
  openVoltAccount,
  parseVoltError,
  type VoltApplicationStatusData,
  type VoltDetailsResponse,
  type VoltLoanDetailsData,
  type VoltTransactionsData,
} from '@/api/volt';
import { HomeBackgroundDecorations } from '@/components/dashboard/HomeBackgroundDecorations';
import { openVoltRedirectUrl } from '@/utils/voltBrowser';

type ActiveTab = 'status' | 'loans' | 'transactions';

function formatStatusLabel(status: string): string {
  return status
    .toLowerCase()
    .split('_')
    .map((word) => (word ? word[0].toUpperCase() + word.slice(1) : ''))
    .join(' ');
}

function formatDobDisplay(dob?: string | null): string {
  if (!dob) return '--';
  const parsed = new Date(`${dob}T00:00:00`);
  if (Number.isNaN(parsed.getTime())) return dob;
  return parsed.toLocaleDateString('en-IN', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  });
}

function formatCurrency(value: number): string {
  return `₹${Number(value || 0).toLocaleString('en-IN')}`;
}

function formatEpochMs(ts?: number | null): string {
  if (!ts || !Number.isFinite(ts)) return '';
  return new Date(ts).toLocaleString('en-IN', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
}

function SecurityNoticeCard() {
  return (
    <View style={styles.securityCard}>
      <View style={styles.securityHeader}>
        <Ionicons name="shield-checkmark" size={16} color="#0047AB" />
        <Text style={styles.securityTitle}>For Your Security</Text>
      </View>
      <View style={styles.securityList}>
        <Text style={styles.securityBullet}>
          • Do not share your login credentials or OTP.
        </Text>
        <Text style={styles.securityBullet}>
          • Verify loan details before applying.
        </Text>
        <Text style={styles.securityBullet}>
          • Partner redirection may be required.
        </Text>
      </View>
    </View>
  );
}

export default function LoanApplicationStatusScreen() {
  const router = useRouter();
  const { tab: tabParam } = useLocalSearchParams<{ tab?: string }>();
  const initialTab: ActiveTab =
    tabParam === 'loans' || tabParam === 'transactions' ? tabParam : 'status';

  const [checking, setChecking] = useState(true);
  const [details, setDetails] = useState<VoltDetailsResponse | null>(null);
  const [statusData, setStatusData] =
    useState<VoltApplicationStatusData | null>(null);
  const [loanDetailsData, setLoanDetailsData] =
    useState<VoltLoanDetailsData | null>(null);
  const [transactionsData, setTransactionsData] =
    useState<VoltTransactionsData | null>(null);

  const [tabErrors, setTabErrors] = useState<Record<ActiveTab, string>>({
    status: '',
    loans: '',
    transactions: '',
  });
  const [loadedTabs, setLoadedTabs] = useState<Record<ActiveTab, boolean>>({
    status: false,
    loans: false,
    transactions: false,
  });

  const [activeTab, setActiveTab] = useState<ActiveTab>(initialTab);
  const [isProfileOpen, setIsProfileOpen] = useState(false);
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [isOpeningDashboard, setIsOpeningDashboard] = useState(false);
  const [lastUpdatedLabel, setLastUpdatedLabel] = useState('Updated just now');

  const loadTabData = useCallback(
    async (tab: ActiveTab, showAlert = false) => {
      try {
        setIsRefreshing(true);
        setTabErrors((prev) => ({ ...prev, [tab]: '' }));

        if (tab === 'status') {
          const res =
            await fetchVoltApplicationStatus<VoltApplicationStatusData>(
              'application_status'
            );
          if (res?.data) setStatusData(res.data);
          setLastUpdatedLabel('Updated just now');
        } else if (tab === 'loans') {
          const res =
            await fetchVoltApplicationStatus<VoltLoanDetailsData>('loan_details');
          if (res?.data) setLoanDetailsData(res.data);
        } else {
          const res =
            await fetchVoltApplicationStatus<VoltTransactionsData>('transactions');
          if (res?.data) setTransactionsData(res.data);
        }

        setLoadedTabs((prev) => ({ ...prev, [tab]: true }));
        if (showAlert) {
          Alert.alert('Refreshed', 'Live data updated successfully.');
        }
      } catch (err: unknown) {
        const parsed = parseVoltError(err);
        setTabErrors((prev) => ({ ...prev, [tab]: parsed.message }));
        if (showAlert) {
          Alert.alert('Error', parsed.message);
        }
      } finally {
        setIsRefreshing(false);
      }
    },
    []
  );

  useEffect(() => {
    let active = true;

    fetchVoltDetails()
      .then((data) => {
        if (!active) return;
        if (!data.has_customer) {
          router.replace('/loans-liabilities' as never);
          return;
        }
        setDetails(data);
        setChecking(false);
        loadTabData(initialTab, false);
      })
      .catch(() => {
        if (!active) return;
        setChecking(false);
      });

    return () => {
      active = false;
    };
  }, [router, loadTabData, initialTab]);

  const handleTabChange = (tab: ActiveTab) => {
    setActiveTab(tab);
    if (!loadedTabs[tab]) {
      loadTabData(tab, false);
    }
  };

  const handleOpenVoltDashboard = async () => {
    if (isOpeningDashboard) return;
    try {
      setIsOpeningDashboard(true);
      const res = await openVoltAccount({ pre_check: true });
      if (res.status === 200 && res.redirect_url) {
        await openVoltRedirectUrl(res.redirect_url);
        return;
      }
      Alert.alert('Error', 'Unable to open Volt Dashboard. Please try again.');
    } catch (err: unknown) {
      const parsed = parseVoltError(err);
      Alert.alert('Error', parsed.message);
    } finally {
      setIsOpeningDashboard(false);
    }
  };

  if (checking) {
    return (
      <View style={styles.rootWrapper}>
        <HomeBackgroundDecorations />
        <SafeAreaView style={styles.loadingScreen}>
          <ActivityIndicator size="large" color="#0047AB" />
          <Text style={styles.loadingText}>Loading credit management...</Text>
        </SafeAreaView>
      </View>
    );
  }

  const profileInitial = (
    details?.distributor_name?.trim()?.[0] || 'B'
  ).toUpperCase();

  const statusRows = statusData
    ? [
        {
          field: 'Fetched Portfolio Amount',
          value: `₹ ${Number(statusData.fetchedPortfolioAmount || 0).toLocaleString('en-IN')}`,
        },
        {
          field: 'Available Limit',
          value: `₹ ${Number(statusData.availableLimit || 0).toLocaleString('en-IN')}`,
        },
        {
          field: 'Pledged Portfolio Amount',
          value: `₹ ${Number(statusData.pledgedPortfolioAmount || 0).toLocaleString('en-IN')}`,
        },
        {
          field: 'Pledged Limit',
          value: `₹ ${Number(statusData.pledgedLimit || 0).toLocaleString('en-IN')}`,
        },
        {
          field: 'Processing Charges',
          value: `₹ ${Number(statusData.processingCharges || 0).toLocaleString('en-IN')}`,
        },
        {
          field: 'Current Interest Rate',
          value: `${Number(statusData.currentApplicableInterestRate || 0).toFixed(2)} %`,
        },
        ...(statusData.applicationCreationTS
          ? [
              {
                field: 'Application Created',
                value: formatEpochMs(statusData.applicationCreationTS),
              },
            ]
          : []),
        ...(statusData.applicationLastUpdateTS
          ? [
              {
                field: 'Last Updated',
                value: formatEpochMs(statusData.applicationLastUpdateTS),
              },
            ]
          : []),
      ]
    : [];

  return (
    <View style={styles.rootWrapper}>
      <HomeBackgroundDecorations />
      <SafeAreaView style={styles.safeArea} edges={['top', 'left', 'right']}>
        {/* Top Bar */}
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
              Credit <Text style={{ color: '#FF6E00' }}>Management</Text>
            </Text>
          </View>
          <TouchableOpacity
            onPress={() => setIsProfileOpen(true)}
            style={styles.headerAvatarBtn}
            activeOpacity={0.75}
          >
            <Text style={styles.headerAvatarText}>{profileInitial}</Text>
          </TouchableOpacity>
        </View>

        <ScrollView
          style={styles.scrollView}
          contentContainerStyle={styles.scrollContent}
          showsVerticalScrollIndicator={false}
          refreshControl={
            <RefreshControl
              refreshing={isRefreshing}
              onRefresh={() => loadTabData(activeTab, false)}
              colors={['#0047AB', '#FF6E00']}
              tintColor="#0047AB"
            />
          }
        >
          {/* Top Credit Management Banner */}
          <LinearGradient
            colors={['#0A2558', '#1E3A8A', '#2c3179']}
            start={{ x: 0, y: 0 }}
            end={{ x: 1, y: 1 }}
            style={styles.bannerCard}
          >
            <View style={styles.bannerGlowCircle} />
            <Text style={styles.bannerTitle}>Credit Management</Text>
            <Text style={styles.bannerSubtitle}>
              Your application and loan overview
            </Text>

            <View style={styles.bannerActions}>
              <TouchableOpacity
                disabled={isOpeningDashboard}
                onPress={handleOpenVoltDashboard}
                style={[
                  styles.primaryBannerBtn,
                  isOpeningDashboard && { opacity: 0.7 },
                ]}
                activeOpacity={0.85}
              >
                <Feather name="external-link" size={14} color="#0E204E" />
                <Text style={styles.primaryBannerBtnText}>
                  {isOpeningDashboard ? 'Please wait...' : 'Open Volt Dashboard'}
                </Text>
              </TouchableOpacity>

              <TouchableOpacity
                onPress={() => setIsProfileOpen(true)}
                style={styles.outlineBannerBtn}
                activeOpacity={0.85}
              >
                <Feather name="user" size={14} color="#FFFFFF" />
                <Text style={styles.outlineBannerBtnText}>Profile</Text>
              </TouchableOpacity>
            </View>
          </LinearGradient>

          {/* Navigation Tabs */}
          <ScrollView
            horizontal
            showsHorizontalScrollIndicator={false}
            contentContainerStyle={styles.tabsRow}
          >
            <TouchableOpacity
              onPress={() => handleTabChange('status')}
              style={[
                styles.tabPill,
                activeTab === 'status'
                  ? styles.tabPillActive
                  : styles.tabPillInactive,
              ]}
              activeOpacity={0.8}
            >
              <Feather
                name="clipboard"
                size={14}
                color={activeTab === 'status' ? '#FFFFFF' : '#0E204E'}
              />
              <Text
                style={[
                  styles.tabPillText,
                  activeTab === 'status'
                    ? styles.tabPillTextActive
                    : styles.tabPillTextInactive,
                ]}
              >
                Application Status
              </Text>
            </TouchableOpacity>

            <TouchableOpacity
              onPress={() => handleTabChange('loans')}
              style={[
                styles.tabPill,
                activeTab === 'loans'
                  ? styles.tabPillActive
                  : styles.tabPillInactive,
              ]}
              activeOpacity={0.8}
            >
              <Feather
                name="credit-card"
                size={14}
                color={activeTab === 'loans' ? '#FFFFFF' : '#0E204E'}
              />
              <Text
                style={[
                  styles.tabPillText,
                  activeTab === 'loans'
                    ? styles.tabPillTextActive
                    : styles.tabPillTextInactive,
                ]}
              >
                Loan &amp; Liability Details
              </Text>
            </TouchableOpacity>

            <TouchableOpacity
              onPress={() => handleTabChange('transactions')}
              style={[
                styles.tabPill,
                activeTab === 'transactions'
                  ? styles.tabPillActive
                  : styles.tabPillInactive,
              ]}
              activeOpacity={0.8}
            >
              <Feather
                name="file-text"
                size={14}
                color={activeTab === 'transactions' ? '#FFFFFF' : '#0E204E'}
              />
              <Text
                style={[
                  styles.tabPillText,
                  activeTab === 'transactions'
                    ? styles.tabPillTextActive
                    : styles.tabPillTextInactive,
                ]}
              >
                Transaction Details
              </Text>
            </TouchableOpacity>
          </ScrollView>

          {/* TAB 1: APPLICATION STATUS */}
          {activeTab === 'status' && (
            <View style={styles.tabBody}>
              <View style={styles.card}>
                <View style={styles.cardHeaderRow}>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.sectionTitle}>
                      Application Status
                    </Text>
                    <Text style={styles.sectionSub}>
                      Track your onboarding progress • {lastUpdatedLabel}
                    </Text>
                  </View>
                  <TouchableOpacity
                    onPress={() => loadTabData('status', true)}
                    disabled={isRefreshing}
                    style={styles.refreshBtn}
                  >
                    <Feather name="refresh-cw" size={13} color="#0047AB" />
                    <Text style={styles.refreshBtnText}>Refresh</Text>
                  </TouchableOpacity>
                </View>

                {tabErrors.status ? (
                  <View style={styles.errorBox}>
                    <Text style={styles.errorText}>{tabErrors.status}</Text>
                    <TouchableOpacity
                      onPress={() => loadTabData('status', true)}
                      style={styles.retryBtn}
                    >
                      <Text style={styles.retryBtnText}>Retry</Text>
                    </TouchableOpacity>
                  </View>
                ) : !statusData ? (
                  <View style={styles.emptyCenter}>
                    <ActivityIndicator size="small" color="#0047AB" />
                    <Text style={styles.mutedText}>
                      Loading live application status...
                    </Text>
                  </View>
                ) : (
                  <>
                    <View style={styles.tableBox}>
                      <View style={styles.tableHeaderRow}>
                        <Text style={[styles.tableHeaderText, { flex: 1 }]}>
                          Field
                        </Text>
                        <Text
                          style={[
                            styles.tableHeaderText,
                            { flex: 1, textAlign: 'right' },
                          ]}
                        >
                          Value
                        </Text>
                      </View>

                      <View style={styles.tableDataRow}>
                        <Text style={styles.tableFieldText}>
                          Application Status
                        </Text>
                        <View style={styles.statusBadge}>
                          <Text style={styles.statusBadgeText}>
                            {statusData.applicationStatus}
                          </Text>
                        </View>
                      </View>

                      {statusRows.map((row, idx) => (
                        <View
                          key={row.field}
                          style={[
                            styles.tableDataRow,
                            idx === statusRows.length - 1 && {
                              borderBottomWidth: 0,
                            },
                          ]}
                        >
                          <Text style={styles.tableFieldText}>{row.field}</Text>
                          <Text style={styles.tableValueText}>{row.value}</Text>
                        </View>
                      ))}
                    </View>

                    {/* Pending Steps */}
                    <View style={{ gap: 8 }}>
                      <Text style={styles.subHeading}>Pending Steps</Text>
                      {statusData.pendingSteps?.length ? (
                        <View style={styles.stepsWrap}>
                          {statusData.pendingSteps.map((step, i) => (
                            <View key={step} style={styles.stepPill}>
                              <View style={styles.stepIndexDot}>
                                <Text style={styles.stepIndexText}>{i + 1}</Text>
                              </View>
                              <Text style={styles.stepPillText}>
                                {formatStatusLabel(step)}
                              </Text>
                            </View>
                          ))}
                        </View>
                      ) : (
                        <Text style={styles.completedText}>
                          All onboarding steps completed.
                        </Text>
                      )}
                    </View>
                  </>
                )}
              </View>

              <SecurityNoticeCard />
            </View>
          )}

          {/* TAB 2: LOAN & LIABILITY DETAILS */}
          {activeTab === 'loans' && (
            <View style={styles.tabBody}>
              <View style={styles.metricsGrid}>
                <View style={[styles.metricCard, { borderLeftColor: '#0047AB' }]}>
                  <Text style={styles.metricLabel}>Total credit</Text>
                  <Text style={[styles.metricValue, { color: '#0047AB' }]}>
                    {formatCurrency(loanDetailsData?.totalCredit ?? 0)}
                  </Text>
                </View>
                <View style={[styles.metricCard, { borderLeftColor: '#16A34A' }]}>
                  <Text style={styles.metricLabel}>Available credit</Text>
                  <Text style={[styles.metricValue, { color: '#15803D' }]}>
                    {formatCurrency(loanDetailsData?.availableCredit ?? 0)}
                  </Text>
                </View>
                <View style={[styles.metricCard, { borderLeftColor: '#FF6E00' }]}>
                  <Text style={styles.metricLabel}>Outstanding principal</Text>
                  <Text style={[styles.metricValue, { color: '#C2410C' }]}>
                    {formatCurrency(loanDetailsData?.outstandingPrincipal ?? 0)}
                  </Text>
                </View>
                <View style={[styles.metricCard, { borderLeftColor: '#7C3AED' }]}>
                  <Text style={styles.metricLabel}>Interest due</Text>
                  <Text style={[styles.metricValue, { color: '#6D28D9' }]}>
                    {formatCurrency(loanDetailsData?.interestDue ?? 0)}
                  </Text>
                </View>
              </View>

              <View style={styles.card}>
                <View style={styles.cardHeaderRow}>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.sectionTitle}>Loan details</Text>
                    <Text style={styles.sectionSub}>
                      Live loan and credit summary fetched from Volt
                    </Text>
                  </View>
                  <TouchableOpacity
                    onPress={() => loadTabData('loans', true)}
                    disabled={isRefreshing}
                    style={styles.refreshBtn}
                  >
                    <Feather name="refresh-cw" size={13} color="#0047AB" />
                    <Text style={styles.refreshBtnText}>Refresh</Text>
                  </TouchableOpacity>
                </View>

                {tabErrors.loans ? (
                  <View style={styles.errorBox}>
                    <Text style={styles.errorText}>{tabErrors.loans}</Text>
                    <TouchableOpacity
                      onPress={() => loadTabData('loans', true)}
                      style={styles.retryBtn}
                    >
                      <Text style={styles.retryBtnText}>Retry</Text>
                    </TouchableOpacity>
                  </View>
                ) : !loanDetailsData ? (
                  <View style={styles.emptyCenter}>
                    <ActivityIndicator size="small" color="#0047AB" />
                    <Text style={styles.mutedText}>
                      Loading live loan details...
                    </Text>
                  </View>
                ) : !loanDetailsData.loans?.length ? (
                  <View style={styles.emptyCenter}>
                    <View style={styles.emptyIconBox}>
                      <Feather name="credit-card" size={20} color="#0047AB" />
                    </View>
                    <Text style={styles.emptyTitle}>No active loans found</Text>
                    <Text style={styles.mutedText}>
                      Your active credit lines will appear here once approved.
                    </Text>
                  </View>
                ) : (
                  <View style={{ gap: 12 }}>
                    {loanDetailsData.loans.map((loan, idx) => (
                      <View
                        key={`${loan.lenderCreditId}-${idx}`}
                        style={styles.itemCard}
                      >
                        <View style={styles.itemCardHeader}>
                          <View style={{ flex: 1 }}>
                            <Text style={styles.itemCardTitle}>
                              {loan.lender || '--'}
                            </Text>
                            <Text style={styles.itemCardSub}>
                              {loan.creditType || '--'} • ID:{' '}
                              {loan.lenderCreditId || '--'}
                            </Text>
                          </View>
                          <View style={styles.loanStatusBadge}>
                            <Text style={styles.loanStatusBadgeText}>
                              {loan.status || 'No Due'}
                            </Text>
                          </View>
                        </View>

                        <View style={styles.kvGrid}>
                          <View style={styles.kvCell}>
                            <Text style={styles.kvLabel}>Total credit</Text>
                            <Text style={styles.kvValue}>
                              {formatCurrency(loan.totalCredit)}
                            </Text>
                          </View>
                          <View style={styles.kvCell}>
                            <Text style={styles.kvLabel}>Available credit</Text>
                            <Text style={styles.kvValue}>
                              {formatCurrency(loan.availableCredit)}
                            </Text>
                          </View>
                          <View style={styles.kvCell}>
                            <Text style={styles.kvLabel}>
                              Outstanding principal
                            </Text>
                            <Text style={styles.kvValue}>
                              {formatCurrency(loan.outstandingPrincipal)}
                            </Text>
                          </View>
                          <View style={styles.kvCell}>
                            <Text style={styles.kvLabel}>Interest rate</Text>
                            <Text style={styles.kvValue}>
                              {Number(loan.interestRate || 0).toFixed(2)} %
                            </Text>
                          </View>
                          <View style={styles.kvCell}>
                            <Text style={styles.kvLabel}>Interest due</Text>
                            <Text style={styles.kvValue}>
                              {formatCurrency(loan.interestDue)}
                            </Text>
                          </View>
                          <View style={styles.kvCell}>
                            <Text style={styles.kvLabel}>Due date</Text>
                            <Text style={styles.kvValue}>
                              {loan.dueDate || '--'}
                            </Text>
                          </View>
                        </View>
                      </View>
                    ))}
                  </View>
                )}
              </View>

              <SecurityNoticeCard />
            </View>
          )}

          {/* TAB 3: TRANSACTION DETAILS */}
          {activeTab === 'transactions' && (
            <View style={styles.tabBody}>
              <View style={styles.card}>
                <View style={styles.cardHeaderRow}>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.sectionTitle}>Transaction details</Text>
                    <Text style={styles.sectionSub}>Last 90 days</Text>
                  </View>
                  <TouchableOpacity
                    onPress={() => loadTabData('transactions', true)}
                    disabled={isRefreshing}
                    style={styles.refreshBtn}
                  >
                    <Feather name="refresh-cw" size={13} color="#0047AB" />
                    <Text style={styles.refreshBtnText}>Refresh</Text>
                  </TouchableOpacity>
                </View>

                {tabErrors.transactions ? (
                  <View style={styles.errorBox}>
                    <Text style={styles.errorText}>
                      {tabErrors.transactions}
                    </Text>
                    <TouchableOpacity
                      onPress={() => loadTabData('transactions', true)}
                      style={styles.retryBtn}
                    >
                      <Text style={styles.retryBtnText}>Retry</Text>
                    </TouchableOpacity>
                  </View>
                ) : !transactionsData ? (
                  <View style={styles.emptyCenter}>
                    <ActivityIndicator size="small" color="#0047AB" />
                    <Text style={styles.mutedText}>
                      Loading live transactions...
                    </Text>
                  </View>
                ) : transactionsData.transactions.length === 0 ? (
                  <View style={styles.emptyCenter}>
                    <View style={styles.emptyIconBox}>
                      <Feather name="file-text" size={20} color="#0047AB" />
                    </View>
                    <Text style={styles.emptyTitle}>No transactions found</Text>
                    <Text style={styles.mutedText}>
                      Transactions from the last 90 days will appear here.
                    </Text>
                  </View>
                ) : (
                  <View style={{ gap: 10 }}>
                    {transactionsData.transactions.map((txn, idx) => (
                      <View key={txn.id || idx} style={styles.itemCard}>
                        <View style={styles.itemCardHeader}>
                          <View style={styles.txnIconCircle}>
                            <Feather
                              name="arrow-up-right"
                              size={16}
                              color="#0047AB"
                            />
                          </View>
                          <View style={{ flex: 1 }}>
                            <Text style={styles.itemCardTitle}>
                              {txn.description || '--'}
                            </Text>
                            <Text style={styles.itemCardSub}>
                              {txn.date || '--'} • {txn.type || '--'}
                            </Text>
                          </View>
                          <View style={{ alignItems: 'flex-end', gap: 4 }}>
                            <Text style={styles.txnAmount}>
                              {formatCurrency(txn.amount || 0)}
                            </Text>
                            <View style={styles.loanStatusBadge}>
                              <Text style={styles.loanStatusBadgeText}>
                                {txn.status || '--'}
                              </Text>
                            </View>
                          </View>
                        </View>
                      </View>
                    ))}
                  </View>
                )}
              </View>

              <SecurityNoticeCard />
            </View>
          )}
        </ScrollView>

        {/* Profile Modal */}
        <Modal
          visible={isProfileOpen}
          animationType="slide"
          transparent
          onRequestClose={() => setIsProfileOpen(false)}
        >
          <View style={styles.modalBackdrop}>
            <View style={styles.modalSheet}>
              <View style={styles.sheetHandle} />
              <View style={styles.modalHeader}>
                <View style={styles.profileHeaderLeft}>
                  <View style={styles.avatarCircle}>
                    <Text style={styles.avatarInitial}>{profileInitial}</Text>
                  </View>
                  <View>
                    <Text style={styles.modalTitle}>My Profile</Text>
                    <Text style={styles.modalSubtitle}>
                      Volt profile snapshot
                    </Text>
                  </View>
                </View>
                <TouchableOpacity
                  onPress={() => setIsProfileOpen(false)}
                  style={styles.modalCloseBtn}
                >
                  <Feather name="x" size={20} color="#5A6B87" />
                </TouchableOpacity>
              </View>

              <ScrollView
                contentContainerStyle={styles.modalBody}
                showsVerticalScrollIndicator={false}
              >
                {/* Contact */}
                <View style={styles.profileSection}>
                  <View style={styles.profileSectionHeader}>
                    <Feather name="phone" size={14} color="#0047AB" />
                    <Text style={styles.profileSectionTitle}>Contact</Text>
                  </View>
                  <View style={styles.profileRow}>
                    <Text style={styles.profileKey}>Mobile</Text>
                    <Text style={styles.profileVal}>
                      {details?.phone_no || '--'}
                    </Text>
                  </View>
                  <View style={[styles.profileRow, { borderBottomWidth: 0 }]}>
                    <Text style={styles.profileKey}>Email</Text>
                    <Text style={styles.profileVal}>
                      {details?.distributor_email || '--'}
                    </Text>
                  </View>
                </View>

                {/* Identity */}
                <View style={styles.profileSection}>
                  <View style={styles.profileSectionHeader}>
                    <Ionicons name="card-outline" size={15} color="#0047AB" />
                    <Text style={styles.profileSectionTitle}>Identity</Text>
                  </View>
                  <View style={styles.profileRow}>
                    <Text style={styles.profileKey}>PAN</Text>
                    <Text style={styles.profileVal}>
                      {(details?.pan_no || '--').toUpperCase()}
                    </Text>
                  </View>
                  <View style={[styles.profileRow, { borderBottomWidth: 0 }]}>
                    <Text style={styles.profileKey}>Date of birth</Text>
                    <Text style={styles.profileVal}>
                      {formatDobDisplay(details?.dob)}
                    </Text>
                  </View>
                </View>

                {/* Personal Details */}
                <View style={styles.profileSection}>
                  <View style={styles.profileSectionHeader}>
                    <Feather name="user" size={14} color="#0047AB" />
                    <Text style={styles.profileSectionTitle}>
                      Personal details
                    </Text>
                  </View>
                  <View style={styles.profileRow}>
                    <Text style={styles.profileKey}>Full name</Text>
                    <Text style={styles.profileVal}>
                      {details?.distributor_name || '--'}
                    </Text>
                  </View>
                  <View style={styles.profileRow}>
                    <Text style={styles.profileKey}>Gender</Text>
                    <Text style={styles.profileVal}>--</Text>
                  </View>
                  <View style={[styles.profileRow, { borderBottomWidth: 0 }]}>
                    <Text style={styles.profileKey}>Marital status</Text>
                    <Text style={styles.profileVal}>--</Text>
                  </View>
                </View>
              </ScrollView>
            </View>
          </View>
        </Modal>
      </SafeAreaView>
    </View>
  );
}

const styles = StyleSheet.create({
  rootWrapper: {
    flex: 1,
    backgroundColor: '#F4F8FD',
  },
  safeArea: {
    flex: 1,
  },
  loadingScreen: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    gap: 10,
  },
  loadingText: {
    fontSize: 13,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#5A6B87',
  },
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
  headerCenter: {
    flex: 1,
    alignItems: 'center',
  },
  headerTitle: {
    fontSize: 17,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0E204E',
  },
  headerAvatarBtn: {
    width: 38,
    height: 38,
    borderRadius: 12,
    backgroundColor: '#0047AB',
    alignItems: 'center',
    justifyContent: 'center',
  },
  headerAvatarText: {
    fontSize: 15,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#FFFFFF',
  },
  scrollView: {
    flex: 1,
  },
  scrollContent: {
    padding: 16,
    paddingBottom: 36,
    gap: 14,
  },
  bannerCard: {
    borderRadius: 20,
    padding: 20,
    gap: 6,
    overflow: 'hidden',
    shadowColor: '#0A2558',
    shadowOffset: { width: 0, height: 8 },
    shadowOpacity: 0.2,
    shadowRadius: 16,
    elevation: 6,
  },
  bannerGlowCircle: {
    position: 'absolute',
    right: -25,
    top: -25,
    width: 120,
    height: 120,
    borderRadius: 999,
    backgroundColor: 'rgba(255,255,255,0.08)',
  },
  bannerTitle: {
    fontSize: 21,
    fontFamily: 'PlusJakartaSans_800ExtraBold',
    color: '#FFFFFF',
  },
  bannerSubtitle: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: 'rgba(255,255,255,0.84)',
  },
  bannerActions: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 10,
    marginTop: 10,
  },
  primaryBannerBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: '#FFFFFF',
    paddingHorizontal: 14,
    paddingVertical: 10,
    borderRadius: 11,
  },
  primaryBannerBtnText: {
    fontSize: 13,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0E204E',
  },
  outlineBannerBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: 'rgba(255,255,255,0.14)',
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.28)',
    paddingHorizontal: 14,
    paddingVertical: 10,
    borderRadius: 11,
  },
  outlineBannerBtnText: {
    fontSize: 13,
    fontFamily: 'PlusJakartaSans_600SemiBold',
    color: '#FFFFFF',
  },
  tabsRow: {
    gap: 8,
    paddingVertical: 2,
  },
  tabPill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    paddingHorizontal: 14,
    paddingVertical: 9,
    borderRadius: 999,
    borderWidth: 1,
  },
  tabPillActive: {
    backgroundColor: '#0047AB',
    borderColor: '#0047AB',
    shadowColor: '#0047AB',
    shadowOffset: { width: 0, height: 3 },
    shadowOpacity: 0.25,
    shadowRadius: 6,
    elevation: 3,
  },
  tabPillInactive: {
    backgroundColor: '#FFFFFF',
    borderColor: '#DFE7F2',
  },
  tabPillText: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_700Bold',
  },
  tabPillTextActive: {
    color: '#FFFFFF',
  },
  tabPillTextInactive: {
    color: '#0E204E',
  },
  tabBody: {
    gap: 14,
  },
  card: {
    backgroundColor: '#FFFFFF',
    borderRadius: 18,
    padding: 16,
    borderWidth: 1,
    borderColor: '#E2E8F0',
    gap: 14,
    shadowColor: '#0E204E',
    shadowOffset: { width: 0, height: 3 },
    shadowOpacity: 0.05,
    shadowRadius: 10,
    elevation: 2,
  },
  cardHeaderRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 10,
  },
  sectionTitle: {
    fontSize: 15,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0E204E',
  },
  sectionSub: {
    fontSize: 11,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#5A6B87',
    marginTop: 2,
  },
  refreshBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    borderWidth: 1,
    borderColor: '#BFDBFE',
    backgroundColor: '#EFF6FF',
    borderRadius: 10,
    paddingHorizontal: 10,
    paddingVertical: 7,
  },
  refreshBtnText: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_600SemiBold',
    color: '#0047AB',
  },
  errorBox: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 10,
    backgroundColor: '#FEF2F2',
    borderWidth: 1,
    borderColor: '#FECACA',
    borderRadius: 12,
    padding: 12,
  },
  errorText: {
    flex: 1,
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#DC2626',
  },
  retryBtn: {
    borderWidth: 1,
    borderColor: '#FCA5A5',
    borderRadius: 8,
    paddingHorizontal: 10,
    paddingVertical: 5,
    backgroundColor: '#FFFFFF',
  },
  retryBtnText: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_600SemiBold',
    color: '#DC2626',
  },
  emptyCenter: {
    alignItems: 'center',
    justifyContent: 'center',
    paddingVertical: 24,
    gap: 8,
  },
  emptyIconBox: {
    width: 46,
    height: 46,
    borderRadius: 14,
    backgroundColor: '#EFF6FF',
    alignItems: 'center',
    justifyContent: 'center',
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
  tableBox: {
    borderWidth: 1,
    borderColor: '#E2E8F0',
    borderRadius: 14,
    overflow: 'hidden',
  },
  tableHeaderRow: {
    flexDirection: 'row',
    backgroundColor: '#EFF6FF',
    paddingHorizontal: 14,
    paddingVertical: 10,
    borderBottomWidth: 1,
    borderBottomColor: '#E2E8F0',
  },
  tableHeaderText: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0047AB',
  },
  tableDataRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 14,
    paddingVertical: 11,
    borderBottomWidth: 1,
    borderBottomColor: '#EEF2F7',
    gap: 10,
  },
  tableFieldText: {
    flex: 1,
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_600SemiBold',
    color: '#5A6B87',
  },
  tableValueText: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0E204E',
    textAlign: 'right',
  },
  statusBadge: {
    backgroundColor: '#FEF3C7',
    borderWidth: 1,
    borderColor: '#FCD34D',
    borderRadius: 999,
    paddingHorizontal: 10,
    paddingVertical: 4,
  },
  statusBadgeText: {
    fontSize: 11,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#B45309',
  },
  subHeading: {
    fontSize: 13,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0E204E',
  },
  stepsWrap: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 8,
  },
  stepPill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: '#EFF6FF',
    borderWidth: 1,
    borderColor: '#BFDBFE',
    borderRadius: 999,
    paddingHorizontal: 10,
    paddingVertical: 5,
  },
  stepIndexDot: {
    width: 18,
    height: 18,
    borderRadius: 999,
    backgroundColor: '#0047AB',
    alignItems: 'center',
    justifyContent: 'center',
  },
  stepIndexText: {
    fontSize: 10,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#FFFFFF',
  },
  stepPillText: {
    fontSize: 11,
    fontFamily: 'PlusJakartaSans_600SemiBold',
    color: '#0E204E',
  },
  completedText: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_600SemiBold',
    color: '#16A34A',
  },
  metricsGrid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 10,
  },
  metricCard: {
    width: '48%',
    backgroundColor: '#FFFFFF',
    borderRadius: 16,
    padding: 14,
    borderWidth: 1,
    borderColor: '#E2E8F0',
    borderLeftWidth: 4,
    gap: 4,
    shadowColor: '#0E204E',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.04,
    shadowRadius: 8,
    elevation: 2,
  },
  metricLabel: {
    fontSize: 11,
    fontFamily: 'PlusJakartaSans_600SemiBold',
    color: '#5A6B87',
  },
  metricValue: {
    fontSize: 18,
    fontFamily: 'PlusJakartaSans_800ExtraBold',
  },
  itemCard: {
    borderWidth: 1,
    borderColor: '#E2E8F0',
    borderRadius: 14,
    padding: 13,
    backgroundColor: '#F8FAFC',
    gap: 10,
  },
  itemCardHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    gap: 10,
  },
  txnIconCircle: {
    width: 34,
    height: 34,
    borderRadius: 10,
    backgroundColor: '#EFF6FF',
    alignItems: 'center',
    justifyContent: 'center',
  },
  itemCardTitle: {
    fontSize: 14,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0E204E',
  },
  itemCardSub: {
    fontSize: 11,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#5A6B87',
    marginTop: 2,
  },
  loanStatusBadge: {
    backgroundColor: '#DCFCE7',
    borderWidth: 1,
    borderColor: '#BBF7D0',
    borderRadius: 999,
    paddingHorizontal: 9,
    paddingVertical: 3,
  },
  loanStatusBadgeText: {
    fontSize: 11,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#15803D',
  },
  kvGrid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 8,
    paddingTop: 6,
    borderTopWidth: 1,
    borderTopColor: '#E2E8F0',
  },
  kvCell: {
    width: '48%',
    gap: 2,
  },
  kvLabel: {
    fontSize: 10,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#5A6B87',
  },
  kvValue: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0E204E',
  },
  txnAmount: {
    fontSize: 14,
    fontFamily: 'PlusJakartaSans_800ExtraBold',
    color: '#0E204E',
  },
  securityCard: {
    backgroundColor: '#FFFFFF',
    borderRadius: 16,
    padding: 15,
    borderWidth: 1,
    borderColor: '#E2E8F0',
    gap: 8,
  },
  securityHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 7,
  },
  securityTitle: {
    fontSize: 13,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0E204E',
  },
  securityList: {
    gap: 4,
  },
  securityBullet: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#5A6B87',
    lineHeight: 18,
  },
  modalBackdrop: {
    flex: 1,
    backgroundColor: 'rgba(14, 32, 78, 0.52)',
    justifyContent: 'flex-end',
  },
  modalSheet: {
    backgroundColor: '#FFFFFF',
    borderTopLeftRadius: 24,
    borderTopRightRadius: 24,
    maxHeight: '86%',
  },
  sheetHandle: {
    alignSelf: 'center',
    width: 42,
    height: 4,
    borderRadius: 999,
    backgroundColor: '#CBD5E1',
    marginTop: 10,
  },
  modalHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    padding: 18,
    paddingTop: 12,
    borderBottomWidth: 1,
    borderBottomColor: '#EEF2F7',
  },
  profileHeaderLeft: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },
  avatarCircle: {
    width: 44,
    height: 44,
    borderRadius: 14,
    backgroundColor: '#0047AB',
    alignItems: 'center',
    justifyContent: 'center',
  },
  avatarInitial: {
    fontSize: 18,
    fontFamily: 'PlusJakartaSans_800ExtraBold',
    color: '#FFFFFF',
  },
  modalTitle: {
    fontSize: 17,
    fontFamily: 'PlusJakartaSans_800ExtraBold',
    color: '#0E204E',
  },
  modalSubtitle: {
    fontSize: 11,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#5A6B87',
  },
  modalCloseBtn: {
    width: 34,
    height: 34,
    borderRadius: 10,
    backgroundColor: '#F1F5F9',
    alignItems: 'center',
    justifyContent: 'center',
  },
  modalBody: {
    padding: 18,
    gap: 14,
  },
  profileSection: {
    borderWidth: 1,
    borderColor: '#E2E8F0',
    borderRadius: 14,
    paddingHorizontal: 14,
    paddingVertical: 10,
    backgroundColor: '#F8FAFC',
  },
  profileSectionHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    marginBottom: 6,
  },
  profileSectionTitle: {
    fontSize: 13,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0047AB',
  },
  profileRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingVertical: 9,
    borderBottomWidth: 1,
    borderBottomColor: '#E2E8F0',
    gap: 12,
  },
  profileKey: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#5A6B87',
  },
  profileVal: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0E204E',
    flexShrink: 1,
    textAlign: 'right',
  },
});

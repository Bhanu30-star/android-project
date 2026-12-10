import React, { useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  KeyboardAvoidingView,
  Modal,
  Platform,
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
import { LinearGradient } from 'expo-linear-gradient';
import {
  fetchVoltDetails,
  openVoltAccount,
  parseVoltError,
} from '@/api/volt';
import { HomeBackgroundDecorations } from '@/components/dashboard/HomeBackgroundDecorations';
import { openVoltRedirectUrl } from '@/utils/voltBrowser';

const ANNUAL_RATE = 0.108;
const MIN_AMOUNT = 10000;
const SLIDER_MAX_AMOUNT = 5000000;
const STEP_AMOUNT = 5000;

const QUICK_AMOUNTS = [50000, 100000, 230000, 500000, 1000000, 2500000, 5000000];

const KEY_BENEFITS = [
  'No need to sell your mutual funds',
  'Lower interest than a personal loan',
  'Pay interest only on the amount you use',
  'Track all your loans in one place',
  '100% digital and secure',
];

const THINGS_TO_BE_AWARE = [
  'Market volatility can change your limit',
  'Over-borrowing can put your wealth at risk',
  'Interest builds up as you use the credit',
  'Pledged funds stay locked until repayment',
];

const WHY_TRUST_BTHAWK = [
  'Only regulated lending partners',
  'We never hold custody of your investments',
  'Access only with your consent, fully encrypted',
  'Clear interest rates and limits',
  'Built for financial discipline',
];

const LOAN_TERMS = [
  {
    label: 'Interest rate',
    value: '10.8% p.a.',
    description: 'Charged only on the amount used',
    accent: '#0047AB',
  },
  {
    label: 'Processing fee',
    value: '₹1,500 + GST',
    description: 'One-time fee at account activation',
    accent: '#FF6E00',
  },
  {
    label: 'Minimum loan amount',
    value: '₹10,000',
    description: 'Flexible withdrawal after that',
    accent: '#16A34A',
  },
];

const isAtLeast18 = (dobStr: string): boolean => {
  if (!/^\d{4}-\d{2}-\d{2}$/.test(dobStr)) return false;
  const [year, month, day] = dobStr.split('-').map(Number);
  const parsed = new Date(Date.UTC(year, month - 1, day));
  if (
    Number.isNaN(parsed.getTime()) ||
    parsed.getUTCFullYear() !== year ||
    parsed.getUTCMonth() !== month - 1 ||
    parsed.getUTCDate() !== day
  ) {
    return false;
  }
  const now = new Date();
  const cutoff = new Date(
    Date.UTC(now.getUTCFullYear() - 18, now.getUTCMonth(), now.getUTCDate())
  );
  return parsed <= cutoff;
};

export default function LoansAndLiabilitiesScreen() {
  const router = useRouter();

  const [checkingProfile, setCheckingProfile] = useState(true);
  const [amount, setAmount] = useState<number>(230000);
  const [amountInput, setAmountInput] = useState<string>('230000');
  const [trackWidth, setTrackWidth] = useState<number>(1);

  const [isLoanModalOpen, setIsLoanModalOpen] = useState(false);
  const [isSubmitting, setIsSubmitting] = useState(false);

  const [fullName, setFullName] = useState('');
  const [mobileNumber, setMobileNumber] = useState('');
  const [email, setEmail] = useState('');
  const [panNumber, setPanNumber] = useState('');
  const [dob, setDob] = useState('');
  const [accountPurpose, setAccountPurpose] = useState<'select' | 'Business Loan'>('select');
  const [showPurposePicker, setShowPurposePicker] = useState(false);
  const [consent, setConsent] = useState(false);

  const [panError, setPanError] = useState('');
  const [dobError, setDobError] = useState('');
  const [formError, setFormError] = useState('');

  useEffect(() => {
    let active = true;
    fetchVoltDetails()
      .then((data) => {
        if (!active) return;
        if (data.has_customer) {
          setIsLoanModalOpen(false);
          router.replace('/loans-liabilities/status' as never);
          return;
        }
        setFullName(data.distributor_name || '');
        setMobileNumber(data.phone_no || '');
        setEmail(data.distributor_email || '');
        setPanNumber((data.pan_no || '').toUpperCase());
      })
      .catch(() => {
        // Keep page usable if volt details fail to load
      })
      .finally(() => {
        if (active) setCheckingProfile(false);
      });

    return () => {
      active = false;
    };
  }, [router]);

  const updateAmountFromLocationX = (locationX: number) => {
    const width = Math.max(trackWidth, 1);
    const ratio = Math.min(1, Math.max(0, locationX / width));
    const raw = MIN_AMOUNT + ratio * (SLIDER_MAX_AMOUNT - MIN_AMOUNT);
    const stepped = Math.min(
      SLIDER_MAX_AMOUNT,
      Math.max(MIN_AMOUNT, Math.round(raw / STEP_AMOUNT) * STEP_AMOUNT)
    );
    setAmount(stepped);
    setAmountInput(String(stepped));
  };

  const handleAmountChange = (raw: string) => {
    const cleaned = raw.replace(/[^0-9]/g, '');
    setAmountInput(cleaned);
    if (cleaned === '') {
      setAmount(0);
      return;
    }
    const parsed = Number(cleaned);
    if (!Number.isNaN(parsed) && parsed >= 0) {
      setAmount(parsed);
    }
  };

  const handleAmountBlur = () => {
    const parsed = Number(amountInput);
    if (amountInput === '' || Number.isNaN(parsed) || parsed < MIN_AMOUNT) {
      setAmount(MIN_AMOUNT);
      setAmountInput(String(MIN_AMOUNT));
    }
  };

  const handleStepAmount = (delta: number) => {
    const next = Math.min(
      SLIDER_MAX_AMOUNT,
      Math.max(MIN_AMOUNT, (amount || MIN_AMOUNT) + delta)
    );
    setAmount(next);
    setAmountInput(String(next));
  };

  const handleSelectQuickAmount = (val: number) => {
    setAmount(val);
    setAmountInput(String(val));
  };

  const handleOpenModal = () => {
    setPanError('');
    setDobError('');
    setFormError('');
    setIsLoanModalOpen(true);
  };

  const handleOpenAccount = async () => {
    if (isSubmitting) return;

    setPanError('');
    setDobError('');
    setFormError('');

    const cleanedPan = panNumber.trim().toUpperCase();
    const cleanedDob = dob.trim();

    if (!/^[A-Z]{5}[0-9]{4}[A-Z]$/.test(cleanedPan)) {
      setPanError('Please enter a valid PAN number (e.g. ABCDE1234F).');
      return;
    }
    if (!cleanedDob) {
      setDobError('Please enter your date of birth (YYYY-MM-DD).');
      return;
    }
    if (!isAtLeast18(cleanedDob)) {
      setDobError('You must be at least 18 years old (format YYYY-MM-DD).');
      return;
    }
    if (!accountPurpose || accountPurpose === 'select') {
      setFormError('Please select an account purpose.');
      return;
    }
    if (!consent) {
      setFormError('Please accept the consent to proceed.');
      return;
    }

    try {
      setIsSubmitting(true);
      const res = await openVoltAccount({
        pan_no: cleanedPan,
        account_type: accountPurpose,
        dob: cleanedDob,
        consent: true,
      });

      setIsLoanModalOpen(false);
      Alert.alert('Success', res.message || 'Details saved');
      router.replace('/loans-liabilities/status' as never);

      if (res.status === 200 && res.redirect_url) {
        await openVoltRedirectUrl(res.redirect_url);
      }
    } catch (err: unknown) {
      const parsed = parseVoltError(err);
      if (parsed.field === 'pan_no') {
        setPanError(parsed.message);
      } else if (parsed.field === 'dob') {
        setDobError(parsed.message);
      } else {
        setFormError(parsed.message);
      }
    } finally {
      setIsSubmitting(false);
    }
  };

  const isBelowMinimum =
    amountInput === '' ||
    Number.isNaN(Number(amountInput)) ||
    Number(amountInput) < MIN_AMOUNT;
  const effectiveAmount = isBelowMinimum ? 0 : amount;
  const yearlyInterest = Math.round(effectiveAmount * ANNUAL_RATE);
  const monthlyInterest = Math.round((effectiveAmount * ANNUAL_RATE) / 12);
  const dailyInterest = Math.round((effectiveAmount * ANNUAL_RATE) / 365);

  const progressRatio = Math.min(
    1,
    Math.max(
      0,
      (Math.min(Math.max(effectiveAmount, MIN_AMOUNT), SLIDER_MAX_AMOUNT) - MIN_AMOUNT) /
        (SLIDER_MAX_AMOUNT - MIN_AMOUNT)
    )
  );

  if (checkingProfile) {
    return (
      <View style={styles.rootWrapper}>
        <HomeBackgroundDecorations />
        <SafeAreaView style={styles.loadingScreen}>
          <ActivityIndicator size="large" color="#0047AB" />
          <Text style={styles.loadingText}>Loading loan profile...</Text>
        </SafeAreaView>
      </View>
    );
  }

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
              Loans &amp; <Text style={{ color: '#FF6E00' }}>Liabilities</Text>
            </Text>
          </View>
          <View style={styles.headerBadge}>
            <Ionicons name="shield-checkmark" size={16} color="#16A34A" />
          </View>
        </View>

        <ScrollView
          style={styles.scrollView}
          contentContainerStyle={styles.scrollContent}
          showsVerticalScrollIndicator={false}
        >
          {/* Hero Banner */}
          <LinearGradient
            colors={['#0A2558', '#1E3A8A', '#2c3179']}
            start={{ x: 0, y: 0 }}
            end={{ x: 1, y: 1 }}
            style={styles.heroCard}
          >
            <View style={styles.heroGlowCircle} />
            <View style={styles.heroTagPill}>
              <Ionicons name="flash" size={12} color="#FF8C00" />
              <Text style={styles.heroTagText}>
                Instant Credit Against Mutual Funds
              </Text>
            </View>

            <Text style={styles.heroTitle}>
              Borrow against your mutual funds. Keep them invested.
            </Text>
            <Text style={styles.heroSubtitle}>
              Get a credit line against your mutual funds from regulated lending
              partners. See every limit, rate and charge before you apply.
            </Text>

            <TouchableOpacity
              style={styles.heroButton}
              onPress={handleOpenModal}
              activeOpacity={0.85}
            >
              <Text style={styles.heroButtonText}>Apply for Loan</Text>
              <Feather name="arrow-right" size={16} color="#0E204E" />
            </TouchableOpacity>

            <View style={styles.heroTrustRow}>
              <Ionicons name="lock-closed" size={12} color="rgba(255,255,255,0.8)" />
              <Text style={styles.heroFootnote}>
                Secure, transparent and regulated.
              </Text>
            </View>
          </LinearGradient>

          {/* Interest Estimator Card */}
          <View style={styles.card}>
            <View style={styles.cardTitleRow}>
              <View style={styles.cardIconCircle}>
                <Ionicons name="calculator-outline" size={17} color="#0047AB" />
              </View>
              <Text style={styles.cardTitle}>Estimate your interest</Text>
            </View>

            <View style={styles.estimatorHeaderRow}>
              <Text style={styles.estimatorLabel}>Type the amount used (₹)</Text>
              <View style={styles.amountChip}>
                <Text style={styles.estimatorAmountHighlight}>
                  ₹{effectiveAmount.toLocaleString('en-IN')}
                </Text>
              </View>
            </View>

            <View style={styles.amountInputRow}>
              <TouchableOpacity
                onPress={() => handleStepAmount(-25000)}
                style={styles.stepButton}
                activeOpacity={0.7}
              >
                <Feather name="minus" size={16} color="#0047AB" />
              </TouchableOpacity>
              <View style={styles.amountInputWrapper}>
                <Text style={styles.rupeePrefix}>₹</Text>
                <TextInput
                  value={amountInput}
                  onChangeText={handleAmountChange}
                  onBlur={handleAmountBlur}
                  keyboardType="numeric"
                  placeholder="230000"
                  placeholderTextColor="#94A3B8"
                  style={styles.amountTextInput}
                />
              </View>
              <TouchableOpacity
                onPress={() => handleStepAmount(25000)}
                style={styles.stepButton}
                activeOpacity={0.7}
              >
                <Feather name="plus" size={16} color="#0047AB" />
              </TouchableOpacity>
            </View>

            {isBelowMinimum && (
              <Text style={styles.minWarningText}>
                Minimum loan amount is ₹10,000
              </Text>
            )}

            {/* Interactive Touch/Drag Slider */}
            <View style={styles.rangeContainer}>
              <View
                style={styles.sliderTouchArea}
                onLayout={(e) => {
                  setTrackWidth(e.nativeEvent.layout.width);
                }}
                onTouchStart={(e) =>
                  updateAmountFromLocationX(e.nativeEvent.locationX)
                }
                onTouchMove={(e) =>
                  updateAmountFromLocationX(e.nativeEvent.locationX)
                }
              >
                <View style={styles.rangeTrack}>
                  <View
                    style={[
                      styles.rangeFill,
                      { width: `${progressRatio * 100}%` },
                    ]}
                  />
                </View>
                <View
                  style={[
                    styles.sliderThumb,
                    { left: `${progressRatio * 100}%` },
                  ]}
                />
              </View>
              <View style={styles.rangeLabels}>
                <Text style={styles.rangeLabelText}>₹10,000</Text>
                <Text style={styles.rangeLabelText}>₹50,00,000+</Text>
              </View>
            </View>

            {/* Quick Amount Pills */}
            <ScrollView
              horizontal
              showsHorizontalScrollIndicator={false}
              contentContainerStyle={styles.quickPillsRow}
            >
              {QUICK_AMOUNTS.map((val) => {
                const active = amount === val;
                return (
                  <TouchableOpacity
                    key={val}
                    onPress={() => handleSelectQuickAmount(val)}
                    style={[
                      styles.quickPill,
                      active ? styles.quickPillActive : styles.quickPillInactive,
                    ]}
                    activeOpacity={0.75}
                  >
                    <Text
                      style={[
                        styles.quickPillText,
                        active
                          ? styles.quickPillTextActive
                          : styles.quickPillTextInactive,
                      ]}
                    >
                      ₹{val.toLocaleString('en-IN')}
                    </Text>
                  </TouchableOpacity>
                );
              })}
            </ScrollView>

            {/* Interest Breakdown */}
            <View style={styles.interestGrid}>
              <View style={[styles.interestItem, { backgroundColor: '#EFF6FF', borderColor: '#DBEAFE' }]}>
                <Text style={[styles.interestValue, { color: '#0047AB' }]}>
                  ₹{yearlyInterest.toLocaleString('en-IN')}
                </Text>
                <Text style={styles.interestSub}>Per year</Text>
              </View>
              <View style={[styles.interestItem, { backgroundColor: '#FFF7ED', borderColor: '#FFEDD5' }]}>
                <Text style={[styles.interestValue, { color: '#C2410C' }]}>
                  ₹{monthlyInterest.toLocaleString('en-IN')}
                </Text>
                <Text style={styles.interestSub}>Per month</Text>
              </View>
              <View style={[styles.interestItem, { backgroundColor: '#F0FDF4', borderColor: '#DCFCE7' }]}>
                <Text style={[styles.interestValue, { color: '#15803D' }]}>
                  ₹{dailyInterest.toLocaleString('en-IN')}
                </Text>
                <Text style={styles.interestSub}>Per day</Text>
              </View>
            </View>

            <Text style={styles.estimatorNote}>
              Interest applies only to the amount used. Estimate at 10.8% p.a.;
              your actual limit may vary.
            </Text>
          </View>

          {/* What does BTHAWK provide? */}
          <Text style={styles.sectionHeading}>What does BTHAWK provide?</Text>

          {/* Key benefits */}
          <View style={styles.card}>
            <View style={styles.featureHeader}>
              <View style={[styles.featureBadge, { backgroundColor: '#DCFCE7' }]}>
                <Feather name="check" size={14} color="#15803D" />
              </View>
              <Text style={styles.featureTitle}>Key benefits</Text>
            </View>
            {KEY_BENEFITS.map((item, idx) => (
              <View
                key={item}
                style={[
                  styles.featureRow,
                  idx === KEY_BENEFITS.length - 1 && styles.featureRowLast,
                ]}
              >
                <Feather
                  name="check"
                  size={15}
                  color="#16A34A"
                  style={{ marginTop: 2 }}
                />
                <Text style={styles.featureText}>{item}</Text>
              </View>
            ))}
          </View>

          {/* Things to be aware of */}
          <View style={styles.card}>
            <View style={styles.featureHeader}>
              <View style={[styles.featureBadge, { backgroundColor: '#FEF3C7' }]}>
                <Feather name="alert-circle" size={14} color="#B45309" />
              </View>
              <Text style={styles.featureTitle}>Things to be aware of</Text>
            </View>
            {THINGS_TO_BE_AWARE.map((item, idx) => (
              <View
                key={item}
                style={[
                  styles.featureRow,
                  idx === THINGS_TO_BE_AWARE.length - 1 && styles.featureRowLast,
                ]}
              >
                <Text style={styles.awareExclamation}>!</Text>
                <Text style={styles.featureText}>{item}</Text>
              </View>
            ))}
          </View>

          {/* Why trust BTHAWK? */}
          <View style={styles.card}>
            <View style={styles.featureHeader}>
              <View style={[styles.featureBadge, { backgroundColor: '#E0E7FF' }]}>
                <Ionicons name="shield-checkmark-outline" size={14} color="#0047AB" />
              </View>
              <Text style={styles.featureTitle}>Why trust BTHAWK?</Text>
            </View>
            {WHY_TRUST_BTHAWK.map((item, idx) => (
              <View
                key={item}
                style={[
                  styles.featureRow,
                  idx === WHY_TRUST_BTHAWK.length - 1 && styles.featureRowLast,
                ]}
              >
                <View style={styles.trustDot} />
                <Text style={styles.featureText}>{item}</Text>
              </View>
            ))}
          </View>

          {/* Loan terms and charges */}
          <View style={styles.card}>
            <View style={styles.cardTitleRow}>
              <View style={[styles.cardIconCircle, { backgroundColor: '#FFF7ED' }]}>
                <Feather name="file-text" size={16} color="#FF6E00" />
              </View>
              <Text style={styles.cardTitle}>Loan terms and charges</Text>
            </View>
            <View style={styles.termsList}>
              {LOAN_TERMS.map((term, idx) => (
                <View
                  key={term.label}
                  style={[
                    styles.termItem,
                    idx < LOAN_TERMS.length - 1 && styles.termItemBorder,
                  ]}
                >
                  <Text style={styles.termLabel}>{term.label}</Text>
                  <Text style={[styles.termValue, { color: term.accent }]}>
                    {term.value}
                  </Text>
                  <Text style={styles.termDesc}>{term.description}</Text>
                </View>
              ))}
            </View>
            <Text style={styles.termsFootnote}>
              Your final credit limit and terms may vary based on your portfolio
              value and your lending partner&apos;s assessment.
            </Text>
          </View>
        </ScrollView>

        {/* Open Loan Account Modal */}
        <Modal
          visible={isLoanModalOpen}
          animationType="slide"
          transparent
          onRequestClose={() => {
            if (!isSubmitting) setIsLoanModalOpen(false);
          }}
        >
          <KeyboardAvoidingView
            behavior={Platform.OS === 'ios' ? 'padding' : undefined}
            style={styles.modalBackdrop}
          >
            <View style={styles.modalSheet}>
              <View style={styles.sheetHandle} />
              <View style={styles.modalHeader}>
                <View style={{ flex: 1 }}>
                  <Text style={styles.modalTitle}>Open Loan Account</Text>
                  <Text style={styles.modalSubtitle}>
                    Complete your details to activate credit access
                  </Text>
                </View>
                <TouchableOpacity
                  onPress={() => {
                    if (!isSubmitting) setIsLoanModalOpen(false);
                  }}
                  style={styles.modalCloseBtn}
                >
                  <Feather name="x" size={20} color="#5A6B87" />
                </TouchableOpacity>
              </View>

              <ScrollView
                showsVerticalScrollIndicator={false}
                contentContainerStyle={styles.modalBody}
              >
                {/* Eligibility Banner */}
                <View style={styles.eligibilityBox}>
                  <Ionicons
                    name="checkmark-circle"
                    size={20}
                    color="#16A34A"
                    style={{ marginTop: 1 }}
                  />
                  <Text style={styles.eligibilityText}>
                    <Text style={{ fontWeight: '700', color: '#0E204E' }}>
                      Good news!{' '}
                    </Text>
                    You&apos;re eligible for a loan against your mutual funds.
                    Your investments stay intact while you access instant credit.
                  </Text>
                </View>

                {Boolean(formError) && (
                  <View style={styles.errorBanner}>
                    <Feather name="alert-circle" size={16} color="#DC2626" />
                    <Text style={styles.errorBannerText}>{formError}</Text>
                  </View>
                )}

                {/* Read-only Fields */}
                <View style={styles.fieldGroup}>
                  <Text style={styles.fieldLabel}>Full name</Text>
                  <TextInput
                    value={fullName}
                    editable={false}
                    placeholder="As on your PAN card"
                    style={[styles.textInput, styles.disabledInput]}
                  />
                </View>

                <View style={styles.fieldGroup}>
                  <Text style={styles.fieldLabel}>
                    Mobile number <Text style={styles.reqStar}>*</Text>
                  </Text>
                  <TextInput
                    value={mobileNumber}
                    editable={false}
                    placeholder="10-digit mobile number"
                    style={[styles.textInput, styles.disabledInput]}
                  />
                </View>

                <View style={styles.fieldGroup}>
                  <Text style={styles.fieldLabel}>Email address</Text>
                  <TextInput
                    value={email}
                    editable={false}
                    placeholder="name@example.com"
                    style={[styles.textInput, styles.disabledInput]}
                  />
                </View>

                {/* Editable Fields */}
                <View style={styles.fieldGroup}>
                  <Text style={styles.fieldLabel}>
                    PAN number <Text style={styles.reqStar}>*</Text>
                  </Text>
                  <TextInput
                    value={panNumber}
                    editable={!isSubmitting}
                    maxLength={10}
                    autoCapitalize="characters"
                    placeholder="ABCDE1234F"
                    placeholderTextColor="#94A3B8"
                    onChangeText={(txt) => {
                      setPanNumber(txt.toUpperCase());
                      if (panError) setPanError('');
                      if (formError) setFormError('');
                    }}
                    style={[
                      styles.textInput,
                      panError ? styles.inputErrorBorder : undefined,
                    ]}
                  />
                  {Boolean(panError) && (
                    <Text style={styles.fieldErrorText}>{panError}</Text>
                  )}
                </View>

                <View style={styles.fieldGroup}>
                  <Text style={styles.fieldLabel}>
                    Date of birth (YYYY-MM-DD){' '}
                    <Text style={styles.reqStar}>*</Text>
                  </Text>
                  <TextInput
                    value={dob}
                    editable={!isSubmitting}
                    maxLength={10}
                    placeholder="2000-01-15"
                    placeholderTextColor="#94A3B8"
                    onChangeText={(txt) => {
                      setDob(txt);
                      if (dobError) setDobError('');
                      if (formError) setFormError('');
                    }}
                    style={[
                      styles.textInput,
                      dobError ? styles.inputErrorBorder : undefined,
                    ]}
                  />
                  {Boolean(dobError) && (
                    <Text style={styles.fieldErrorText}>{dobError}</Text>
                  )}
                </View>

                <View style={styles.fieldGroup}>
                  <Text style={styles.fieldLabel}>Account purpose</Text>
                  <TouchableOpacity
                    disabled={isSubmitting}
                    onPress={() => setShowPurposePicker((p) => !p)}
                    style={styles.selectTrigger}
                    activeOpacity={0.75}
                  >
                    <Text
                      style={[
                        styles.selectTriggerText,
                        accountPurpose === 'select' && { color: '#8FA0B8' },
                      ]}
                    >
                      {accountPurpose === 'select'
                        ? 'Select purpose'
                        : accountPurpose}
                    </Text>
                    <Feather name="chevron-down" size={16} color="#5A6B87" />
                  </TouchableOpacity>
                  {showPurposePicker && (
                    <View style={styles.selectDropdown}>
                      {(['select', 'Business Loan'] as const).map((option) => (
                        <TouchableOpacity
                          key={option}
                          onPress={() => {
                            setAccountPurpose(option);
                            setShowPurposePicker(false);
                            if (formError) setFormError('');
                          }}
                          style={styles.selectOption}
                        >
                          <Text
                            style={[
                              styles.selectOptionText,
                              accountPurpose === option && {
                                color: '#0047AB',
                                fontWeight: '700',
                              },
                            ]}
                          >
                            {option === 'select' ? 'Select' : option}
                          </Text>
                        </TouchableOpacity>
                      ))}
                    </View>
                  )}
                </View>

                {/* Consent Checkbox */}
                <TouchableOpacity
                  disabled={isSubmitting}
                  onPress={() => {
                    setConsent((prev) => !prev);
                    if (formError) setFormError('');
                  }}
                  style={styles.consentBox}
                  activeOpacity={0.8}
                >
                  <View
                    style={[
                      styles.checkbox,
                      consent && styles.checkboxChecked,
                    ]}
                  >
                    {consent && (
                      <Feather name="check" size={13} color="#FFFFFF" />
                    )}
                  </View>
                  <Text style={styles.consentText}>
                    I consent to share my details for account creation and
                    future loan processing.
                  </Text>
                </TouchableOpacity>
              </ScrollView>

              <View style={styles.modalFooter}>
                <TouchableOpacity
                  disabled={isSubmitting}
                  onPress={() => setIsLoanModalOpen(false)}
                  style={styles.cancelBtn}
                >
                  <Text style={styles.cancelBtnText}>Cancel</Text>
                </TouchableOpacity>
                <TouchableOpacity
                  disabled={isSubmitting}
                  onPress={handleOpenAccount}
                  style={[styles.submitBtn, isSubmitting && { opacity: 0.7 }]}
                >
                  <Text style={styles.submitBtnText}>
                    {isSubmitting ? 'Please wait...' : 'Open Account'}
                  </Text>
                </TouchableOpacity>
              </View>
            </View>
          </KeyboardAvoidingView>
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
  headerBadge: {
    width: 38,
    height: 38,
    borderRadius: 12,
    backgroundColor: '#DCFCE7',
    alignItems: 'center',
    justifyContent: 'center',
  },
  scrollView: {
    flex: 1,
  },
  scrollContent: {
    padding: 16,
    paddingBottom: 36,
    gap: 16,
  },
  heroCard: {
    borderRadius: 20,
    padding: 22,
    gap: 12,
    overflow: 'hidden',
    shadowColor: '#0A2558',
    shadowOffset: { width: 0, height: 8 },
    shadowOpacity: 0.2,
    shadowRadius: 16,
    elevation: 6,
  },
  heroGlowCircle: {
    position: 'absolute',
    right: -30,
    top: -30,
    width: 140,
    height: 140,
    borderRadius: 999,
    backgroundColor: 'rgba(255,255,255,0.08)',
  },
  heroTagPill: {
    alignSelf: 'flex-start',
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: 'rgba(255,255,255,0.14)',
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 999,
  },
  heroTagText: {
    fontSize: 11,
    fontFamily: 'PlusJakartaSans_600SemiBold',
    color: '#FFFFFF',
  },
  heroTitle: {
    fontSize: 21,
    fontFamily: 'PlusJakartaSans_800ExtraBold',
    color: '#FFFFFF',
    lineHeight: 28,
  },
  heroSubtitle: {
    fontSize: 13,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: 'rgba(255,255,255,0.86)',
    lineHeight: 19,
  },
  heroButton: {
    alignSelf: 'flex-start',
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    backgroundColor: '#FFFFFF',
    paddingHorizontal: 20,
    paddingVertical: 12,
    borderRadius: 12,
    marginTop: 4,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 3 },
    shadowOpacity: 0.12,
    shadowRadius: 6,
    elevation: 3,
  },
  heroButtonText: {
    color: '#0E204E',
    fontFamily: 'PlusJakartaSans_700Bold',
    fontSize: 14,
  },
  heroTrustRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
  },
  heroFootnote: {
    fontSize: 11,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: 'rgba(255,255,255,0.78)',
  },
  card: {
    backgroundColor: '#FFFFFF',
    borderRadius: 18,
    padding: 16,
    borderWidth: 1,
    borderColor: '#E2E8F0',
    gap: 12,
    shadowColor: '#0E204E',
    shadowOffset: { width: 0, height: 3 },
    shadowOpacity: 0.05,
    shadowRadius: 10,
    elevation: 2,
  },
  cardTitleRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
  },
  cardIconCircle: {
    width: 32,
    height: 32,
    borderRadius: 10,
    backgroundColor: '#EFF6FF',
    alignItems: 'center',
    justifyContent: 'center',
  },
  cardTitle: {
    fontSize: 16,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0E204E',
  },
  estimatorHeaderRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  estimatorLabel: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_600SemiBold',
    color: '#5A6B87',
  },
  amountChip: {
    backgroundColor: '#EFF6FF',
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 999,
  },
  estimatorAmountHighlight: {
    fontSize: 13,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0047AB',
  },
  amountInputRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  stepButton: {
    width: 42,
    height: 44,
    borderRadius: 12,
    borderWidth: 1,
    borderColor: '#DFE7F2',
    backgroundColor: '#F4F8FD',
    alignItems: 'center',
    justifyContent: 'center',
  },
  amountInputWrapper: {
    flex: 1,
    height: 44,
    borderRadius: 12,
    borderWidth: 1,
    borderColor: '#DFE7F2',
    backgroundColor: '#F8FAFC',
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: 14,
  },
  rupeePrefix: {
    fontSize: 16,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#5A6B87',
    marginRight: 4,
  },
  amountTextInput: {
    flex: 1,
    fontSize: 16,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0E204E',
  },
  minWarningText: {
    fontSize: 11,
    fontFamily: 'PlusJakartaSans_600SemiBold',
    color: '#D97706',
  },
  rangeContainer: {
    gap: 2,
  },
  sliderTouchArea: {
    height: 28,
    justifyContent: 'center',
    position: 'relative',
  },
  rangeTrack: {
    height: 7,
    borderRadius: 999,
    backgroundColor: '#E2E8F0',
    overflow: 'hidden',
  },
  rangeFill: {
    height: '100%',
    backgroundColor: '#0047AB',
    borderRadius: 999,
  },
  sliderThumb: {
    position: 'absolute',
    marginLeft: -10,
    width: 20,
    height: 20,
    borderRadius: 999,
    backgroundColor: '#FFFFFF',
    borderWidth: 3,
    borderColor: '#0047AB',
    shadowColor: '#0047AB',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.3,
    shadowRadius: 4,
    elevation: 3,
  },
  rangeLabels: {
    flexDirection: 'row',
    justifyContent: 'space-between',
  },
  rangeLabelText: {
    fontSize: 10,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#8FA0B8',
  },
  quickPillsRow: {
    gap: 8,
    paddingVertical: 2,
  },
  quickPill: {
    paddingHorizontal: 12,
    paddingVertical: 7,
    borderRadius: 999,
    borderWidth: 1,
  },
  quickPillActive: {
    backgroundColor: '#0047AB',
    borderColor: '#0047AB',
  },
  quickPillInactive: {
    backgroundColor: '#F8FAFC',
    borderColor: '#DFE7F2',
  },
  quickPillText: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_600SemiBold',
  },
  quickPillTextActive: {
    color: '#FFFFFF',
  },
  quickPillTextInactive: {
    color: '#0E204E',
  },
  interestGrid: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    gap: 8,
    paddingTop: 4,
  },
  interestItem: {
    flex: 1,
    borderRadius: 12,
    borderWidth: 1,
    padding: 11,
  },
  interestValue: {
    fontSize: 15,
    fontFamily: 'PlusJakartaSans_800ExtraBold',
  },
  interestSub: {
    fontSize: 10,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#5A6B87',
    marginTop: 2,
  },
  estimatorNote: {
    fontSize: 11,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#5A6B87',
    lineHeight: 16,
  },
  sectionHeading: {
    fontSize: 17,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0E204E',
    marginTop: 4,
  },
  featureHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
  },
  featureBadge: {
    width: 28,
    height: 28,
    borderRadius: 9,
    alignItems: 'center',
    justifyContent: 'center',
  },
  featureTitle: {
    fontSize: 15,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0E204E',
  },
  featureRow: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: 10,
    paddingBottom: 10,
    borderBottomWidth: 1,
    borderBottomColor: '#EEF2F7',
  },
  featureRowLast: {
    borderBottomWidth: 0,
    paddingBottom: 0,
  },
  featureText: {
    flex: 1,
    fontSize: 13,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#5A6B87',
    lineHeight: 19,
  },
  awareExclamation: {
    width: 15,
    textAlign: 'center',
    fontFamily: 'PlusJakartaSans_800ExtraBold',
    color: '#D97706',
    fontSize: 14,
  },
  trustDot: {
    width: 7,
    height: 7,
    borderRadius: 999,
    backgroundColor: '#0047AB',
    marginTop: 6,
    marginHorizontal: 4,
  },
  termsList: {
    gap: 12,
  },
  termItem: {
    paddingBottom: 12,
  },
  termItemBorder: {
    borderBottomWidth: 1,
    borderBottomColor: '#EEF2F7',
  },
  termLabel: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_600SemiBold',
    color: '#5A6B87',
  },
  termValue: {
    fontSize: 21,
    fontFamily: 'PlusJakartaSans_800ExtraBold',
    marginTop: 2,
  },
  termDesc: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#5A6B87',
    marginTop: 2,
  },
  termsFootnote: {
    fontSize: 11,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#5A6B87',
    paddingTop: 10,
    borderTopWidth: 1,
    borderTopColor: '#EEF2F7',
    lineHeight: 16,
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
    maxHeight: '91%',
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
    alignItems: 'flex-start',
    padding: 18,
    paddingTop: 12,
    borderBottomWidth: 1,
    borderBottomColor: '#EEF2F7',
  },
  modalTitle: {
    fontSize: 18,
    fontFamily: 'PlusJakartaSans_800ExtraBold',
    color: '#0E204E',
  },
  modalSubtitle: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#5A6B87',
    marginTop: 2,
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
  eligibilityBox: {
    flexDirection: 'row',
    gap: 10,
    backgroundColor: '#F0FDF4',
    borderWidth: 1,
    borderColor: '#BBF7D0',
    borderRadius: 12,
    padding: 12,
  },
  eligibilityText: {
    flex: 1,
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#166534',
    lineHeight: 18,
  },
  errorBanner: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    backgroundColor: '#FEF2F2',
    borderWidth: 1,
    borderColor: '#FECACA',
    borderRadius: 10,
    padding: 10,
  },
  errorBannerText: {
    flex: 1,
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#DC2626',
  },
  fieldGroup: {
    gap: 5,
  },
  fieldLabel: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_600SemiBold',
    color: '#0E204E',
  },
  reqStar: {
    color: '#DC2626',
  },
  textInput: {
    height: 44,
    borderRadius: 11,
    borderWidth: 1,
    borderColor: '#DFE7F2',
    backgroundColor: '#FFFFFF',
    paddingHorizontal: 12,
    fontSize: 14,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#0E204E',
  },
  disabledInput: {
    backgroundColor: '#F1F5F9',
    color: '#64748B',
  },
  inputErrorBorder: {
    borderColor: '#DC2626',
  },
  fieldErrorText: {
    fontSize: 11,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#DC2626',
  },
  selectTrigger: {
    height: 44,
    borderRadius: 11,
    borderWidth: 1,
    borderColor: '#DFE7F2',
    backgroundColor: '#FFFFFF',
    paddingHorizontal: 12,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  selectTriggerText: {
    fontSize: 14,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#0E204E',
  },
  selectDropdown: {
    borderWidth: 1,
    borderColor: '#DFE7F2',
    borderRadius: 11,
    backgroundColor: '#FFFFFF',
    marginTop: 4,
    overflow: 'hidden',
  },
  selectOption: {
    paddingHorizontal: 12,
    paddingVertical: 11,
    borderBottomWidth: 1,
    borderBottomColor: '#F1F5F9',
  },
  selectOptionText: {
    fontSize: 14,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#0E204E',
  },
  consentBox: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: 10,
    borderWidth: 1,
    borderColor: '#DFE7F2',
    borderRadius: 12,
    padding: 12,
    backgroundColor: '#F8FAFC',
  },
  checkbox: {
    width: 20,
    height: 20,
    borderRadius: 6,
    borderWidth: 1.5,
    borderColor: '#94A3B8',
    alignItems: 'center',
    justifyContent: 'center',
    marginTop: 1,
    backgroundColor: '#FFFFFF',
  },
  checkboxChecked: {
    backgroundColor: '#0047AB',
    borderColor: '#0047AB',
  },
  consentText: {
    flex: 1,
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#5A6B87',
    lineHeight: 18,
  },
  modalFooter: {
    flexDirection: 'row',
    gap: 10,
    padding: 16,
    borderTopWidth: 1,
    borderTopColor: '#EEF2F7',
  },
  cancelBtn: {
    flex: 1,
    height: 46,
    borderRadius: 12,
    borderWidth: 1,
    borderColor: '#DFE7F2',
    alignItems: 'center',
    justifyContent: 'center',
  },
  cancelBtnText: {
    fontSize: 14,
    fontFamily: 'PlusJakartaSans_600SemiBold',
    color: '#0E204E',
  },
  submitBtn: {
    flex: 1.4,
    height: 46,
    borderRadius: 12,
    backgroundColor: '#0047AB',
    alignItems: 'center',
    justifyContent: 'center',
  },
  submitBtnText: {
    fontSize: 14,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#FFFFFF',
  },
});

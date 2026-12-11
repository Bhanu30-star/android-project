import React, { useState, useMemo } from 'react';
import {
  View,
  Text,
  StyleSheet,
  ScrollView,
  TouchableOpacity,
  ActivityIndicator,
  Alert,
  Image,
} from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { LinearGradient } from 'expo-linear-gradient';
import { Feather, Ionicons } from '@expo/vector-icons';
import { useRouter } from 'expo-router';
import * as ImagePicker from 'expo-image-picker';
import { Colors, Shadows } from '@/theme';
import {
  useProfileQuery,
  useUpdateProfileMutation,
  useUploadProfileImageMutation,
  ProfileDetails,
  FALLBACK_PROFILE,
  getFullImageUrl,
  isLocalFileUri,
} from '@/api/profile';
import { useNetworkStatus } from '@/hooks/useNetworkStatus';
import { FormInput } from '../common/FormInput';
import { ImageUploadTile } from '../common/ImageUploadTile';
import { OfflineBanner } from '../common/OfflineBanner';
import { Toast } from '../common/Toast';
import { ChangePasswordSheet } from './ChangePasswordSheet';
import { QrScannerSheet } from '../modals/QrScannerSheet';
import { ProfileAccountSection } from './ProfileAccountSection';
import {
  ProfileSubscriptionSection,
  ProfileTermsSection,
  ProfileCharteredSection,
} from './ProfileExtraTabs';

type ProfileTab = 'personal' | 'subscription' | 'account' | 'terms' | 'finance';

interface ProfileFormInnerProps {
  initialProfile: ProfileDetails;
  onGoBack: () => void;
}

const ProfileFormInner: React.FC<ProfileFormInnerProps> = ({
  initialProfile,
  onGoBack,
}) => {
  const router = useRouter();
  const insets = useSafeAreaInsets();
  const isOnline = useNetworkStatus();
  const updateProfileMutation = useUpdateProfileMutation();
  const uploadAvatarMutation = useUploadProfileImageMutation();

  const [activeTab, setActiveTab] = useState<ProfileTab>('personal');
  const [showChangePassword, setShowChangePassword] = useState(false);
  const [qrScannerVisible, setQrScannerVisible] = useState(false);

  const [toastConfig, setToastConfig] = useState<{
    visible: boolean;
    message: string;
    type: 'success' | 'error';
  }>({ visible: false, message: '', type: 'success' });

  const showToast = (message: string, type: 'success' | 'error') => {
    setToastConfig({ visible: true, message, type });
  };

  // Initial resolved image URLs
  const initialQrUrl = getFullImageUrl(initialProfile.bank_qr_code);
  const initialLogoUrl = getFullImageUrl(initialProfile.company_logo);
  const initialAvatarUrl = getFullImageUrl(initialProfile.profile_image);

  // Form Fields State
  const [firmName, setFirmName] = useState(initialProfile.distributor_name || '');
  const [firmNameHindi, setFirmNameHindi] = useState(initialProfile.distributor_name_in_hindi || '');
  const [email, setEmail] = useState(initialProfile.distributor_email || '');
  const [mobileNumber, setMobileNumber] = useState(
    initialProfile.mobile_no || initialProfile.primary_no || ''
  );
  const [secondaryPhone, setSecondaryPhone] = useState(
    initialProfile.phone_no || initialProfile.secondary_no || ''
  );
  const [address, setAddress] = useState(initialProfile.distributor_address || '');
  const [addressHindi, setAddressHindi] = useState(initialProfile.distributor_address_in_hindi || '');
  const [businessDescription, setBusinessDescription] = useState(
    initialProfile.business_description || initialProfile.description || ''
  );

  // Tax & Registration
  const [gstin, setGstin] = useState(initialProfile.gstin || initialProfile.gstin_no || '');
  const [panNumber, setPanNumber] = useState(initialProfile.pan_no || '');
  const [country, setCountry] = useState(initialProfile.country || 'India');
  const [dlnNo, setDlnNo] = useState(initialProfile.dln_no || '');
  const [foodLicenseNo, setFoodLicenseNo] = useState(initialProfile.food_license || '');
  const [udyamRegNo, setUdyamRegNo] = useState(initialProfile.udyam_no || '');
  const [tcsApplicable, setTcsApplicable] = useState<'Yes' | 'No'>(
    initialProfile.tcs_applicable || 'No'
  );

  // Portal Logins
  const [gstUsername, setGstUsername] = useState(initialProfile.gst_username || '');
  const [gstPassword, setGstPassword] = useState(initialProfile.gst_password || '');
  const [itrUsername, setItrUsername] = useState(initialProfile.itr_username || '');
  const [itrPassword, setItrPassword] = useState(initialProfile.itr_password || '');

  // Uploads
  const [bankQrUri, setBankQrUri] = useState<string | null>(initialQrUrl);
  const [companyLogoUri, setCompanyLogoUri] = useState<string | null>(initialLogoUrl);
  const [profileAvatarUri, setProfileAvatarUri] = useState<string | null>(initialAvatarUrl);

  const isDirty = useMemo(() => {
    return (
      firmName !== (initialProfile.distributor_name ?? '') ||
      firmNameHindi !== (initialProfile.distributor_name_in_hindi ?? '') ||
      email !== (initialProfile.distributor_email ?? '') ||
      mobileNumber !== (initialProfile.mobile_no || initialProfile.primary_no || '') ||
      secondaryPhone !== (initialProfile.phone_no || initialProfile.secondary_no || '') ||
      address !== (initialProfile.distributor_address ?? '') ||
      addressHindi !== (initialProfile.distributor_address_in_hindi ?? '') ||
      businessDescription !== (initialProfile.business_description || initialProfile.description || '') ||
      gstin !== (initialProfile.gstin || initialProfile.gstin_no || '') ||
      panNumber !== (initialProfile.pan_no ?? '') ||
      country !== (initialProfile.country || 'India') ||
      dlnNo !== (initialProfile.dln_no ?? '') ||
      foodLicenseNo !== (initialProfile.food_license ?? '') ||
      udyamRegNo !== (initialProfile.udyam_no ?? '') ||
      tcsApplicable !== (initialProfile.tcs_applicable || 'No') ||
      gstUsername !== (initialProfile.gst_username ?? '') ||
      gstPassword !== (initialProfile.gst_password ?? '') ||
      itrUsername !== (initialProfile.itr_username ?? '') ||
      itrPassword !== (initialProfile.itr_password ?? '') ||
      bankQrUri !== initialQrUrl ||
      companyLogoUri !== initialLogoUrl
    );
  }, [
    initialProfile,
    initialQrUrl,
    initialLogoUrl,
    firmName,
    firmNameHindi,
    email,
    mobileNumber,
    secondaryPhone,
    address,
    addressHindi,
    businessDescription,
    gstin,
    panNumber,
    country,
    dlnNo,
    foodLicenseNo,
    udyamRegNo,
    tcsApplicable,
    gstUsername,
    gstPassword,
    itrUsername,
    itrPassword,
    bankQrUri,
    companyLogoUri,
  ]);

  // Validations matching Web clientprofile.tsx
  const validateFirmName = (val: string): string | null => {
    if (!val || val.trim().length < 2) return 'Firm name required';
    return null;
  };

  const validateEmail = (val: string): string | null => {
    if (!val || !val.trim()) return 'Email is required';
    if (!/^\S+@\S+\.\S+$/.test(val.trim())) return 'Invalid email format';
    return null;
  };

  const validateMobile = (val: string): string | null => {
    if (!val) return '10-digit mobile required';
    const cleaned = val.replace(/\D/g, '');
    if (!/^[6-9]\d{9}$/.test(cleaned)) return 'Enter valid 10-digit mobile number';
    return null;
  };

  const validateGstin = (val: string): string | null => {
    if (!val || val.trim() === '') return null;
    if (val.trim().length !== 15) return 'GSTIN must be 15 characters';
    const gstinPattern = /^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/;
    if (!gstinPattern.test(val.trim().toUpperCase())) return 'Invalid GSTIN format';
    return null;
  };

  const validatePan = (val: string): string | null => {
    if (!val || val.trim() === '') return null;
    if (val.trim().length !== 10) return 'PAN must be 10 characters';
    const panPattern = /^[A-Z]{5}[0-9]{4}[A-Z]{1}$/;
    if (!panPattern.test(val.trim().toUpperCase())) return 'Invalid PAN format (e.g. ABCDE1234F)';
    return null;
  };

  const isValid = useMemo(() => {
    if (validateFirmName(firmName)) return false;
    if (validateEmail(email)) return false;
    if (validateMobile(mobileNumber)) return false;
    if (validateGstin(gstin)) return false;
    if (validatePan(panNumber)) return false;
    return true;
  }, [firmName, email, mobileNumber, gstin, panNumber]);

  const handleBack = () => {
    if (isDirty) {
      Alert.alert('Discard changes?', 'You have unsaved changes that will be lost.', [
        { text: 'Keep editing', style: 'cancel' },
        { text: 'Discard', style: 'destructive', onPress: onGoBack },
      ]);
    } else {
      onGoBack();
    }
  };

  // Immediate Avatar Upload (matches Web /profile/upload_profile_img)
  const handleChangeAvatar = async () => {
    try {
      const permission = await ImagePicker.requestMediaLibraryPermissionsAsync();
      if (!permission.granted) {
        Alert.alert('Permission Required', 'Camera roll access needed.');
        return;
      }
      const result = await ImagePicker.launchImageLibraryAsync({
        mediaTypes: ['images'],
        allowsEditing: true,
        aspect: [1, 1],
        quality: 0.85,
      });
      if (!result.canceled && result.assets?.length) {
        const pickedUri = result.assets[0].uri;
        const previousUri = profileAvatarUri;
        setProfileAvatarUri(pickedUri);
        try {
          const res = await uploadAvatarMutation.mutateAsync(pickedUri);
          if (res?.data?.profile_image) {
            setProfileAvatarUri(getFullImageUrl(res.data.profile_image));
          }
          showToast(res.message || 'Profile photo updated', 'success');
        } catch (err: any) {
          setProfileAvatarUri(previousUri);
          showToast(err?.message || 'Failed to upload profile photo', 'error');
        }
      }
    } catch (e: any) {
      Alert.alert('Error', e?.message || 'Failed to select image');
    }
  };

  const handleSave = async () => {
    if (!isDirty || !isValid || !isOnline || updateProfileMutation.isPending) return;

    try {
      const formData = new FormData();
      formData.append('distributor_name', firmName.trim());
      formData.append('distributor_name_in_hindi', firmNameHindi.trim());
      formData.append('distributor_email', email.trim());
      formData.append('mobile_no', mobileNumber.trim());
      formData.append('phone_no', secondaryPhone.trim());
      formData.append('distributor_address', address.trim());
      formData.append('distributor_address_in_hindi', addressHindi.trim());
      formData.append('description', businessDescription.trim());
      formData.append('gstin', gstin.trim().toUpperCase());
      formData.append('pan_no', panNumber.trim().toUpperCase());
      formData.append('country', country.trim() || 'India');
      formData.append('dln_no', dlnNo.trim());
      formData.append('food_license', foodLicenseNo.trim());
      formData.append('udyam_no', udyamRegNo.trim());
      formData.append('tcs_applicable', tcsApplicable);
      formData.append('gst_username', gstUsername.trim());
      formData.append('gst_password', gstPassword);
      formData.append('itr_username', itrUsername.trim());
      formData.append('itr_password', itrPassword);

      if (companyLogoUri && isLocalFileUri(companyLogoUri)) {
        formData.append('company_logo', {
          uri: companyLogoUri,
          name: 'company_logo.jpg',
          type: 'image/jpeg',
        } as any);
      } else if (!companyLogoUri) {
        formData.append('company_logo', '');
      }

      if (bankQrUri && isLocalFileUri(bankQrUri)) {
        formData.append('bank_qr_code', {
          uri: bankQrUri,
          name: 'bank_qr.jpg',
          type: 'image/jpeg',
        } as any);
      } else if (!bankQrUri) {
        formData.append('bank_qr_code', '');
      }

      const res = await updateProfileMutation.mutateAsync(formData);
      showToast(res.message || 'Profile updated successfully!', 'success');
    } catch (err: unknown) {
      const msg = err instanceof Error ? err.message : 'Server error while saving';
      showToast(msg, 'error');
    }
  };

  const isSaving = updateProfileMutation.isPending;
  const isSaveDisabled = !isDirty || !isValid || !isOnline || isSaving;

  const TABS: { key: ProfileTab; label: string; icon: keyof typeof Ionicons.glyphMap }[] = [
    { key: 'personal', label: 'Personal Info', icon: 'person-outline' },
    { key: 'subscription', label: 'Subscription', icon: 'ribbon-outline' },
    { key: 'account', label: 'Bank & UPI', icon: 'card-outline' },
    { key: 'terms', label: 'Terms', icon: 'document-text-outline' },
    { key: 'finance', label: 'CA / Finance', icon: 'briefcase-outline' },
  ];

  return (
    <View style={styles.screen}>
      <Toast
        visible={toastConfig.visible}
        message={toastConfig.message}
        type={toastConfig.type}
        onDismiss={() => setToastConfig((prev) => ({ ...prev, visible: false }))}
      />

      {/* HERO GRADIENT TOP BAR */}
      <LinearGradient
        colors={['#052565', '#0B3F9E', '#1458C8']}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 1 }}
        style={[styles.heroHeader, { paddingTop: Math.max(insets.top, 14) }]}
      >
        <View style={styles.topBarRow}>
          <TouchableOpacity
            style={styles.backCircleBtn}
            onPress={handleBack}
            activeOpacity={0.8}
            accessibilityLabel="Go back"
            accessibilityRole="button"
          >
            <Feather name="chevron-left" size={22} color="#0E204E" />
          </TouchableOpacity>

          <View style={styles.headerTitleWrap}>
            <Text style={styles.topBarTitle}>Business Profile</Text>
            <Text style={styles.topBarSub} numberOfLines={1}>
              {initialProfile.place_of_supply || 'Manage your firm & settings'}
            </Text>
          </View>

          <View style={styles.topBarRight}>
            <TouchableOpacity
              style={styles.qrCircleBtn}
              onPress={() => setQrScannerVisible(true)}
              activeOpacity={0.8}
              accessibilityLabel="Scan Web QR Login"
              accessibilityRole="button"
            >
              <Ionicons name="qr-code-outline" size={18} color="#FFFFFF" />
            </TouchableOpacity>
            {isDirty && activeTab === 'personal' && (
              <TouchableOpacity
                style={styles.saveHeaderBtn}
                onPress={handleSave}
                disabled={isSaveDisabled}
                activeOpacity={0.85}
              >
                <Text style={styles.saveHeaderText}>Save</Text>
              </TouchableOpacity>
            )}
          </View>
        </View>
      </LinearGradient>

      <ScrollView
        style={styles.scrollView}
        contentContainerStyle={[
          styles.scrollContent,
          { paddingBottom: insets.bottom + (activeTab === 'personal' ? 96 : 28) },
        ]}
        showsVerticalScrollIndicator={false}
      >
        <OfflineBanner isOffline={!isOnline} />

        {/* 1. ELEVATED PROFILE HERO CARD */}
        <View style={styles.profileCard}>
          <View style={styles.avatarWrapper}>
            <View style={styles.avatarCircle}>
              {profileAvatarUri ? (
                <Image source={{ uri: profileAvatarUri }} style={styles.avatarImg} />
              ) : (
                <Feather name="user" size={36} color={Colors.primary} />
              )}
              {uploadAvatarMutation.isPending && (
                <View style={styles.avatarOverlay}>
                  <ActivityIndicator size="small" color="#FFFFFF" />
                </View>
              )}
            </View>
            <TouchableOpacity
              style={styles.cameraBadge}
              onPress={handleChangeAvatar}
              disabled={uploadAvatarMutation.isPending}
              activeOpacity={0.8}
              accessibilityLabel="Change profile picture"
              accessibilityRole="button"
            >
              <Feather name="camera" size={13} color="#FFFFFF" />
            </TouchableOpacity>
          </View>

          <Text style={styles.profileName}>
            {firmName || initialProfile.user_name || 'Your Business'}
          </Text>

          <View style={styles.badgeRow}>
            {!!initialProfile.place_of_supply && (
              <View style={styles.locationPill}>
                <Ionicons name="location-outline" size={13} color="#0047AB" />
                <Text style={styles.locationText}>{initialProfile.place_of_supply}</Text>
              </View>
            )}
            {!!initialProfile.renew_date && (
              <View style={styles.renewPill}>
                <Ionicons name="shield-checkmark-outline" size={13} color="#059669" />
                <Text style={styles.renewText}>Valid till {initialProfile.renew_date}</Text>
              </View>
            )}
          </View>

          {/* 3 Contact / Version Info Chips */}
          <View style={styles.infoBoxesContainer}>
            <View style={styles.infoBox}>
              <View style={styles.infoIconChip}>
                <Feather name="smartphone" size={15} color={Colors.primary} />
              </View>
              <Text style={styles.infoBoxLabel}>Mobile</Text>
              <Text style={styles.infoBoxValue} numberOfLines={1}>
                {mobileNumber || '—'}
              </Text>
            </View>

            <View style={styles.infoBox}>
              <View style={styles.infoIconChip}>
                <Feather name="mail" size={15} color={Colors.primary} />
              </View>
              <Text style={styles.infoBoxLabel}>Email</Text>
              <Text style={styles.infoBoxValue} numberOfLines={1}>
                {email || '—'}
              </Text>
            </View>

            <View style={styles.infoBox}>
              <View style={styles.infoIconChip}>
                <Feather name="info" size={15} color={Colors.primary} />
              </View>
              <Text style={styles.infoBoxLabel}>Version</Text>
              <Text style={styles.infoBoxVersion}>{initialProfile.app_version || '1.0.0'}</Text>
            </View>
          </View>
        </View>

        {/* 2. QUICK ACTIONS CARD */}
        <View style={styles.menuCard}>
          <TouchableOpacity
            style={styles.menuRow}
            onPress={() => setShowChangePassword(true)}
            activeOpacity={0.7}
          >
            <View style={[styles.menuIconChip, { backgroundColor: '#EFF6FF' }]}>
              <Feather name="lock" size={17} color="#0047AB" />
            </View>
            <Text style={styles.menuRowText}>Change Password</Text>
            <Feather name="chevron-right" size={18} color="#94A3B8" />
          </TouchableOpacity>

          <View style={styles.menuDivider} />

          <TouchableOpacity
            style={styles.menuRow}
            onPress={() => router.push('/dashboard?tab=settings' as never)}
            activeOpacity={0.7}
          >
            <View style={[styles.menuIconChip, { backgroundColor: '#FFF7ED' }]}>
              <Feather name="sliders" size={17} color="#EA580C" />
            </View>
            <Text style={styles.menuRowText}>App Settings</Text>
            <Feather name="chevron-right" size={18} color="#94A3B8" />
          </TouchableOpacity>

          <View style={styles.menuDivider} />

          <TouchableOpacity
            style={styles.menuRow}
            onPress={() =>
              Alert.alert(
                'Bthawk Updates',
                `Bthawk is running on version ${initialProfile.app_version || '1.0.0'}.`
              )
            }
            activeOpacity={0.7}
          >
            <View style={[styles.menuIconChip, { backgroundColor: '#ECFDF5' }]}>
              <Feather name="check-circle" size={17} color="#059669" />
            </View>
            <Text style={styles.menuRowText}>System Updates</Text>
            <Feather name="chevron-right" size={18} color="#94A3B8" />
          </TouchableOpacity>

          <View style={styles.menuDivider} />

          <TouchableOpacity
            style={styles.menuRow}
            onPress={() =>
              Alert.alert(
                'Help & Support',
                'For assistance, contact Bthawk Support or check FAQs on the Dashboard.'
              )
            }
            activeOpacity={0.7}
          >
            <View style={[styles.menuIconChip, { backgroundColor: '#F3E8FF' }]}>
              <Feather name="help-circle" size={17} color="#7C3AED" />
            </View>
            <Text style={styles.menuRowText}>Help & Support</Text>
            <Feather name="chevron-right" size={18} color="#94A3B8" />
          </TouchableOpacity>
        </View>

        {/* 3. SCROLLABLE PILL TABS */}
        <ScrollView
          horizontal
          showsHorizontalScrollIndicator={false}
          contentContainerStyle={styles.tabsScrollContent}
          style={styles.tabsScroll}
        >
          {TABS.map((t) => {
            const active = activeTab === t.key;
            return (
              <TouchableOpacity
                key={t.key}
                style={[styles.tabPill, active && styles.tabPillActive]}
                onPress={() => setActiveTab(t.key)}
                activeOpacity={0.85}
              >
                <Ionicons
                  name={t.icon}
                  size={15}
                  color={active ? '#FFFFFF' : '#475569'}
                />
                <Text style={[styles.tabPillText, active && styles.tabPillTextActive]}>
                  {t.label}
                </Text>
              </TouchableOpacity>
            );
          })}
        </ScrollView>

        {/* TAB 1: PERSONAL INFO */}
        {activeTab === 'personal' && (
          <>
            <View style={styles.formCard}>
              <View style={styles.sectionHeader}>
                <View style={styles.sectionIcon}>
                  <Ionicons name="business-outline" size={16} color="#0047AB" />
                </View>
                <Text style={styles.cardHeaderTitle}>Business Details</Text>
              </View>

              <FormInput
                label="Firm name"
                required
                placeholder="Enter firm name"
                value={firmName}
                onChangeText={setFirmName}
                onValidate={validateFirmName}
                disabled={isSaving}
              />

              <FormInput
                label="Firm name (Hindi)"
                placeholder="नाम"
                value={firmNameHindi}
                onChangeText={setFirmNameHindi}
                disabled={isSaving}
              />

              <FormInput
                label="Business Email"
                required
                placeholder="Enter email address"
                value={email}
                onChangeText={setEmail}
                onValidate={validateEmail}
                keyboardType="email-address"
                autoCapitalize="none"
                disabled={isSaving}
              />

              <View style={styles.gridRow}>
                <View style={styles.gridCol}>
                  <FormInput
                    label="Mobile number"
                    required
                    placeholder="10-digit mobile"
                    value={mobileNumber}
                    onChangeText={setMobileNumber}
                    onValidate={validateMobile}
                    keyboardType="phone-pad"
                    maxLength={10}
                    disabled={isSaving}
                  />
                </View>
                <View style={styles.gridCol}>
                  <FormInput
                    label="Secondary phone"
                    placeholder="Optional"
                    value={secondaryPhone}
                    onChangeText={setSecondaryPhone}
                    keyboardType="phone-pad"
                    maxLength={12}
                    disabled={isSaving}
                  />
                </View>
              </View>

              <FormInput
                label="Address"
                placeholder="Enter complete office address"
                value={address}
                onChangeText={setAddress}
                multiline
                numberOfLines={3}
                disabled={isSaving}
              />

              <FormInput
                label="Address (Hindi)"
                placeholder="पता"
                value={addressHindi}
                onChangeText={setAddressHindi}
                multiline
                numberOfLines={3}
                disabled={isSaving}
              />

              <FormInput
                label="Business description"
                placeholder="Tell customers about your business"
                value={businessDescription}
                onChangeText={setBusinessDescription}
                multiline
                numberOfLines={3}
                disabled={isSaving}
              />
            </View>

            <View style={styles.formCard}>
              <View style={styles.sectionHeader}>
                <View style={[styles.sectionIcon, { backgroundColor: '#ECFDF5' }]}>
                  <Ionicons name="document-text-outline" size={16} color="#059669" />
                </View>
                <Text style={styles.cardHeaderTitle}>Registration & Tax</Text>
              </View>

              <View style={styles.gridRow}>
                <View style={styles.gridCol}>
                  <FormInput
                    label="GSTIN no"
                    placeholder="Enter GSTIN"
                    value={gstin}
                    onChangeText={(t) => setGstin(t.toUpperCase())}
                    onValidate={validateGstin}
                    autoCapitalize="characters"
                    maxLength={15}
                    disabled={isSaving}
                  />
                </View>
                <View style={styles.gridCol}>
                  <FormInput
                    label="PAN number"
                    placeholder="Enter PAN"
                    value={panNumber}
                    onChangeText={(t) => setPanNumber(t.toUpperCase())}
                    onValidate={validatePan}
                    autoCapitalize="characters"
                    maxLength={10}
                    disabled={isSaving}
                  />
                </View>
              </View>

              <View style={styles.gridRow}>
                <View style={styles.gridCol}>
                  <FormInput
                    label="Country"
                    placeholder="Country"
                    value={country}
                    onChangeText={setCountry}
                    disabled={isSaving}
                  />
                </View>
                <View style={styles.gridCol}>
                  <FormInput
                    label="DLN no"
                    placeholder="Enter DLN no"
                    value={dlnNo}
                    onChangeText={setDlnNo}
                    disabled={isSaving}
                  />
                </View>
              </View>

              <View style={styles.gridRow}>
                <View style={styles.gridCol}>
                  <FormInput
                    label="Food license no"
                    placeholder="Enter number"
                    value={foodLicenseNo}
                    onChangeText={setFoodLicenseNo}
                    disabled={isSaving}
                  />
                </View>
                <View style={styles.gridCol}>
                  <FormInput
                    label="Udyam registration"
                    placeholder="Enter number"
                    value={udyamRegNo}
                    onChangeText={setUdyamRegNo}
                    disabled={isSaving}
                  />
                </View>
              </View>

              <View style={styles.tcsContainer}>
                <Text style={styles.tcsLabel}>TCS applicable</Text>
                <View style={styles.segmentWrapper}>
                  {(['Yes', 'No'] as const).map((opt) => (
                    <TouchableOpacity
                      key={opt}
                      style={[
                        styles.segmentBtn,
                        tcsApplicable === opt && styles.segmentBtnActive,
                      ]}
                      onPress={() => setTcsApplicable(opt)}
                      disabled={isSaving}
                      activeOpacity={0.8}
                    >
                      <Text
                        style={[
                          styles.segmentBtnText,
                          tcsApplicable === opt && styles.segmentBtnTextActive,
                        ]}
                      >
                        {opt}
                      </Text>
                    </TouchableOpacity>
                  ))}
                </View>
              </View>
            </View>

            <View style={styles.formCard}>
              <View style={styles.sectionHeader}>
                <View style={[styles.sectionIcon, { backgroundColor: '#FFF7ED' }]}>
                  <Ionicons name="key-outline" size={16} color="#EA580C" />
                </View>
                <Text style={styles.cardHeaderTitle}>Portal Logins</Text>
              </View>

              <View style={styles.gridRow}>
                <View style={styles.gridCol}>
                  <FormInput
                    label="GST username"
                    placeholder="Username"
                    value={gstUsername}
                    onChangeText={setGstUsername}
                    disabled={isSaving}
                  />
                </View>
                <View style={styles.gridCol}>
                  <FormInput
                    label="GST password"
                    placeholder="Password"
                    value={gstPassword}
                    onChangeText={setGstPassword}
                    isPassword
                    disabled={isSaving}
                  />
                </View>
              </View>

              <View style={styles.gridRow}>
                <View style={styles.gridCol}>
                  <FormInput
                    label="ITR username"
                    placeholder="Username"
                    value={itrUsername}
                    onChangeText={setItrUsername}
                    disabled={isSaving}
                  />
                </View>
                <View style={styles.gridCol}>
                  <FormInput
                    label="ITR password"
                    placeholder="Password"
                    value={itrPassword}
                    onChangeText={setItrPassword}
                    isPassword
                    disabled={isSaving}
                  />
                </View>
              </View>
            </View>

            <View style={styles.formCard}>
              <View style={styles.sectionHeader}>
                <View style={[styles.sectionIcon, { backgroundColor: '#F3E8FF' }]}>
                  <Ionicons name="images-outline" size={16} color="#7C3AED" />
                </View>
                <Text style={styles.cardHeaderTitle}>Brand & QR Uploads</Text>
              </View>

              <View style={styles.uploadGridRow}>
                <ImageUploadTile
                  label="Bank QR code"
                  dimensions="150 × 150 px"
                  iconName="grid"
                  imageUri={bankQrUri}
                  onImageSelected={setBankQrUri}
                  disabled={isSaving}
                />

                <ImageUploadTile
                  label="Company logo"
                  dimensions="150 × 150 px"
                  iconName="camera"
                  imageUri={companyLogoUri}
                  onImageSelected={setCompanyLogoUri}
                  disabled={isSaving}
                />
              </View>
            </View>
          </>
        )}

        {/* TAB 2: SUBSCRIPTION */}
        {activeTab === 'subscription' && (
          <ProfileSubscriptionSection renewDate={initialProfile.renew_date} />
        )}

        {/* TAB 3: ACCOUNT INFO (BANK & UPI) */}
        {activeTab === 'account' && <ProfileAccountSection onToast={showToast} />}

        {/* TAB 4: TERMS & CONDITIONS */}
        {activeTab === 'terms' && <ProfileTermsSection onToast={showToast} />}

        {/* TAB 5: CA / FINANCE INFO */}
        {activeTab === 'finance' && <ProfileCharteredSection onToast={showToast} />}
      </ScrollView>

      {/* FLOATING BOTTOM SAVE BAR (Personal Info only) */}
      {activeTab === 'personal' && (
        <View style={[styles.bottomBar, { paddingBottom: Math.max(insets.bottom, 12) }]}>
          <TouchableOpacity
            style={[styles.saveButton, isSaveDisabled && styles.saveButtonDisabled]}
            onPress={handleSave}
            disabled={isSaveDisabled}
            activeOpacity={0.85}
            accessibilityLabel="Save profile changes"
            accessibilityRole="button"
          >
            {isSaving ? (
              <View style={styles.savingRow}>
                <ActivityIndicator size="small" color="#FFFFFF" />
                <Text style={styles.saveButtonText}>Saving changes...</Text>
              </View>
            ) : (
              <View style={styles.saveRow}>
                <Feather name="save" size={18} color="#FFFFFF" />
                <Text style={styles.saveButtonText}>
                  {isDirty ? 'Save changes' : 'All changes saved'}
                </Text>
              </View>
            )}
          </TouchableOpacity>
        </View>
      )}

      <ChangePasswordSheet
        visible={showChangePassword}
        onClose={() => setShowChangePassword(false)}
        onSuccess={() => {
          setShowChangePassword(false);
          showToast('Password changed successfully', 'success');
        }}
      />

      <QrScannerSheet
        visible={qrScannerVisible}
        onClose={() => setQrScannerVisible(false)}
      />
    </View>
  );
};

export const ProfileScreen: React.FC<{ onGoBack: () => void }> = ({ onGoBack }) => {
  const { data: profile, isLoading } = useProfileQuery();
  const currentProfile = profile || FALLBACK_PROFILE;

  if (isLoading && !profile) {
    return (
      <View style={[styles.screen, { justifyContent: 'center', alignItems: 'center' }]}>
        <ActivityIndicator size="large" color={Colors.primary} />
        <Text style={{ marginTop: 10, color: '#64748B', fontSize: 13 }}>Loading profile...</Text>
      </View>
    );
  }

  return (
    <ProfileFormInner
      key={`${currentProfile.distributor_id || 'p'}-${currentProfile.distributor_name || ''}`}
      initialProfile={currentProfile}
      onGoBack={onGoBack}
    />
  );
};

const styles = StyleSheet.create({
  screen: {
    flex: 1,
    backgroundColor: '#F1F5F9',
  },
  heroHeader: {
    paddingHorizontal: 16,
    paddingBottom: 38,
    borderBottomLeftRadius: 24,
    borderBottomRightRadius: 24,
  },
  topBarRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },
  backCircleBtn: {
    width: 40,
    height: 40,
    borderRadius: 20,
    backgroundColor: '#FFFFFF',
    justifyContent: 'center',
    alignItems: 'center',
    ...Shadows.card,
  },
  headerTitleWrap: {
    flex: 1,
  },
  topBarTitle: {
    fontSize: 18,
    fontWeight: '700',
    color: '#FFFFFF',
  },
  topBarSub: {
    fontSize: 12,
    color: 'rgba(255,255,255,0.8)',
    marginTop: 1,
  },
  topBarRight: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  qrCircleBtn: {
    width: 38,
    height: 38,
    borderRadius: 19,
    backgroundColor: 'rgba(255,255,255,0.18)',
    justifyContent: 'center',
    alignItems: 'center',
  },
  saveHeaderBtn: {
    backgroundColor: '#FF6E00',
    paddingHorizontal: 14,
    paddingVertical: 8,
    borderRadius: 999,
  },
  saveHeaderText: {
    color: '#FFFFFF',
    fontSize: 12,
    fontWeight: '700',
  },
  scrollView: {
    flex: 1,
    marginTop: -24,
  },
  scrollContent: {
    paddingHorizontal: 16,
    gap: 14,
  },
  profileCard: {
    backgroundColor: '#FFFFFF',
    borderRadius: 20,
    padding: 18,
    alignItems: 'center',
    borderWidth: 1,
    borderColor: '#E2E8F0',
    ...Shadows.card,
  },
  avatarWrapper: {
    position: 'relative',
    marginBottom: 10,
  },
  avatarCircle: {
    width: 84,
    height: 84,
    borderRadius: 42,
    backgroundColor: '#EFF6FF',
    borderWidth: 3,
    borderColor: '#FFFFFF',
    justifyContent: 'center',
    alignItems: 'center',
    overflow: 'hidden',
    ...Shadows.card,
  },
  avatarImg: {
    width: '100%',
    height: '100%',
  },
  avatarOverlay: {
    position: 'absolute',
    top: 0,
    left: 0,
    right: 0,
    bottom: 0,
    backgroundColor: 'rgba(15,23,42,0.45)',
    justifyContent: 'center',
    alignItems: 'center',
  },
  cameraBadge: {
    position: 'absolute',
    right: 0,
    bottom: 0,
    width: 28,
    height: 28,
    borderRadius: 14,
    backgroundColor: '#0047AB',
    borderWidth: 2,
    borderColor: '#FFFFFF',
    justifyContent: 'center',
    alignItems: 'center',
  },
  profileName: {
    fontSize: 18,
    fontWeight: '700',
    color: '#0E204E',
    textAlign: 'center',
  },
  badgeRow: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    justifyContent: 'center',
    gap: 8,
    marginTop: 6,
  },
  locationPill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: '#EFF6FF',
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 999,
  },
  locationText: {
    fontSize: 11,
    fontWeight: '600',
    color: '#0047AB',
  },
  renewPill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: '#ECFDF5',
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 999,
  },
  renewText: {
    fontSize: 11,
    fontWeight: '600',
    color: '#059669',
  },
  infoBoxesContainer: {
    flexDirection: 'row',
    gap: 8,
    marginTop: 14,
    width: '100%',
  },
  infoBox: {
    flex: 1,
    backgroundColor: '#F8FAFC',
    borderRadius: 12,
    padding: 10,
    alignItems: 'center',
    borderWidth: 1,
    borderColor: '#E2E8F0',
  },
  infoIconChip: {
    width: 28,
    height: 28,
    borderRadius: 8,
    backgroundColor: '#EFF6FF',
    justifyContent: 'center',
    alignItems: 'center',
    marginBottom: 4,
  },
  infoBoxLabel: {
    fontSize: 10,
    color: '#64748B',
    fontWeight: '500',
  },
  infoBoxValue: {
    fontSize: 11,
    fontWeight: '700',
    color: '#0E204E',
    marginTop: 2,
  },
  infoBoxVersion: {
    fontSize: 12,
    fontWeight: '700',
    color: '#0047AB',
    marginTop: 2,
  },
  menuCard: {
    backgroundColor: '#FFFFFF',
    borderRadius: 18,
    paddingHorizontal: 14,
    paddingVertical: 4,
    borderWidth: 1,
    borderColor: '#E2E8F0',
    ...Shadows.card,
  },
  menuRow: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingVertical: 12,
    gap: 12,
  },
  menuIconChip: {
    width: 34,
    height: 34,
    borderRadius: 10,
    justifyContent: 'center',
    alignItems: 'center',
  },
  menuRowText: {
    flex: 1,
    fontSize: 14,
    fontWeight: '600',
    color: '#0E204E',
  },
  menuDivider: {
    height: 1,
    backgroundColor: '#F1F5F9',
  },
  tabsScroll: {
    marginHorizontal: -16,
  },
  tabsScrollContent: {
    paddingHorizontal: 16,
    gap: 8,
  },
  tabPill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: '#FFFFFF',
    paddingHorizontal: 14,
    paddingVertical: 10,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: '#E2E8F0',
  },
  tabPillActive: {
    backgroundColor: '#0047AB',
    borderColor: '#0047AB',
  },
  tabPillText: {
    fontSize: 13,
    fontWeight: '600',
    color: '#475569',
  },
  tabPillTextActive: {
    color: '#FFFFFF',
  },
  formCard: {
    backgroundColor: '#FFFFFF',
    borderRadius: 18,
    padding: 16,
    borderWidth: 1,
    borderColor: '#E2E8F0',
    gap: 10,
    ...Shadows.card,
  },
  sectionHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    marginBottom: 4,
  },
  sectionIcon: {
    width: 32,
    height: 32,
    borderRadius: 9,
    backgroundColor: '#EFF6FF',
    justifyContent: 'center',
    alignItems: 'center',
  },
  cardHeaderTitle: {
    fontSize: 15,
    fontWeight: '700',
    color: '#0E204E',
  },
  gridRow: {
    flexDirection: 'row',
    gap: 10,
  },
  gridCol: {
    flex: 1,
  },
  tcsContainer: {
    marginTop: 4,
    gap: 6,
  },
  tcsLabel: {
    fontSize: 13,
    fontWeight: '600',
    color: '#334155',
  },
  segmentWrapper: {
    flexDirection: 'row',
    backgroundColor: '#F1F5F9',
    borderRadius: 10,
    padding: 4,
    gap: 6,
  },
  segmentBtn: {
    flex: 1,
    paddingVertical: 9,
    borderRadius: 8,
    alignItems: 'center',
  },
  segmentBtnActive: {
    backgroundColor: '#0047AB',
  },
  segmentBtnText: {
    fontSize: 13,
    fontWeight: '600',
    color: '#475569',
  },
  segmentBtnTextActive: {
    color: '#FFFFFF',
  },
  uploadGridRow: {
    flexDirection: 'row',
    gap: 12,
  },
  bottomBar: {
    position: 'absolute',
    left: 0,
    right: 0,
    bottom: 0,
    backgroundColor: '#FFFFFF',
    paddingHorizontal: 16,
    paddingTop: 12,
    borderTopWidth: 1,
    borderTopColor: '#E2E8F0',
  },
  saveButton: {
    backgroundColor: '#0047AB',
    borderRadius: 14,
    paddingVertical: 14,
    alignItems: 'center',
    justifyContent: 'center',
  },
  saveButtonDisabled: {
    backgroundColor: '#94A3B8',
  },
  savingRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  saveRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  saveButtonText: {
    color: '#FFFFFF',
    fontSize: 15,
    fontWeight: '700',
  },
});

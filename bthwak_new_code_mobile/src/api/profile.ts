import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { API_BASE_URL, apiClient, parseApiError } from './client';

export interface ProfileDetails {
  distributor_id?: string | number;
  user_name?: string;
  distributor_name: string;
  distributor_name_in_hindi?: string;
  distributor_email: string;
  mobile_no: string;
  primary_no?: string;
  secondary_no?: string;
  phone_no?: string;
  distributor_phone?: string;
  place_of_supply?: string;
  country?: string;
  pan_no: string;
  gstin: string;
  gstin_no?: string;
  food_license?: string;
  udyam_no?: string;
  dln_no?: string;
  gst_username?: string;
  gst_password?: string;
  itr_username?: string;
  itr_password?: string;
  distributor_address: string;
  distributor_address_in_hindi?: string;
  description?: string;
  business_description?: string;
  tcs_applicable: 'Yes' | 'No';
  barcode_applicable?: 'Yes' | 'No';
  dsr_auto_approve?: 'Yes' | 'No';
  trade_name?: string;
  business_type?: string;
  distributor_category?: string;
  firm_name?: string;
  company_logo?: string;
  bank_qr_code?: string;
  signature?: string;
  profile_image?: string;
  app_version?: string;
  renew_date?: string;
}

export interface SubscriptionItem {
  txn_id: number;
  bt_txn_id: string;
  transaction_date: string;
  transaction_amount: number;
  txn_status: string;
  txn_type: string;
  receipt_url?: string | null;
}

export interface BankDetail {
  bankMasterId: number;
  bankName: string;
  accountNo: string;
  branchName: string;
  ifscNo: string;
  swiftCode?: string;
  accountName: string;
  accountType: string;
  type: 'Primary' | 'Secondary';
  status?: string;
}

export interface UpiDetail {
  upiId: number;
  upiDetail: string;
  type: 'Primary' | 'Secondary';
}

export interface TermsResponse {
  english_data: Record<string, any>[];
  hindi_data: Record<string, any>[];
}

export interface CharteredDetail {
  id: number;
  name: string;
  phone: string;
  email: string;
  type: string;
}

export const FALLBACK_PROFILE: ProfileDetails = {
  distributor_id: '',
  user_name: '',
  distributor_name: '',
  distributor_name_in_hindi: '',
  distributor_email: '',
  mobile_no: '',
  primary_no: '',
  secondary_no: '',
  phone_no: '',
  distributor_phone: '',
  place_of_supply: '',
  country: 'India',
  pan_no: '',
  gstin: '',
  gstin_no: '',
  food_license: '',
  udyam_no: '',
  dln_no: '',
  gst_username: '',
  gst_password: '',
  itr_username: '',
  itr_password: '',
  distributor_address: '',
  distributor_address_in_hindi: '',
  description: '',
  business_description: '',
  tcs_applicable: 'No',
  company_logo: '',
  bank_qr_code: '',
  profile_image: '',
  app_version: '1.0.0',
  renew_date: '',
};

/** Resolve relative backend file paths to full URLs just like the Web app. */
export function getFullImageUrl(path?: string | null): string | null {
  if (!path) return null;
  const trimmed = String(path).trim();
  if (!trimmed) return null;
  if (
    trimmed.startsWith('http://') ||
    trimmed.startsWith('https://') ||
    trimmed.startsWith('data:') ||
    trimmed.startsWith('blob:') ||
    trimmed.startsWith('file://') ||
    trimmed.startsWith('content://') ||
    trimmed.startsWith('ph://')
  ) {
    return trimmed;
  }
  let origin = 'https://app.bthawk.com';
  try {
    if (API_BASE_URL.startsWith('http')) {
      origin = new URL(API_BASE_URL).origin;
    } else if (typeof window !== 'undefined' && window.location?.origin) {
      origin = window.location.origin;
    }
  } catch {
    // keep default origin
  }
  const cleanPath = trimmed.startsWith('/') ? trimmed : `/${trimmed}`;
  return `${origin.replace(/\/+$/, '')}${cleanPath}`;
}

/** True when URI points to a newly picked local file that should be uploaded via FormData. */
export function isLocalFileUri(uri?: string | null): boolean {
  if (!uri) return false;
  return (
    uri.startsWith('file://') ||
    uri.startsWith('content://') ||
    uri.startsWith('ph://') ||
    uri.startsWith('blob:') ||
    uri.startsWith('data:')
  );
}

// GET profile details API
export async function fetchProfileDetailsApi(): Promise<ProfileDetails> {
  try {
    const res = await apiClient.get<{ status: boolean; data?: ProfileDetails; message?: string }>(
      '/profile/get_profile_details'
    );
    if (res.data?.status && res.data.data) {
      const data = res.data.data;
      return {
        ...FALLBACK_PROFILE,
        ...data,
        distributor_name: data.distributor_name || '',
        gstin: data.gstin || data.gstin_no || '',
        pan_no: data.pan_no || '',
        mobile_no: data.mobile_no || data.primary_no || '',
        phone_no: data.phone_no || data.secondary_no || '',
        distributor_address: data.distributor_address || '',
      };
    }
    return FALLBACK_PROFILE;
  } catch (err) {
    console.warn('Profile fetch API error, using fallback data:', parseApiError(err));
    return FALLBACK_PROFILE;
  }
}

// UPDATE profile details API
export async function updateProfileDetailsApi(formData: FormData): Promise<{ status: boolean; message: string }> {
  try {
    const res = await apiClient.post<{ status: boolean; message: string }>(
      '/profile/upload_profile_details',
      formData,
      {
        headers: {
          'Content-Type': 'multipart/form-data',
        },
      }
    );
    if (!res.data?.status) {
      throw new Error(res.data?.message || 'Failed to update profile details');
    }
    return res.data;
  } catch (err: unknown) {
    throw new Error(parseApiError(err));
  }
}

// UPLOAD profile avatar image API
export async function uploadProfileImageApi(
  imageUri: string
): Promise<{ status: boolean; message: string; data?: { profile_image?: string } }> {
  try {
    const formData = new FormData();
    formData.append('profile_img', {
      uri: imageUri,
      name: 'profile_img.jpg',
      type: 'image/jpeg',
    } as any);

    const res = await apiClient.post<{ status: boolean; message: string; data?: { profile_image?: string } }>(
      '/profile/upload_profile_img',
      formData,
      {
        headers: {
          'Content-Type': 'multipart/form-data',
        },
      }
    );
    if (!res.data?.status) {
      throw new Error(res.data?.message || 'Failed to upload profile image');
    }
    return res.data;
  } catch (err: unknown) {
    throw new Error(parseApiError(err));
  }
}

// React Query hook: fetch profile
export function useProfileQuery() {
  return useQuery<ProfileDetails>({
    queryKey: ['profile'],
    queryFn: fetchProfileDetailsApi,
    staleTime: 1000 * 60 * 5,
  });
}

// React Query hook: update profile mutation
export function useUpdateProfileMutation() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: updateProfileDetailsApi,
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['profile'] });
    },
  });
}

// React Query hook: upload profile avatar
export function useUploadProfileImageMutation() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: uploadProfileImageApi,
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['profile'] });
    },
  });
}

// Subscription details
export function useSubscriptionQuery(enabled = true) {
  return useQuery<SubscriptionItem[]>({
    queryKey: ['subscription-details'],
    enabled,
    queryFn: async () => {
      const res = await apiClient.get<{ status: boolean; data?: SubscriptionItem[]; message?: string }>(
        '/profile/get_subscription_details'
      );
      if (!res.data?.status) {
        throw new Error(res.data?.message || 'Failed to fetch subscriptions');
      }
      return Array.isArray(res.data.data) ? res.data.data : [];
    },
    retry: 1,
  });
}

// Bank & UPI details
export function useBankDetailsQuery(enabled = true) {
  return useQuery<BankDetail[]>({
    queryKey: ['bank-details'],
    enabled,
    queryFn: async () => {
      try {
        const res = await apiClient.get<{ status: boolean; data?: BankDetail[]; error?: string; message?: string }>(
          '/profile/bank_details'
        );
        if (!res.data?.status) {
          if (res.data?.error === 'NoRecordFound') return [];
          throw new Error(res.data?.message || 'Failed to load bank details');
        }
        return Array.isArray(res.data.data) ? res.data.data : [];
      } catch (err: any) {
        if (err?.response?.data?.error === 'NoRecordFound') return [];
        throw new Error(parseApiError(err));
      }
    },
    retry: 1,
  });
}

export function useUpiDetailsQuery(enabled = true) {
  return useQuery<UpiDetail[]>({
    queryKey: ['upi-details'],
    enabled,
    queryFn: async () => {
      try {
        const res = await apiClient.get<{ status: boolean; data?: UpiDetail[]; error?: string; message?: string }>(
          '/profile/upi_details'
        );
        if (!res.data?.status) {
          if (res.data?.error === 'NoRecordFound') return [];
          throw new Error(res.data?.message || 'Failed to load UPI details');
        }
        return Array.isArray(res.data.data) ? res.data.data : [];
      } catch (err: any) {
        if (err?.response?.data?.error === 'NoRecordFound') return [];
        throw new Error(parseApiError(err));
      }
    },
    retry: 1,
  });
}

export function useBankMutations() {
  const queryClient = useQueryClient();
  const addBank = useMutation({
    mutationFn: async (payload: {
      bank_name: string;
      account_name: string;
      account_no: string;
      branch_name: string;
      ifsc_no: string;
      swift_code?: string;
      account_type: string;
      bank_type: 'Primary' | 'Secondary';
      opening_amount: string;
    }) => {
      const res = await apiClient.post<{ status: boolean; message?: string }>('/profile/add_bank_details', payload);
      if (!res.data?.status) throw new Error(res.data?.message || 'Failed to add bank');
      return res.data;
    },
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['bank-details'] }),
  });

  const deleteBank = useMutation({
    mutationFn: async (bankId: number) => {
      const res = await apiClient.post<{ status: boolean; message?: string }>('/profile/delete_bank', {
        bank_id: bankId,
      });
      if (!res.data?.status) throw new Error(res.data?.message || 'Failed to delete bank');
      return res.data;
    },
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['bank-details'] }),
  });

  return { addBank, deleteBank };
}

export function useUpiMutations() {
  const queryClient = useQueryClient();
  const addUpi = useMutation({
    mutationFn: async (payload: { upi_id: string; bank_type: 'Primary' | 'Secondary' }) => {
      const res = await apiClient.post<{ status: boolean; message?: string }>('/profile/add_upi_details', payload);
      if (!res.data?.status) throw new Error(res.data?.message || 'Failed to add UPI');
      return res.data;
    },
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['upi-details'] }),
  });

  const deleteUpi = useMutation({
    mutationFn: async (upiId: number) => {
      const res = await apiClient.post<{ status: boolean; message?: string }>('/profile/delete_upi', {
        bank_id: upiId,
      });
      if (!res.data?.status) throw new Error(res.data?.message || 'Failed to delete UPI');
      return res.data;
    },
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['upi-details'] }),
  });

  return { addUpi, deleteUpi };
}

// Terms & Conditions
export function useTermsQuery(enabled = true) {
  return useQuery<TermsResponse>({
    queryKey: ['terms-conditions'],
    enabled,
    queryFn: async () => {
      const res = await apiClient.get<{ status: boolean; data?: TermsResponse; message?: string }>(
        '/profile/get_terms_condition'
      );
      if (!res.data?.status || !res.data.data) {
        throw new Error(res.data?.message || 'Failed to load terms');
      }
      return res.data.data;
    },
    retry: 1,
  });
}

export function useUpdateTermsMutation() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: async (payload: { lang: 'English' | 'Hindi'; [key: string]: string }) => {
      const res = await apiClient.post<{ status: boolean; message?: string }>(
        '/profile/update_terms_condition',
        payload
      );
      if (!res.data?.status) throw new Error(res.data?.message || 'Failed to update terms');
      return res.data;
    },
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['terms-conditions'] }),
  });
}

// Chartered Accountant (Finance Info)
export function useCharteredQuery(enabled = true) {
  return useQuery<CharteredDetail[]>({
    queryKey: ['chartered-details'],
    enabled,
    queryFn: async () => {
      try {
        const res = await apiClient.get<{ status: boolean; data?: CharteredDetail[]; message?: string }>(
          '/profile/get_chartered_details'
        );
        if (!res.data?.status) return [];
        return Array.isArray(res.data.data) ? res.data.data : [];
      } catch {
        return [];
      }
    },
    retry: 1,
  });
}

export function useCharteredMutations() {
  const queryClient = useQueryClient();
  const addCa = useMutation({
    mutationFn: async (payload: { name: string; phone: string; email: string; type: string }) => {
      const res = await apiClient.post<{ status: boolean; message?: string; data?: { message?: string } }>(
        '/profile/save_chartered_details',
        payload
      );
      if (!res.data?.status) throw new Error(res.data?.message || 'Failed to add CA');
      return res.data;
    },
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['chartered-details'] }),
  });

  const deleteCa = useMutation({
    mutationFn: async (id: number) => {
      const res = await apiClient.post<{ status: boolean; message?: string }>(
        '/profile/update_chartered_details',
        { id }
      );
      if (!res.data?.status) throw new Error(res.data?.message || 'Failed to remove CA');
      return res.data;
    },
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['chartered-details'] }),
  });

  return { addCa, deleteCa };
}

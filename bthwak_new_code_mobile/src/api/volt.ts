import { isAxiosError } from 'axios';
import { apiClient } from './client';

export interface VoltDetailsResponse {
  distributor_name: string;
  phone_no: string;
  distributor_email: string;
  pan_no: string;
  dob?: string | null;
  has_customer: boolean;
  show_open_account: boolean;
  next_screen: string;
  route: string;
}

export interface VoltApplicationStatusData {
  applicationStatus: string;
  pendingSteps: string[];
  fetchedPortfolioAmount: number;
  availableLimit: number;
  pledgedPortfolioAmount: number;
  pledgedLimit: number;
  processingCharges: number;
  currentApplicableInterestRate: number;
  applicationCreationTS?: number | null;
  applicationLastUpdateTS?: number | null;
}

export type VoltDashboardTabType =
  | 'application_status'
  | 'loan_details'
  | 'transactions'
  | 'customer_details';

export interface VoltLoanItem {
  creditType: string;
  lender: string;
  lenderCreditId: string;
  totalCredit: number;
  availableCredit: number;
  outstandingPrincipal: number;
  interestRate: number;
  interestDue: number;
  dueDate: string;
  status: string;
}

export interface VoltLoanDetailsData {
  totalCredit: number;
  availableCredit: number;
  outstandingPrincipal: number;
  interestDue: number;
  loans: VoltLoanItem[];
}

export interface VoltTransactionItem {
  id?: string;
  date?: string;
  type?: string;
  description?: string;
  amount?: number;
  status?: string;
}

export interface VoltTransactionsData {
  transactions: VoltTransactionItem[];
}

export interface VoltApplicationStatusResponse<T = VoltApplicationStatusData> {
  status: number;
  data: T;
  message: string;
}

export interface OpenVoltAccountPayload {
  pre_check?: boolean;
  pan_no?: string;
  account_type?: string;
  dob?: string;
  consent?: boolean;
}

export interface OpenVoltAccountResponse {
  status: number;
  message: string;
  next_screen: string;
  route: string;
  redirect_url?: string;
}

export type VoltErrorField = 'pan_no' | 'dob' | 'mobile' | null;

export interface ParsedVoltError {
  status: number;
  message: string;
  field: VoltErrorField;
  code: string;
}

export const fetchVoltDetails = async (): Promise<VoltDetailsResponse> => {
  const res = await apiClient.get<VoltDetailsResponse>('/volt/details');
  return res.data;
};

export const openVoltAccount = async (
  payload: OpenVoltAccountPayload
): Promise<OpenVoltAccountResponse> => {
  const res = await apiClient.post<OpenVoltAccountResponse>(
    '/volt/account',
    payload
  );
  return res.data;
};

export const fetchVoltApplicationStatus = async <
  T = VoltApplicationStatusData,
>(
  type: VoltDashboardTabType = 'application_status'
): Promise<VoltApplicationStatusResponse<T>> => {
  const res = await apiClient.get<VoltApplicationStatusResponse<T>>(
    '/volt/application-status',
    { params: { type } }
  );
  return res.data;
};

export const parseVoltError = (err: unknown): ParsedVoltError => {
  if (isAxiosError(err)) {
    if (!err.response) {
      return {
        status: 0,
        message:
          'Unable to reach the server. Please check your internet connection.',
        field: null,
        code: 'NETWORK_ERROR',
      };
    }

    const status = err.response.status || 500;
    const data = err.response.data as
      | {
          status?: number;
          message?: string | string[];
          field?: VoltErrorField;
          code?: string;
        }
      | undefined;

    let message = 'Failed to open loan account. Please try again.';
    if (Array.isArray(data?.message)) {
      message =
        data.message.find((m) => typeof m === 'string' && m.trim()) || message;
    } else if (typeof data?.message === 'string' && data.message.trim()) {
      message = data.message;
    }

    let field: VoltErrorField = data?.field ?? null;
    if (!field) {
      const lower = message.toLowerCase();
      if (lower.includes('pan')) {
        field = 'pan_no';
      } else if (
        lower.includes('dob') ||
        lower.includes('birth') ||
        lower.includes('18')
      ) {
        field = 'dob';
      } else if (lower.includes('mobile') || lower.includes('phone')) {
        field = 'mobile';
      }
    }

    return {
      status,
      message,
      field,
      code: data?.code || 'VOLT_API_ERROR',
    };
  }

  return {
    status: 500,
    message:
      err instanceof Error && err.message
        ? err.message
        : 'Failed to open loan account. Please try again.',
    field: null,
    code: 'UNKNOWN_ERROR',
  };
};

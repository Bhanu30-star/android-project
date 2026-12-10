import { apiClient, parseApiError } from './client';

export interface BusinessStockRow {
  productName: string;
  product_type: string;
  closingQty: number | string;
  fseStock: number | string;
  total_stock: number | string;
}

export interface BusinessSaleUser {
  userName: string;
  userPhone: string;
}

export interface BusinessPeriodSaleRow {
  product_name: string;
  quantity: number | string;
}

export interface BusinessSummaryBlock {
  purchaseInvoice: number;
  saleInvoice: number;
  purchaseAmount: number;
  saleAmount: number;
}

export interface BusinessSummaryResponse {
  ftd?: BusinessSummaryBlock;
  mtd?: BusinessSummaryBlock;
}

async function getBusinessEndpoint<T = any>(
  url: string,
  params?: { page?: number; limit?: number; search?: string }
): Promise<T> {
  try {
    const res = await apiClient.get(url, { params });
    return (res.data?.data ?? {}) as T;
  } catch (err: any) {
    if (err?.response?.status === 404) {
      return {
        rows: [],
        stock_list: [],
        data: [],
        users: [],
        total: 0,
        total_record: 0,
      } as T;
    }
    throw new Error(parseApiError(err));
  }
}

export async function fetchBusinessStockListApi(
  search = '',
  page = 1,
  limit = 50
): Promise<{ stock_list: BusinessStockRow[]; total: number }> {
  const d = await getBusinessEndpoint<any>('/business/stocklist', {
    page,
    limit,
    search,
  });
  return {
    stock_list: Array.isArray(d?.stock_list) ? d.stock_list : [],
    total: Number(d?.record_filterd ?? d?.total_record ?? 0),
  };
}

export async function fetchBusinessSaleDetailsApi(
  search = '',
  page = 1,
  limit = 50
): Promise<{
  users: BusinessSaleUser[];
  rows: Record<string, any>[];
  total: number;
}> {
  const d = await getBusinessEndpoint<any>('/business/sale-details', {
    page,
    limit,
    search,
  });
  return {
    users: Array.isArray(d?.users) ? d.users : [],
    rows: Array.isArray(d?.rows) ? d.rows : [],
    total: Number(d?.total_record ?? 0),
  };
}

export async function fetchBusinessStockDetailsApi(
  search = '',
  page = 1,
  limit = 50
): Promise<{ rows: BusinessStockRow[]; total: number }> {
  const d = await getBusinessEndpoint<any>('/business/stock-details', {
    page,
    limit,
    search,
  });
  return {
    rows: Array.isArray(d?.rows) ? d.rows : [],
    total: Number(d?.total ?? 0),
  };
}

export async function fetchBusinessLowStockApi(
  search = '',
  page = 1,
  limit = 50
): Promise<{ rows: BusinessStockRow[]; total: number }> {
  const d = await getBusinessEndpoint<any>('/business/get-low-stockList', {
    page,
    limit,
    search,
  });
  return {
    rows: Array.isArray(d?.rows) ? d.rows : [],
    total: Number(d?.total ?? 0),
  };
}

export async function fetchBusinessSummaryApi(): Promise<BusinessSummaryResponse> {
  const d = await getBusinessEndpoint<BusinessSummaryResponse>('/business/summary');
  return d || {};
}

export async function fetchBusinessPeriodSaleApi(
  period: 'ftd' | 'mtd' | 'ytd',
  search = '',
  page = 1,
  limit = 50
): Promise<{ data: BusinessPeriodSaleRow[]; total: number }> {
  const d = await getBusinessEndpoint<any>(`/business/${period}`, {
    page,
    limit,
    search,
  });
  return {
    data: Array.isArray(d?.data) ? d.data : [],
    total: Number(d?.total_record ?? 0),
  };
}

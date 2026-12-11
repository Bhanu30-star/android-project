import { Alert, Platform, Share } from 'react-native';
import { File, Paths } from 'expo-file-system';
import * as Sharing from 'expo-sharing';
import { API_BASE_URL, apiClient } from '@/api/client';
import { getAuthToken } from '@/utils/secureStore';

export interface DownloadedPdfResult {
  uri: string;
  file?: File;
  blob?: Blob;
  fileName: string;
  isWeb: boolean;
}

/**
 * Download an authenticated PDF from the backend API.
 * Uses apiClient (blob) on web and File.downloadFileAsync with Bearer token on native.
 */
export async function downloadAuthenticatedPdf(
  endpointPath: string,
  params: Record<string, string | number | undefined>,
  fileName: string
): Promise<DownloadedPdfResult> {
  const cleanFileName = fileName.replace(/[^a-zA-Z0-9._-]/g, '_');

  if (Platform.OS === 'web') {
    const res = await apiClient.get(endpointPath, {
      params,
      responseType: 'blob',
      timeout: 60000,
    });
    const blob = new Blob([res.data], { type: 'application/pdf' });
    const uri = URL.createObjectURL(blob);
    return { uri, blob, fileName: cleanFileName, isWeb: true };
  }

  const token = await getAuthToken();
  if (!token) {
    throw new Error('Authentication token missing. Please log in again.');
  }

  const queryParts: string[] = [];
  for (const [k, v] of Object.entries(params)) {
    if (v !== undefined && v !== null) {
      queryParts.push(`${encodeURIComponent(k)}=${encodeURIComponent(String(v))}`);
    }
  }
  const normalizedPath = endpointPath.startsWith('/') ? endpointPath : `/${endpointPath}`;
  const queryStr = queryParts.length > 0 ? `?${queryParts.join('&')}` : '';
  const downloadUrl = `${API_BASE_URL}${normalizedPath}${queryStr}`;

  const targetFile = new File(Paths.cache, cleanFileName);
  const downloadedFile = await File.downloadFileAsync(downloadUrl, targetFile, {
    headers: {
      Authorization: `Bearer ${token}`,
      Accept: 'application/pdf',
    },
    idempotent: true,
  });

  if (!downloadedFile.exists) {
    throw new Error('Downloaded PDF file could not be saved.');
  }

  return { uri: downloadedFile.uri, file: downloadedFile, fileName: cleanFileName, isWeb: false };
}

/**
 * Preview/open a downloaded PDF on native or web.
 */
export async function previewDownloadedPdf(
  downloaded: DownloadedPdfResult,
  title: string
): Promise<void> {
  if (downloaded.isWeb) {
    const win = typeof window !== 'undefined' ? window.open(downloaded.uri, '_blank') : null;
    if (!win && typeof document !== 'undefined') {
      const link = document.createElement('a');
      link.href = downloaded.uri;
      link.download = downloaded.fileName;
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
    }
    return;
  }

  if (downloaded.file) {
    try {
      const canPreview = await File.canPreview(downloaded.file);
      if (canPreview) {
        await File.preview(downloaded.file, {
          title,
          mimeType: 'application/pdf',
        });
        return;
      }
    } catch {
      // Fallback to share sheet
    }
  }

  if (await Sharing.isAvailableAsync()) {
    await Sharing.shareAsync(downloaded.uri, {
      mimeType: 'application/pdf',
      dialogTitle: title,
      UTI: 'com.adobe.pdf',
    });
  } else {
    Alert.alert('PDF Saved', `PDF saved at ${downloaded.uri}`);
  }
}

/**
 * Share a downloaded PDF file via OS share sheet (or Web Share / download on web).
 */
export async function shareDownloadedPdf(
  downloaded: DownloadedPdfResult,
  title: string,
  fallbackText?: string
): Promise<void> {
  if (downloaded.isWeb && downloaded.blob) {
    if (typeof navigator !== 'undefined' && (navigator as any).share) {
      const pdfFile = new window.File([downloaded.blob], downloaded.fileName, {
        type: 'application/pdf',
      });
      if ((navigator as any).canShare?.({ files: [pdfFile] })) {
        await (navigator as any).share({
          title,
          files: [pdfFile],
        });
        return;
      }
    }
    if (typeof document !== 'undefined') {
      const link = document.createElement('a');
      link.href = downloaded.uri;
      link.download = downloaded.fileName;
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
    }
    return;
  }

  if (await Sharing.isAvailableAsync()) {
    await Sharing.shareAsync(downloaded.uri, {
      mimeType: 'application/pdf',
      dialogTitle: title,
      UTI: 'com.adobe.pdf',
    });
  } else {
    await Share.share({
      title,
      url: downloaded.uri,
      message: fallbackText || title,
    });
  }
}

/**
 * Write a CSV string to a real .csv file and share/download it.
 */
export async function exportCsvFile(
  csvContent: string,
  fileName: string,
  title: string
): Promise<void> {
  if (!csvContent || !csvContent.trim()) {
    throw new Error('No data available to export.');
  }
  const cleanName = fileName.replace(/[^a-zA-Z0-9._-]/g, '_');
  const bomContent = csvContent.startsWith('\uFEFF') ? csvContent : `\uFEFF${csvContent}`;

  if (Platform.OS === 'web') {
    const blob = new Blob([bomContent], { type: 'text/csv;charset=utf-8;' });
    const uri = URL.createObjectURL(blob);
    if (typeof document !== 'undefined') {
      const link = document.createElement('a');
      link.href = uri;
      link.download = cleanName;
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
    }
    return;
  }

  const csvFile = new File(Paths.cache, cleanName);
  csvFile.create({ overwrite: true });
  csvFile.write(bomContent);

  if (await Sharing.isAvailableAsync()) {
    await Sharing.shareAsync(csvFile.uri, {
      mimeType: 'text/csv',
      dialogTitle: title,
      UTI: 'public.comma-separated-values-text',
    });
  } else {
    await Share.share({
      title,
      message: csvContent,
    });
  }
}

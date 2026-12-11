import React, { useState, useEffect, useCallback } from 'react';
import {
  View,
  Text,
  StyleSheet,
  Modal,
  TouchableOpacity,
  ScrollView,
  ActivityIndicator,
  Alert,
  Share,
} from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { Feather } from '@expo/vector-icons';
import { File } from 'expo-file-system';
import * as Sharing from 'expo-sharing';
import { parseApiError } from '@/api/client';
import { downloadInvoicePdfApi, fetchInvoiceDataApi, InvoiceRecord } from '@/api/invoiceList';

interface InvoiceReceiptModalProps {
  visible: boolean;
  invoice: InvoiceRecord | null;
  onClose: () => void;
}

export const InvoiceReceiptModal: React.FC<InvoiceReceiptModalProps> = ({
  visible,
  invoice,
  onClose,
}) => {
  const insets = useSafeAreaInsets();
  const [lang, setLang] = useState<'Eng' | 'Hnd'>('Eng');
  const [receiptData, setReceiptData] = useState<any>(null);
  const [isLoading, setIsLoading] = useState(false);
  const [fetchError, setFetchError] = useState<string | null>(null);
  const [isPdfLoading, setIsPdfLoading] = useState(false);
  const [isSharing, setIsSharing] = useState(false);

  const loadReceiptData = useCallback(async () => {
    if (!invoice) return;
    try {
      setIsLoading(true);
      setFetchError(null);
      const data = await fetchInvoiceDataApi(invoice.transaction_id, lang);
      setReceiptData(data);
    } catch (err: any) {
      setReceiptData(null);
      setFetchError(parseApiError(err));
    } finally {
      setIsLoading(false);
    }
  }, [invoice, lang]);

  useEffect(() => {
    if (!visible || !invoice) return;

    let isMounted = true;
    (async () => {
      try {
        setIsLoading(true);
        setFetchError(null);
        const data = await fetchInvoiceDataApi(invoice.transaction_id, lang);
        if (isMounted) setReceiptData(data);
      } catch (err: any) {
        if (isMounted) {
          setReceiptData(null);
          setFetchError(parseApiError(err));
        }
      } finally {
        if (isMounted) setIsLoading(false);
      }
    })();

    return () => {
      isMounted = false;
    };
  }, [visible, invoice, lang]);

  const handleShare = async () => {
    if (!invoice || isSharing) return;
    const billNo = invoice.transaction_bill_number || `INV-${invoice.transaction_id}`;
    try {
      setIsSharing(true);
      const downloaded = await downloadInvoicePdfApi(invoice.transaction_id, lang, billNo);

      if (downloaded.isWeb && downloaded.blob) {
        if (typeof navigator !== 'undefined' && (navigator as any).share) {
          const pdfFile = new window.File([downloaded.blob], downloaded.fileName, {
            type: 'application/pdf',
          });
          if ((navigator as any).canShare?.({ files: [pdfFile] })) {
            await (navigator as any).share({
              title: `Invoice ${billNo}`,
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

      const canShare = await Sharing.isAvailableAsync();
      if (canShare) {
        await Sharing.shareAsync(downloaded.uri, {
          mimeType: 'application/pdf',
          dialogTitle: `Share Invoice ${billNo}`,
          UTI: 'com.adobe.pdf',
        });
      } else {
        await Share.share({
          title: `Invoice ${billNo}`,
          url: downloaded.uri,
          message: `Invoice ${billNo} (${invoice.party_name})`,
        });
      }
    } catch (err: any) {
      Alert.alert('Share Error', parseApiError(err) || 'Unable to share invoice PDF.');
    } finally {
      setIsSharing(false);
    }
  };

  const handleOpenPdf = async () => {
    if (!invoice || isPdfLoading) return;
    const billNo = invoice.transaction_bill_number || `INV-${invoice.transaction_id}`;
    try {
      setIsPdfLoading(true);
      const downloaded = await downloadInvoicePdfApi(invoice.transaction_id, lang, billNo);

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
              title: `Invoice ${billNo}`,
              mimeType: 'application/pdf',
            });
            return;
          }
        } catch {
          // Fallback to system share/open sheet
        }
      }

      if (await Sharing.isAvailableAsync()) {
        await Sharing.shareAsync(downloaded.uri, {
          mimeType: 'application/pdf',
          dialogTitle: `Invoice ${billNo}`,
          UTI: 'com.adobe.pdf',
        });
      } else {
        Alert.alert('PDF Saved', `Invoice PDF saved at ${downloaded.uri}`);
      }
    } catch (err: any) {
      Alert.alert('PDF Error', parseApiError(err) || 'Unable to open invoice PDF.');
    } finally {
      setIsPdfLoading(false);
    }
  };

  if (!invoice) return null;

  const billNo = invoice.transaction_bill_number || `INV-${invoice.transaction_id}`;
  const totalAmount = invoice.final_amt || invoice.total_amount || 0;

  return (
    <Modal visible={visible} transparent animationType="slide" onRequestClose={onClose}>
      <View style={styles.overlay}>
        <TouchableOpacity style={styles.backdrop} activeOpacity={1} onPress={onClose} />

        <View style={[styles.sheetContainer, { paddingBottom: Math.max(insets.bottom, 14) }]}>
          {/* Drag Handle */}
          <View style={styles.dragHandle} />

          {/* Header */}
          <View style={styles.headerRow}>
            <View>
              <Text style={styles.headerTitle}>Invoice Receipt</Text>
              <Text style={styles.headerSubtitle}>{billNo}</Text>
            </View>

            {/* Language Switcher */}
            <View style={styles.langPills}>
              <TouchableOpacity
                style={[styles.langBtn, lang === 'Eng' && styles.langBtnActive]}
                onPress={() => setLang('Eng')}
              >
                <Text style={[styles.langBtnText, lang === 'Eng' && styles.langBtnTextActive]}>
                  English
                </Text>
              </TouchableOpacity>
              <TouchableOpacity
                style={[styles.langBtn, lang === 'Hnd' && styles.langBtnActive]}
                onPress={() => setLang('Hnd')}
              >
                <Text style={[styles.langBtnText, lang === 'Hnd' && styles.langBtnTextActive]}>
                  हिंदी
                </Text>
              </TouchableOpacity>
            </View>

            <TouchableOpacity onPress={onClose} style={styles.closeBtn}>
              <Feather name="x" size={20} color="#94A3B8" />
            </TouchableOpacity>
          </View>

          {isLoading ? (
            <View style={styles.centerBox}>
              <ActivityIndicator size="large" color="#0047AB" />
              <Text style={styles.loadingText}>Loading invoice receipt...</Text>
            </View>
          ) : (
            <ScrollView
              style={styles.scrollArea}
              contentContainerStyle={styles.scrollContent}
              showsVerticalScrollIndicator={false}
            >
              {/* Receipt Summary Card */}
              <View style={styles.receiptCard}>
                <View style={styles.receiptTop}>
                  <Text style={styles.partyName}>{invoice.party_name}</Text>
                  <Text style={styles.billAmount}>₹{Number(totalAmount).toFixed(1)}</Text>
                </View>

                {invoice.party_phone ? (
                  <Text style={styles.partyPhone}>Phone: {invoice.party_phone}</Text>
                ) : null}

                <View style={styles.divider} />

                <View style={styles.metaRow}>
                  <Text style={styles.metaLabel}>Invoice Type</Text>
                  <Text style={styles.metaValue}>{invoice.bill_type || 'Tax Invoice'}</Text>
                </View>

                <View style={styles.metaRow}>
                  <Text style={styles.metaLabel}>Payment Mode</Text>
                  <Text style={styles.metaValue}>{invoice.payment_mode || 'Cash'}</Text>
                </View>

                <View style={styles.metaRow}>
                  <Text style={styles.metaLabel}>Date & Time</Text>
                  <Text style={styles.metaValue}>
                    {invoice.bill_date_time || invoice.bill_date || 'Today'}
                  </Text>
                </View>

                {invoice.user_name ? (
                  <View style={styles.metaRow}>
                    <Text style={styles.metaLabel}>Sales Executive</Text>
                    <Text style={styles.metaValue}>{invoice.user_name}</Text>
                  </View>
                ) : null}

                <View style={styles.divider} />

                {/* Payment Breakdown */}
                <View style={styles.breakdownRow}>
                  <View style={styles.breakdownItem}>
                    <Text style={styles.breakdownLabel}>Cash</Text>
                    <Text style={styles.breakdownVal}>
                      ₹{Number(invoice.r_cash_amt ?? 0).toFixed(1)}
                    </Text>
                  </View>
                  <View style={styles.breakdownItem}>
                    <Text style={styles.breakdownLabel}>Cheque</Text>
                    <Text style={styles.breakdownVal}>
                      ₹{Number(invoice.r_cheque_amt ?? 0).toFixed(1)}
                    </Text>
                  </View>
                  <View style={styles.breakdownItem}>
                    <Text style={styles.breakdownLabel}>Adjust</Text>
                    <Text style={styles.breakdownVal}>
                      ₹{Number(invoice.r_adjust_amt ?? 0).toFixed(1)}
                    </Text>
                  </View>
                </View>
              </View>

              {/* Items from backend (item_list from getSaleInvoiceData, or product_detail fallback) */}
              {(() => {
                const items = receiptData?.item_list || receiptData?.product_detail || [];
                const hsnTotals = receiptData?.hsn_summary_totals;
                const distributor = receiptData?.distributor_details;
                const billedTo = receiptData?.billed_to_details;

                return (
                  <>
                    {fetchError ? (
                      <View style={styles.errorBanner}>
                        <Text style={styles.errorBannerText} numberOfLines={2}>
                          Could not load full bill details: {fetchError}
                        </Text>
                        <TouchableOpacity onPress={loadReceiptData} style={styles.retryBtn}>
                          <Text style={styles.retryBtnText}>Retry</Text>
                        </TouchableOpacity>
                      </View>
                    ) : null}

                    {distributor?.user_name ? (
                      <View style={styles.receiptCard}>
                        <Text style={styles.sectionHeading}>Seller Details</Text>
                        <Text style={styles.itemName}>{distributor.user_name}</Text>
                        {distributor.gstin_no ? (
                          <Text style={styles.itemMeta}>GSTIN: {distributor.gstin_no}</Text>
                        ) : null}
                        {distributor.address ? (
                          <Text style={styles.itemMeta}>{distributor.address}</Text>
                        ) : null}
                        {billedTo?.party_gstin ? (
                          <Text style={[styles.itemMeta, { marginTop: 6 }]}>
                            Buyer GSTIN: {billedTo.party_gstin}
                          </Text>
                        ) : null}
                      </View>
                    ) : null}

                    {items.length > 0 && (
                      <View style={styles.receiptCard}>
                        <Text style={styles.sectionHeading}>Items Breakdown ({items.length})</Text>
                        {items.map((p: any, idx: number) => {
                          const name = p.product_name || p.item_name || 'Item';
                          const qty = p.quantity ?? 0;
                          const rate = Number(p.unit_price ?? p.price ?? 0).toFixed(2);
                          const gst = p.gst ? ` · GST ${p.gst}%` : '';
                          const lineTotal = Number(p.total_amount ?? p.net_amount ?? p.price ?? 0).toFixed(2);
                          return (
                            <View key={`item-${idx}`} style={styles.itemRow}>
                              <View style={{ flex: 1, paddingRight: 8 }}>
                                <Text style={styles.itemName}>{name}</Text>
                                <Text style={styles.itemMeta}>
                                  Qty: {qty}{p.free_qty ? ` (+${p.free_qty} Free)` : ''} · Rate: ₹{rate}{gst}
                                </Text>
                              </View>
                              <Text style={styles.itemTotal}>₹{lineTotal}</Text>
                            </View>
                          );
                        })}

                        {hsnTotals && (
                          <View style={{ marginTop: 10 }}>
                            <View style={styles.metaRow}>
                              <Text style={styles.metaLabel}>Taxable Amount</Text>
                              <Text style={styles.metaValue}>
                                ₹{Number(hsnTotals.total_taxable || 0).toFixed(2)}
                              </Text>
                            </View>
                            <View style={styles.metaRow}>
                              <Text style={styles.metaLabel}>Total Tax (GST)</Text>
                              <Text style={styles.metaValue}>
                                ₹{Number(hsnTotals.total_tax_amt || 0).toFixed(2)}
                              </Text>
                            </View>
                          </View>
                        )}
                      </View>
                    )}
                  </>
                );
              })()}
            </ScrollView>
          )}

          {/* Footer Actions */}
          <View style={styles.footerRow}>
            <TouchableOpacity
              style={[styles.shareBtn, isPdfLoading && { opacity: 0.7 }]}
              onPress={handleOpenPdf}
              disabled={isPdfLoading || isSharing}
              activeOpacity={0.8}
            >
              {isPdfLoading ? (
                <ActivityIndicator size="small" color="#FFFFFF" />
              ) : (
                <>
                  <Feather name="file-text" size={17} color="#FFFFFF" />
                  <Text style={styles.shareBtnText}>PDF</Text>
                </>
              )}
            </TouchableOpacity>

            <TouchableOpacity
              style={[styles.shareBtn, { backgroundColor: '#16A34A' }, isSharing && { opacity: 0.7 }]}
              onPress={handleShare}
              disabled={isPdfLoading || isSharing}
              activeOpacity={0.8}
            >
              {isSharing ? (
                <ActivityIndicator size="small" color="#FFFFFF" />
              ) : (
                <>
                  <Feather name="share-2" size={17} color="#FFFFFF" />
                  <Text style={styles.shareBtnText}>Share PDF</Text>
                </>
              )}
            </TouchableOpacity>

            <TouchableOpacity style={styles.doneBtn} onPress={onClose} activeOpacity={0.8}>
              <Text style={styles.doneBtnText}>Close</Text>
            </TouchableOpacity>
          </View>
        </View>
      </View>
    </Modal>
  );
};

const styles = StyleSheet.create({
  overlay: {
    flex: 1,
    justifyContent: 'flex-end',
    backgroundColor: 'rgba(0, 0, 0, 0.7)',
  },
  backdrop: {
    ...StyleSheet.absoluteFill,
  },
  sheetContainer: {
    backgroundColor: '#FFFFFF',
    borderTopLeftRadius: 24,
    borderTopRightRadius: 24,
    maxHeight: '90%',
    paddingTop: 10,
    borderWidth: 1,
    borderColor: '#DFE7F2',
  },
  dragHandle: {
    width: 44,
    height: 5,
    borderRadius: 3,
    backgroundColor: '#CBD5E1',
    alignSelf: 'center',
    marginBottom: 12,
  },
  headerRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 20,
    paddingBottom: 14,
    borderBottomWidth: 1,
    borderBottomColor: '#DFE7F2',
  },
  headerTitle: {
    fontSize: 18,
    fontWeight: '800',
    color: '#0E204E',
  },
  headerSubtitle: {
    fontSize: 12,
    color: '#0047AB',
    fontWeight: '700',
    marginTop: 2,
  },
  langPills: {
    flexDirection: 'row',
    backgroundColor: '#F8FAFD',
    borderRadius: 8,
    padding: 2,
    borderWidth: 1,
    borderColor: '#DFE7F2',
  },
  langBtn: {
    paddingHorizontal: 8,
    paddingVertical: 4,
    borderRadius: 6,
  },
  langBtnActive: {
    backgroundColor: '#0047AB',
  },
  langBtnText: {
    fontSize: 11,
    fontWeight: '700',
    color: '#5A6B87',
  },
  langBtnTextActive: {
    color: '#FFFFFF',
  },
  closeBtn: {
    width: 32,
    height: 32,
    borderRadius: 16,
    backgroundColor: '#F8FAFD',
    borderWidth: 1,
    borderColor: '#DFE7F2',
    justifyContent: 'center',
    alignItems: 'center',
  },
  centerBox: {
    padding: 36,
    alignItems: 'center',
    gap: 12,
  },
  loadingText: {
    color: '#5A6B87',
    fontSize: 13,
    fontWeight: '600',
  },
  scrollArea: {
    maxHeight: 480,
  },
  scrollContent: {
    paddingHorizontal: 20,
    paddingTop: 16,
    paddingBottom: 24,
    gap: 14,
  },
  receiptCard: {
    backgroundColor: '#F8FAFD',
    borderRadius: 16,
    borderWidth: 1,
    borderColor: '#DFE7F2',
    padding: 16,
  },
  receiptTop: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  partyName: {
    fontSize: 16,
    fontWeight: '800',
    color: '#0E204E',
    flex: 1,
  },
  billAmount: {
    fontSize: 18,
    fontWeight: '800',
    color: '#0047AB',
  },
  partyPhone: {
    fontSize: 12,
    color: '#5A6B87',
    marginTop: 2,
  },
  divider: {
    height: 1,
    backgroundColor: '#DFE7F2',
    marginVertical: 12,
  },
  metaRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    paddingVertical: 3,
  },
  metaLabel: {
    fontSize: 13,
    color: '#5A6B87',
  },
  metaValue: {
    fontSize: 13,
    fontWeight: '700',
    color: '#0E204E',
  },
  breakdownRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    backgroundColor: '#FFFFFF',
    borderRadius: 10,
    padding: 10,
    borderWidth: 1,
    borderColor: '#DFE7F2',
  },
  breakdownItem: {
    alignItems: 'center',
    flex: 1,
  },
  breakdownLabel: {
    fontSize: 11,
    color: '#5A6B87',
    marginBottom: 2,
  },
  breakdownVal: {
    fontSize: 13,
    fontWeight: '700',
    color: '#0E204E',
  },
  sectionHeading: {
    fontSize: 14,
    fontWeight: '700',
    color: '#0047AB',
    marginBottom: 10,
  },
  itemRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingVertical: 6,
    borderBottomWidth: 1,
    borderBottomColor: '#DFE7F2',
  },
  itemName: {
    fontSize: 13,
    fontWeight: '600',
    color: '#0E204E',
  },
  itemMeta: {
    fontSize: 11,
    color: '#5A6B87',
    marginTop: 2,
  },
  itemTotal: {
    fontSize: 13,
    fontWeight: '700',
    color: '#0E204E',
  },
  footerRow: {
    flexDirection: 'row',
    gap: 12,
    paddingHorizontal: 20,
    paddingTop: 12,
    borderTopWidth: 1,
    borderTopColor: '#DFE7F2',
  },
  shareBtn: {
    flex: 1.5,
    height: 48,
    borderRadius: 12,
    backgroundColor: '#0047AB',
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
    gap: 8,
  },
  shareBtnText: {
    fontSize: 14,
    fontWeight: '700',
    color: '#FFFFFF',
  },
  doneBtn: {
    flex: 1,
    height: 48,
    borderRadius: 12,
    backgroundColor: '#F8FAFD',
    borderWidth: 1,
    borderColor: '#DFE7F2',
    justifyContent: 'center',
    alignItems: 'center',
  },
  doneBtnText: {
    fontSize: 14,
    fontWeight: '700',
    color: '#5A6B87',
  },
  errorBanner: {
    backgroundColor: '#FEF2F2',
    borderWidth: 1,
    borderColor: '#FECACA',
    borderRadius: 12,
    padding: 12,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 10,
  },
  errorBannerText: {
    flex: 1,
    fontSize: 12,
    color: '#B91C1C',
    fontWeight: '600',
  },
  retryBtn: {
    backgroundColor: '#DC2626',
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: 8,
  },
  retryBtnText: {
    color: '#FFFFFF',
    fontSize: 12,
    fontWeight: '700',
  },
});

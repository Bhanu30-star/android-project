import React, { useCallback, useEffect, useMemo, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  Modal,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useLocalSearchParams, useRouter } from 'expo-router';
import { Feather, Ionicons } from '@expo/vector-icons';
import {
  addPartyDiscountApi,
  editPartyDiscountApi,
  fetchPartyDiscountsApi,
  fetchPartyProductsApi,
  updatePartyDiscountStatusApi,
  type PartyDiscountRow,
  type PartyProductOption,
} from '@/api/buyerSeller';
import { HomeBackgroundDecorations } from '@/components/dashboard/HomeBackgroundDecorations';

export default function PartyProductDiscountScreen() {
  const router = useRouter();
  const params = useLocalSearchParams<{
    party_id?: string;
    party_name?: string;
  }>();

  const partyId = Number(params.party_id || 0);
  const partyName = String(params.party_name || '');

  const [discounts, setDiscounts] = useState<PartyDiscountRow[]>([]);
  const [products, setProducts] = useState<PartyProductOption[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [submitting, setSubmitting] = useState(false);

  const [search, setSearch] = useState('');
  const [debouncedSearch, setDebouncedSearch] = useState('');

  useEffect(() => {
    const t = setTimeout(() => setDebouncedSearch(search.trim()), 350);
    return () => clearTimeout(t);
  }, [search]);
  const [productPickerOpen, setProductPickerOpen] = useState(false);
  const [productSearch, setProductSearch] = useState('');

  const [selectedProductId, setSelectedProductId] = useState<number | null>(null);
  const [discountPercent, setDiscountPercent] = useState('0');
  const [discountAmount, setDiscountAmount] = useState('0');

  const [editId, setEditId] = useState<number | null>(null);
  const [editProduct, setEditProduct] = useState<{
    id: number;
    name: string;
    price: number;
  } | null>(null);

  const loadAll = useCallback(
    async (isPull = false) => {
      if (!partyId) {
        setLoading(false);
        return;
      }
      try {
        if (isPull) setRefreshing(true);
        else setLoading(true);
        const [discRes, prodRes] = await Promise.all([
          fetchPartyDiscountsApi({ party_id: partyId, search }),
          fetchPartyProductsApi(partyId),
        ]);
        setDiscounts(discRes.rows);
        setProducts(prodRes);
      } catch (err: unknown) {
        Alert.alert(
          'Error',
          err instanceof Error ? err.message : 'Failed to load party discounts'
        );
      } finally {
        setLoading(false);
        setRefreshing(false);
      }
    },
    [partyId, search]
  );

  useEffect(() => {
    if (!partyId) return;
    let active = true;
    fetchPartyProductsApi(partyId)
      .then((prodRes) => {
        if (active) setProducts(prodRes);
      })
      .catch(() => {});
    return () => {
      active = false;
    };
  }, [partyId]);

  useEffect(() => {
    if (!partyId) return;
    let active = true;
    fetchPartyDiscountsApi({ party_id: partyId, search: debouncedSearch })
      .then((discRes) => {
        if (!active) return;
        setDiscounts(discRes.rows);
      })
      .catch((err: unknown) => {
        if (!active) return;
        Alert.alert(
          'Error',
          err instanceof Error ? err.message : 'Failed to load party discounts'
        );
      })
      .finally(() => {
        if (active) setLoading(false);
      });

    return () => {
      active = false;
    };
  }, [partyId, debouncedSearch]);

  const selectedProduct = useMemo(() => {
    if (editId && editProduct) {
      return {
        product_id: editProduct.id,
        product_name: editProduct.name,
        product_price: editProduct.price,
      };
    }
    return products.find((p) => p.product_id === selectedProductId) ?? null;
  }, [editId, editProduct, products, selectedProductId]);

  const handlePercentChange = (raw: string) => {
    setDiscountPercent(raw);
    const price = Number(selectedProduct?.product_price || 0);
    if (price <= 0) {
      setDiscountAmount('0');
      return;
    }
    const pct = Math.min(100, Math.max(0, Number(raw) || 0));
    const amt = +(price * (pct / 100)).toFixed(2);
    setDiscountAmount(String(amt));
  };

  const handleSelectProduct = (prod: PartyProductOption) => {
    setSelectedProductId(prod.product_id);
    setDiscountPercent('0');
    setDiscountAmount('0');
    setProductPickerOpen(false);
  };

  const handleEdit = (row: PartyDiscountRow) => {
    setEditId(row.id);
    setEditProduct({
      id: row.product_id,
      name: row.product_name,
      price: Number(row.product_price || 0),
    });
    setSelectedProductId(row.product_id);
    setDiscountPercent(String(row.discount_percentage ?? 0));
    setDiscountAmount(String(row.discount_amount ?? 0));
  };

  const handleCancelEdit = () => {
    setEditId(null);
    setEditProduct(null);
    setSelectedProductId(null);
    setDiscountPercent('0');
    setDiscountAmount('0');
  };

  const handleSubmit = async () => {
    if (!partyId || submitting) return;
    const finalProductId = editId && editProduct ? editProduct.id : selectedProductId;
    if (!editId && (!finalProductId || finalProductId <= 0)) {
      Alert.alert('Required', 'Please select a product.');
      return;
    }

    const pct = Number(discountPercent);
    if (Number.isNaN(pct) || pct < 0 || pct > 100) {
      Alert.alert('Invalid', 'Discount percentage must be between 0 and 100.');
      return;
    }

    const amt = Math.max(0, Number(discountAmount) || 0);

    try {
      setSubmitting(true);
      if (editId) {
        const msg = await editPartyDiscountApi({
          id: editId,
          discount: pct,
          discount_amt: amt,
        });
        Alert.alert('Success', msg);
        handleCancelEdit();
      } else {
        const msg = await addPartyDiscountApi({
          party_id: partyId,
          product_id: Number(finalProductId),
          discount: pct,
          discount_amt: amt,
        });
        Alert.alert('Success', msg);
        handleCancelEdit();
      }
      await loadAll(false);
    } catch (err: unknown) {
      Alert.alert(
        'Error',
        err instanceof Error ? err.message : 'Failed to save discount'
      );
    } finally {
      setSubmitting(false);
    }
  };

  const handleToggleStatus = (row: PartyDiscountRow) => {
    const nextStatus = row.status === 'Active' ? 'Deactive' : 'Active';
    Alert.alert(
      'Confirm Status Change',
      `Are you sure you want to ${nextStatus === 'Active' ? 'activate' : 'deactivate'} "${row.product_name}"?`,
      [
        { text: 'Cancel', style: 'cancel' },
        {
          text: 'Yes',
          onPress: async () => {
            try {
              const msg = await updatePartyDiscountStatusApi({
                id: row.id,
                status: nextStatus,
              });
              Alert.alert('Updated', msg);
              await loadAll(false);
            } catch (err: unknown) {
              Alert.alert(
                'Error',
                err instanceof Error ? err.message : 'Failed to update status'
              );
            }
          },
        },
      ]
    );
  };

  const filteredProducts = useMemo(() => {
    const q = productSearch.trim().toLowerCase();
    if (!q) return products;
    return products.filter((p) => p.product_name.toLowerCase().includes(q));
  }, [products, productSearch]);

  return (
    <View style={styles.rootWrapper}>
      <HomeBackgroundDecorations />
      <SafeAreaView style={styles.safeArea} edges={['top', 'left', 'right']}>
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
              Party <Text style={{ color: '#FF6E00' }}>Discounts</Text>
            </Text>
          </View>
          <View style={{ width: 38 }} />
        </View>

        <ScrollView
          style={styles.scrollView}
          contentContainerStyle={styles.scrollContent}
          showsVerticalScrollIndicator={false}
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => loadAll(true)}
              colors={['#0047AB', '#FF6E00']}
              tintColor="#0047AB"
            />
          }
        >
          {/* Add / Edit Form Card */}
          <View style={styles.card}>
            <Text style={styles.cardTitle}>
              {editId ? 'Edit Product Discount' : 'Add Product Discount'}
            </Text>

            <View style={styles.fieldGroup}>
              <Text style={styles.fieldLabel}>Party Name</Text>
              <TextInput
                value={partyName}
                editable={false}
                style={[styles.textInput, styles.disabledInput]}
              />
            </View>

            <View style={styles.fieldGroup}>
              <Text style={styles.fieldLabel}>Product</Text>
              {editId ? (
                <TextInput
                  value={editProduct?.name || ''}
                  editable={false}
                  style={[styles.textInput, styles.disabledInput]}
                />
              ) : (
                <TouchableOpacity
                  onPress={() => setProductPickerOpen(true)}
                  style={styles.selectTrigger}
                  activeOpacity={0.75}
                >
                  <Text
                    style={[
                      styles.selectText,
                      !selectedProduct && { color: '#8FA0B8' },
                    ]}
                  >
                    {selectedProduct
                      ? `${selectedProduct.product_name} (₹${selectedProduct.product_price})`
                      : 'Select product'}
                  </Text>
                  <Feather name="chevron-down" size={16} color="#5A6B87" />
                </TouchableOpacity>
              )}
            </View>

            <View style={styles.rowFields}>
              <View style={[styles.fieldGroup, { flex: 1 }]}>
                <Text style={styles.fieldLabel}>Discount (%)</Text>
                <TextInput
                  value={discountPercent}
                  onChangeText={handlePercentChange}
                  keyboardType="numeric"
                  placeholder="0"
                  style={styles.textInput}
                />
              </View>
              <View style={[styles.fieldGroup, { flex: 1 }]}>
                <Text style={styles.fieldLabel}>Discount Amt (₹)</Text>
                <TextInput
                  value={discountAmount}
                  onChangeText={setDiscountAmount}
                  keyboardType="numeric"
                  placeholder="0"
                  style={styles.textInput}
                />
              </View>
            </View>

            <View style={styles.formBtns}>
              {editId && (
                <TouchableOpacity
                  onPress={handleCancelEdit}
                  style={styles.cancelBtn}
                  disabled={submitting}
                >
                  <Text style={styles.cancelBtnText}>Cancel</Text>
                </TouchableOpacity>
              )}
              <TouchableOpacity
                onPress={handleSubmit}
                disabled={submitting}
                style={[styles.submitBtn, submitting && { opacity: 0.7 }]}
              >
                <Text style={styles.submitBtnText}>
                  {submitting
                    ? 'Saving...'
                    : editId
                      ? 'Update Discount'
                      : 'Add Discount'}
                </Text>
              </TouchableOpacity>
            </View>
          </View>

          {/* Search Bar */}
          <View style={styles.searchWrap}>
            <Feather name="search" size={16} color="#8FA0B8" />
            <TextInput
              value={search}
              onChangeText={setSearch}
              placeholder="Search discounted product..."
              placeholderTextColor="#8FA0B8"
              style={styles.searchInput}
            />
          </View>

          {/* Discount List */}
          {loading ? (
            <View style={styles.centerState}>
              <ActivityIndicator size="large" color="#0047AB" />
              <Text style={styles.mutedText}>Loading party discounts...</Text>
            </View>
          ) : discounts.length === 0 ? (
            <View style={styles.emptyCard}>
              <Ionicons name="pricetag-outline" size={26} color="#0047AB" />
              <Text style={styles.emptyTitle}>No Product Discounts</Text>
              <Text style={styles.mutedText}>
                Add a product discount above for {partyName || 'this party'}.
              </Text>
            </View>
          ) : (
            <View style={{ gap: 10 }}>
              {discounts.map((row) => {
                const isActive = row.status === 'Active';
                return (
                  <View key={row.id} style={styles.itemCard}>
                    <View style={styles.itemTop}>
                      <View style={{ flex: 1 }}>
                        <Text style={styles.itemTitle}>{row.product_name}</Text>
                        <Text style={styles.itemSub}>
                          Price: ₹{Number(row.product_price || 0).toLocaleString('en-IN')}
                        </Text>
                      </View>
                      <TouchableOpacity
                        onPress={() => handleToggleStatus(row)}
                        style={[
                          styles.statusBadge,
                          isActive
                            ? styles.statusActive
                            : styles.statusInactive,
                        ]}
                      >
                        <Text
                          style={[
                            styles.statusText,
                            { color: isActive ? '#15803D' : '#DC2626' },
                          ]}
                        >
                          {row.status}
                        </Text>
                      </TouchableOpacity>
                    </View>

                    <View style={styles.itemBottom}>
                      <Text style={styles.discountChip}>
                        {row.discount_percentage}% (₹{row.discount_amount})
                      </Text>
                      <TouchableOpacity
                        onPress={() => handleEdit(row)}
                        style={styles.editBtn}
                      >
                        <Feather name="edit-2" size={14} color="#0047AB" />
                        <Text style={styles.editBtnText}>Edit</Text>
                      </TouchableOpacity>
                    </View>
                  </View>
                );
              })}
            </View>
          )}
        </ScrollView>

        {/* Product Picker Modal */}
        <Modal
          visible={productPickerOpen}
          animationType="slide"
          transparent
          onRequestClose={() => setProductPickerOpen(false)}
        >
          <View style={styles.modalBackdrop}>
            <View style={styles.modalSheet}>
              <View style={styles.modalHeader}>
                <Text style={styles.cardTitle}>Select Product</Text>
                <TouchableOpacity onPress={() => setProductPickerOpen(false)}>
                  <Feather name="x" size={20} color="#5A6B87" />
                </TouchableOpacity>
              </View>
              <View style={styles.modalSearch}>
                <Feather name="search" size={15} color="#8FA0B8" />
                <TextInput
                  value={productSearch}
                  onChangeText={setProductSearch}
                  placeholder="Search product..."
                  style={styles.searchInput}
                />
              </View>
              <ScrollView contentContainerStyle={{ padding: 14, gap: 8 }}>
                {filteredProducts.map((p) => (
                  <TouchableOpacity
                    key={p.product_id}
                    onPress={() => handleSelectProduct(p)}
                    style={styles.productOption}
                  >
                    <Text style={styles.productOptionName}>
                      {p.product_name}
                    </Text>
                    <Text style={styles.productOptionPrice}>
                      ₹{Number(p.product_price || 0).toLocaleString('en-IN')}
                    </Text>
                  </TouchableOpacity>
                ))}
              </ScrollView>
            </View>
          </View>
        </Modal>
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
  headerCenter: { flex: 1, alignItems: 'center' },
  headerTitle: {
    fontSize: 17,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0E204E',
  },
  scrollView: { flex: 1 },
  scrollContent: { padding: 16, paddingBottom: 36, gap: 14 },
  card: {
    backgroundColor: '#FFFFFF',
    borderRadius: 18,
    padding: 16,
    borderWidth: 1,
    borderColor: '#E2E8F0',
    gap: 12,
  },
  cardTitle: {
    fontSize: 16,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0E204E',
  },
  fieldGroup: { gap: 5 },
  fieldLabel: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_600SemiBold',
    color: '#0E204E',
  },
  textInput: {
    height: 42,
    borderRadius: 10,
    borderWidth: 1,
    borderColor: '#DFE7F2',
    backgroundColor: '#FFFFFF',
    paddingHorizontal: 12,
    fontSize: 14,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#0E204E',
  },
  disabledInput: { backgroundColor: '#F1F5F9', color: '#64748B' },
  selectTrigger: {
    height: 42,
    borderRadius: 10,
    borderWidth: 1,
    borderColor: '#DFE7F2',
    backgroundColor: '#FFFFFF',
    paddingHorizontal: 12,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  selectText: {
    fontSize: 14,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#0E204E',
    flex: 1,
  },
  rowFields: { flexDirection: 'row', gap: 10 },
  formBtns: { flexDirection: 'row', gap: 10, marginTop: 4 },
  cancelBtn: {
    flex: 1,
    height: 42,
    borderRadius: 10,
    borderWidth: 1,
    borderColor: '#DFE7F2',
    alignItems: 'center',
    justifyContent: 'center',
  },
  cancelBtnText: {
    fontSize: 13,
    fontFamily: 'PlusJakartaSans_600SemiBold',
    color: '#0E204E',
  },
  submitBtn: {
    flex: 1.5,
    height: 42,
    borderRadius: 10,
    backgroundColor: '#0047AB',
    alignItems: 'center',
    justifyContent: 'center',
  },
  submitBtnText: {
    fontSize: 13,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#FFFFFF',
  },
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
  centerState: { paddingVertical: 32, alignItems: 'center', gap: 8 },
  emptyCard: {
    backgroundColor: '#FFFFFF',
    borderRadius: 16,
    padding: 24,
    borderWidth: 1,
    borderColor: '#E2E8F0',
    alignItems: 'center',
    gap: 8,
  },
  emptyTitle: {
    fontSize: 15,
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
    padding: 14,
    borderWidth: 1,
    borderColor: '#E2E8F0',
    gap: 10,
  },
  itemTop: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'flex-start',
    gap: 10,
  },
  itemTitle: {
    fontSize: 14,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0E204E',
  },
  itemSub: {
    fontSize: 11,
    fontFamily: 'PlusJakartaSans_500Medium',
    color: '#5A6B87',
    marginTop: 2,
  },
  statusBadge: {
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 999,
    borderWidth: 1,
  },
  statusActive: { backgroundColor: '#DCFCE7', borderColor: '#BBF7D0' },
  statusInactive: { backgroundColor: '#FEF2F2', borderColor: '#FECACA' },
  statusText: { fontSize: 11, fontFamily: 'PlusJakartaSans_700Bold' },
  itemBottom: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  discountChip: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0047AB',
    backgroundColor: '#EFF6FF',
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 999,
  },
  editBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: 8,
    backgroundColor: '#EFF6FF',
  },
  editBtnText: {
    fontSize: 12,
    fontFamily: 'PlusJakartaSans_600SemiBold',
    color: '#0047AB',
  },
  modalBackdrop: {
    flex: 1,
    backgroundColor: 'rgba(14, 32, 78, 0.5)',
    justifyContent: 'flex-end',
  },
  modalSheet: {
    backgroundColor: '#FFFFFF',
    borderTopLeftRadius: 22,
    borderTopRightRadius: 22,
    maxHeight: '80%',
  },
  modalHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    padding: 16,
    borderBottomWidth: 1,
    borderBottomColor: '#EEF2F7',
  },
  modalSearch: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    marginHorizontal: 14,
    marginTop: 10,
    paddingHorizontal: 12,
    height: 40,
    borderRadius: 10,
    borderWidth: 1,
    borderColor: '#DFE7F2',
    backgroundColor: '#F8FAFC',
  },
  productOption: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    padding: 12,
    borderRadius: 10,
    borderWidth: 1,
    borderColor: '#E2E8F0',
    backgroundColor: '#F8FAFC',
  },
  productOptionName: {
    fontSize: 13,
    fontFamily: 'PlusJakartaSans_600SemiBold',
    color: '#0E204E',
    flex: 1,
  },
  productOptionPrice: {
    fontSize: 13,
    fontFamily: 'PlusJakartaSans_700Bold',
    color: '#0047AB',
  },
});

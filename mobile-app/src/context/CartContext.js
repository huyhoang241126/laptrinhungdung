import React, { createContext, useCallback, useContext, useMemo, useState } from 'react';

const CartContext = createContext({
  activeTable: null,
  orderType: 'dine_in',
  items: [],
  selectedCustomerVoucher: null,
  totalQuantity: 0,
  subtotal: 0,
  setActiveTable: () => {},
  setOrderType: () => {},
  setSelectedCustomerVoucher: () => {},
  addItem: () => {},
  updateQuantity: () => {},
  removeItem: () => {},
  clearCart: () => {},
  resetAllCartState: () => {},
});

function extractDefaultSelectedOptions(product) {
  const groups = Array.isArray(product?.option_groups) ? product.option_groups : [];
  const defaults = [];

  groups.forEach((group) => {
    if (!group || group.is_active === false) return;
    const activeOpts = (group.options || []).filter((o) => o && o.is_active !== false);
    const markedDefaults = activeOpts.filter((o) => Boolean(o.is_default));
    const chosen = group.type === 'single' ? markedDefaults.slice(0, 1) : markedDefaults;

    chosen.forEach((opt) => {
      defaults.push({
        id: Number(opt.id),
        group_id: Number(group.id),
        group_name: String(group.name || ''),
        name: String(opt.name || ''),
        extra_price: Number(opt.extra_price || 0),
      });
    });
  });

  return defaults;
}

export function CartProvider({ children }) {
  const [activeTable, setActiveTableState] = useState(null);
  const [orderType, setOrderType] = useState('dine_in');
  const [items, setItems] = useState([]);
  const [selectedCustomerVoucher, setSelectedCustomerVoucher] = useState(null);

  const setActiveTable = useCallback((tableObj) => {
    if (!tableObj) {
      setActiveTableState(null);
      return;
    }
    setOrderType('dine_in');
    setActiveTableState({
      id: tableObj.table_id ?? tableObj.id,
      table_id: tableObj.table_id ?? tableObj.id,
      table_number: Number(tableObj.table_number || 0),
      capacity: Number(tableObj.capacity || 0),
      qr_token: String(tableObj.qr_token || ''),
    });
  }, []);

  const addItem = useCallback((product, quantity = 1, note = '', selectedOptions = null) => {
    const cleanNote = String(note || '').trim();
    const qty = Math.max(1, Number(quantity || 1));

    const normalizedOptions = Array.isArray(selectedOptions)
      ? selectedOptions.map((opt) => ({
          id: Number(opt.id),
          group_id: Number(opt.group_id || 0),
          group_name: String(opt.group_name || ''),
          name: String(opt.name || opt.option_name || ''),
          extra_price: Math.max(0, Number(opt.extra_price || 0)),
        }))
      : extractDefaultSelectedOptions(product);

    const sortedOptionIds = [...normalizedOptions]
      .map((opt) => opt.id)
      .sort((a, b) => a - b);

    const optionSignature = sortedOptionIds.join(',');
    const extraUnitPrice = normalizedOptions.reduce(
      (sum, opt) => sum + Number(opt.extra_price || 0),
      0
    );
    const unitPrice = Number(product?.price || 0) + extraUnitPrice;

    // Gộp dòng CHỈ KHI cùng món + cùng bộ option + cùng ghi chú
    const itemKey = `${product.id}__${optionSignature}__${cleanNote.toLowerCase()}`;

    setItems((prev) => {
      const existingIdx = prev.findIndex((row) => row.key === itemKey);
      if (existingIdx >= 0) {
        const next = [...prev];
        next[existingIdx] = {
          ...next[existingIdx],
          quantity: next[existingIdx].quantity + qty,
          unitPrice,
        };
        return next;
      }
      return [
        ...prev,
        {
          key: itemKey,
          product,
          quantity: qty,
          note: cleanNote,
          selectedOptions: normalizedOptions,
          optionIds: sortedOptionIds,
          unitPrice,
        },
      ];
    });
  }, []);

  const updateQuantity = useCallback((itemKey, nextQty) => {
    setItems((prev) => {
      if (nextQty <= 0) {
        return prev.filter((row) => row.key !== itemKey);
      }
      return prev.map((row) =>
        row.key === itemKey ? { ...row, quantity: Number(nextQty) } : row
      );
    });
  }, []);

  const removeItem = useCallback((itemKey) => {
    setItems((prev) => prev.filter((row) => row.key !== itemKey));
  }, []);

  const clearCart = useCallback(() => {
    setItems([]);
    setSelectedCustomerVoucher(null);
  }, []);

  const resetAllCartState = useCallback(() => {
    setActiveTableState(null);
    setOrderType('dine_in');
    setItems([]);
    setSelectedCustomerVoucher(null);
  }, []);

  const totalQuantity = useMemo(
    () => items.reduce((sum, row) => sum + Number(row.quantity || 0), 0),
    [items]
  );

  const subtotal = useMemo(
    () =>
      items.reduce(
        (sum, row) =>
          sum +
          Number(row.quantity || 0) * Number(row.unitPrice ?? row.product?.price ?? 0),
        0
      ),
    [items]
  );

  const value = useMemo(
    () => ({
      activeTable,
      orderType,
      items,
      selectedCustomerVoucher,
      totalQuantity,
      subtotal,
      setActiveTable,
      setOrderType,
      setSelectedCustomerVoucher,
      addItem,
      updateQuantity,
      removeItem,
      clearCart,
      resetAllCartState,
    }),
    [
      activeTable,
      orderType,
      items,
      selectedCustomerVoucher,
      totalQuantity,
      subtotal,
      setActiveTable,
      addItem,
      updateQuantity,
      removeItem,
      clearCart,
      resetAllCartState,
    ]
  );

  return <CartContext.Provider value={value}>{children}</CartContext.Provider>;
}

export function useCart() {
  return useContext(CartContext);
}

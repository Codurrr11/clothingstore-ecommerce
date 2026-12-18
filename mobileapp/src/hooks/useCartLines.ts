"use client";

import { keepPreviousData, useQuery } from "@tanstack/react-query";
import { useMemo } from "react";
import { type CartLine, type CartTotals, getCartTotals } from "@/lib/cart-totals";
import { getProductsByIds } from "@/services/products";
import { useCartStore } from "@/store/cart";
import { useCartHydrated } from "./useCartHydrated";

type CartLinesResult = {
  lines: CartLine[];
  totals: CartTotals;
  isLoading: boolean;
  isEmpty: boolean;
  isError: boolean;
  refetch: () => void;
};

/** The persisted cart joined with live product data and totals before checkout discounts. */
export function useCartLines(): CartLinesResult {
  const isHydrated = useCartHydrated();
  const quantities = useCartStore(({ quantities }) => quantities);
  const ids = useMemo(() => Object.keys(quantities).sort(), [quantities]);

  const query = useQuery({
    queryKey: ["cart-products", ids],
    queryFn: () => getProductsByIds(ids),
    enabled: isHydrated && ids.length > 0,
    placeholderData: keepPreviousData,
  });

  const lines = useMemo<CartLine[]>(
    () =>
      (query.data ?? [])
        .filter(({ id }) => quantities[id])
        .map((product) => ({ product, quantity: quantities[product.id] })),
    [query.data, quantities],
  );
  const totals = useMemo(() => getCartTotals(lines), [lines]);

  return {
    lines,
    totals,
    isLoading: !isHydrated || (ids.length > 0 && query.isPending),
    isEmpty: isHydrated && ids.length === 0,
    isError: query.isError && lines.length === 0,
    refetch: query.refetch,
  };
}

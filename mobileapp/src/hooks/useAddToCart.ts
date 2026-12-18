"use client";

import { useCallback } from "react";
import { toast } from "sonner";
import { MAX_CART_QUANTITY } from "@/lib/constants";
import { useCartStore } from "@/store/cart";
import type { Product } from "@/types/catalog";

/** Quick-adds one saree and reports when the cart has reached its quantity limit. */
export function useAddToCart(): (product: Product) => void {
  const addItem = useCartStore(({ addItem }) => addItem);

  return useCallback(
    (product: Product) => {
      const maxQuantity = Math.min(MAX_CART_QUANTITY, product.stock);
      const current = useCartStore.getState().quantities[product.id] ?? 0;
      if (current >= maxQuantity) {
        toast(`You already have the most we can offer of ${product.title}`, { id: product.id });
        return;
      }
      addItem(product.id, maxQuantity);
    },
    [addItem],
  );
}

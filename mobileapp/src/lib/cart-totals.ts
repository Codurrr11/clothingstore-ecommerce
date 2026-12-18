import type { Product } from "@/types/catalog";

export type CartLine = {
  product: Product;
  quantity: number;
};

export type CartTotals = {
  itemCount: number;
  mrpTotal: number;
  subtotal: number;
  savings: number;
  delivery: number;
  tax: number;
  total: number;
};

/** Estimates the cart total for in-stock items before checkout discounts. */
export function getCartTotals(lines: CartLine[]): CartTotals {
  const available = lines.filter(({ product }) => product.stock > 0);
  const itemCount = available.reduce((sum, { quantity }) => sum + quantity, 0);
  const mrpTotal = available.reduce(
    (sum, { product, quantity }) => sum + product.mrp * quantity,
    0,
  );
  const subtotal = available.reduce(
    (sum, { product, quantity }) => sum + product.price * quantity,
    0,
  );
  const delivery = 0;
  const tax = available.reduce((sum, { product, quantity }) => sum + Math.round(product.price * quantity * (product.gstRate ?? 0)) / 100, 0);
  return {
    itemCount,
    mrpTotal,
    subtotal,
    savings: mrpTotal - subtotal,
    delivery,
    tax,
    total: subtotal + tax,
  };
}

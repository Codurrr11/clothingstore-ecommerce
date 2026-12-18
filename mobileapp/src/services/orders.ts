import { storeRequest } from "@/lib/store-request";
import type { Address, Order, OrderItem } from "@/types/catalog";

type CheckoutLine = Pick<OrderItem, "productId" | "quantity">;
export type CheckoutQuote = { total: number; tax: number; delivery: number; codAvailable: boolean; discount: number; balanceInPaise: number; walletInPaise: number; dueInPaise: number };

export function getCheckoutQuote(items: CheckoutLine[], couponCode?: string, useWallet = false) {
  return storeRequest<CheckoutQuote>("quote", { items, couponCode, useWallet });
}

export function placeOrder(input: {
  items: CheckoutLine[];
  address: Address;
  totalInPaise: number;
  walletInPaise: number;
  useWallet: boolean;
  attempt: string;
  saveAddress: boolean;
  receiptEmail?: string;
  couponCode?: string;
}) {
  return storeRequest<{ order_number: string; total: number }>("checkout", input);
}

export function getOrderHistory() {
  return storeRequest<Order[]>("orders");
}

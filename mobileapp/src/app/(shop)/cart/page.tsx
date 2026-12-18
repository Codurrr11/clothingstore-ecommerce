import type { Metadata } from "next";
import { CartScreen } from "@/components/features/cart/CartScreen";

export const metadata: Metadata = {
  title: "My Cart | Clothing Store",
};

export default function CartPage() {
  return <CartScreen />;
}

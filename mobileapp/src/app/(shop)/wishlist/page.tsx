import type { Metadata } from "next";
import { WishlistScreen } from "@/components/features/wishlist/WishlistScreen";

export const metadata: Metadata = {
  title: "Wishlist | Clothing Store",
};

export default function WishlistPage() {
  return <WishlistScreen />;
}

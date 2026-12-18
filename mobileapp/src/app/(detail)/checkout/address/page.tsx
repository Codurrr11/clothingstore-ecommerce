import type { Metadata } from "next";
import { redirect } from "next/navigation";
import { ROUTES } from "@/lib/constants";
import { getAccountData, getCurrentUser } from "@/services/user";
import type { SavedAddress } from "@/types/catalog";
import { CheckoutScreen } from "@/components/features/checkout/CheckoutScreen";

export const metadata: Metadata = {
  title: "Shipping address | Clothing Store",
};

export default async function CheckoutAddressPage() {
  const [addresses, user] = await Promise.all([getAccountData<SavedAddress[]>("checkout-addresses"), getCurrentUser()]);
  if (!addresses || !user) redirect(`${ROUTES.login}?next=${encodeURIComponent(ROUTES.checkoutAddress)}`);
  return <CheckoutScreen addresses={addresses} requiresEmail={user.email.endsWith("@otp.invalid")} />;
}

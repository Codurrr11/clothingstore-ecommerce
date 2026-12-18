import type { Metadata } from "next";
import { redirect } from "next/navigation";
import { ROUTES } from "@/lib/constants";
import { getAccountData } from "@/services/user";
import type { SavedAddress } from "@/types/catalog";
import { AddressBookScreen } from "@/components/features/account/AddressBookScreen";

export const metadata: Metadata = {
  title: "Saved addresses | Clothing Store",
};

export default async function AddressesPage() {
  const addresses = await getAccountData<SavedAddress[]>("addresses");
  if (!addresses) redirect(`${ROUTES.login}?next=${encodeURIComponent(ROUTES.addresses)}`);
  return <AddressBookScreen addresses={addresses} />;
}

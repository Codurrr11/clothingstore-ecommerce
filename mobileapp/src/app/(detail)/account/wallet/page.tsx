import { redirect } from "next/navigation";
import { WalletScreen, type WalletData } from "@/components/features/account/WalletScreen";
import { DetailHeader } from "@/components/layout/DetailHeader";
import { ROUTES } from "@/lib/constants";
import { getAccountData } from "@/services/user";

export const metadata = { title: "RK Wallet | Clothing Store" };

export default async function WalletPage() {
  const wallet = await getAccountData<WalletData>("wallet");
  if (!wallet) redirect(`${ROUTES.login}?next=${encodeURIComponent(ROUTES.wallet)}`);

  return (
    <main className="min-h-dvh">
      <DetailHeader title="RK Wallet" fallbackHref={ROUTES.account} hasCartLink={false} />
      <WalletScreen initialWallet={wallet} />
    </main>
  );
}

import { ChevronRight, Mail, Phone, UserRoundPen, Wallet } from "lucide-react";
import type { Metadata } from "next";
import Image from "@/components/shared/AppImage";
import Link from "next/link";
import { ProfileStats } from "@/components/features/account/ProfileStats";
import { SettingsList } from "@/components/features/account/SettingsList";
import type { WalletData } from "@/components/features/account/WalletScreen";
import { DetailHeader } from "@/components/layout/DetailHeader";
import { redirect } from "next/navigation";
import { ROUTES } from "@/lib/constants";
import { formatPrice } from "@/lib/format";
import { VerifiedBadge } from "@/components/shared/VerifiedBadge";
import { getAccountData, getCurrentUser } from "@/services/user";

export const metadata: Metadata = {
  title: "Profile | Clothing Store",
};

export default async function AccountPage() {
  const user = await getCurrentUser();
  if (!user) redirect(ROUTES.login);
  const wallet = await getAccountData<Pick<WalletData, "balanceInPaise">>("wallet").catch(() => null);
  const email = user.email.endsWith("@otp.invalid") ? "" : user.email.trim();
  const phone = user.phone.trim();

  return (
    <main>
      <DetailHeader title="Profile" />
      <div className="animate-rise px-14 pt-14 motion-reduce:animate-none">
        <section aria-labelledby="profile-name" className="overflow-hidden rounded-panel border border-gold-trim/55 bg-surface shadow-soft">
          <div className="flex items-center gap-9 border-b border-gold-trim/60 bg-store-plum px-13 py-11 text-surface">
            <div className="relative size-42 shrink-0 overflow-hidden rounded-full border border-gold-trim bg-mist">
              <Image src={user.avatar.src} alt="" fill unoptimized className="object-cover" />
            </div>
            <div className="min-w-0 flex-1">
              <h2 id="profile-name" className="font-display text-display-md wrap-anywhere">{user.name}</h2>
              {user.isVerified && (
                <span className="mt-4 inline-flex items-center gap-4 rounded-full bg-surface px-6 py-2 text-chip font-semibold text-success-ink">
                  <span aria-hidden="true"><VerifiedBadge className="size-12" /></span>
                  Verified
                </span>
              )}
            </div>
            <Link href={ROUTES.profileInfo} aria-label="Edit profile" className="inline-flex min-h-[44px] shrink-0 items-center gap-4 rounded-full bg-surface px-8 text-caption font-semibold text-store-plum-ink hover:bg-mist focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-surface">
              <UserRoundPen aria-hidden="true" className="size-13" />
              Edit
            </Link>
          </div>
          <dl className="divide-y divide-line px-13">
            <div className="flex items-center gap-8 py-8">
              <Mail aria-hidden="true" className="size-15 shrink-0 text-maroon" />
              <div className="min-w-0">
                <dt className="text-micro text-ink-muted">Email address</dt>
                <dd className="text-caption font-medium wrap-anywhere">{email || "Email address not added"}</dd>
              </div>
            </div>
            <div className="flex items-center gap-8 py-8">
              <Phone aria-hidden="true" className="size-15 shrink-0 text-maroon" />
              <div className="min-w-0">
                <dt className="text-micro text-ink-muted">Mobile number</dt>
                <dd className="text-caption font-medium wrap-anywhere tabular-nums">{phone || "Mobile number not added"}</dd>
              </div>
            </div>
          </dl>
        </section>
        <div className="mt-9 grid gap-9">
          <ProfileStats stats={user.stats} />
          <Link href={ROUTES.wallet} className="flex items-center gap-9 rounded-card border border-gold-trim/65 bg-grain-cream p-10 text-maroon shadow-soft focus-visible:outline-2 focus-visible:outline-offset-2">
            <span className="grid size-34 shrink-0 place-items-center rounded-field bg-store-plum text-white"><Wallet aria-hidden="true" className="size-17" /></span>
            <span className="min-w-0 flex-1">
              <span className="block text-label font-semibold">RK Wallet</span>
              <span className="block text-micro text-ink-muted">{wallet ? "Available balance" : "View wallet"}</span>
            </span>
            {wallet && <span className="font-display text-title font-semibold tabular-nums">{formatPrice(wallet.balanceInPaise / 100)}</span>}
            <ChevronRight aria-hidden="true" className="size-14 shrink-0" />
          </Link>
        </div>
        <SettingsList />
      </div>
    </main>
  );
}

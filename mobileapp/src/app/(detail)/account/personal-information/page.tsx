import type { Metadata } from "next";
import { redirect } from "next/navigation";
import { PersonalInfoForm } from "@/components/features/account/PersonalInfoForm";
import { ProfilePhoto } from "@/components/features/account/ProfilePhoto";
import { RefundDetailsForm, type RefundDetails } from "@/components/features/account/RefundDetailsForm";
import { WhatsAppReminders } from "@/components/features/account/WhatsAppReminders";
import { DetailHeader } from "@/components/layout/DetailHeader";
import { ROUTES } from "@/lib/constants";
import { getAccountData, getCurrentUser } from "@/services/user";

export const metadata: Metadata = {
  title: "Personal information | Clothing Store",
};

export default async function PersonalInformationPage() {
  const user = await getCurrentUser();
  if (!user) redirect(`${ROUTES.login}?next=${encodeURIComponent(ROUTES.profileInfo)}`);
  const [refundDetails, reminders] = await Promise.all([
    getAccountData<RefundDetails>("refund-details").catch(() => null),
    getAccountData<{ enabled: boolean }>("whatsapp-wishlist").catch(() => null),
  ]);

  return (
    <main className="min-h-dvh">
      <DetailHeader title="Personal Information" fallbackHref={ROUTES.account} hasCartLink={false} />
      <div key={user.id} className="mx-auto grid w-[95%] gap-12 pt-12 pb-[calc(var(--du)*24+env(safe-area-inset-bottom))]">
        <ProfilePhoto user={user} />
        <PersonalInfoForm user={user} />
        <RefundDetailsForm initialDetails={refundDetails} />
        {reminders && <WhatsAppReminders initialEnabled={reminders.enabled} hasMobile={Boolean(user.phone.trim())} />}
      </div>
    </main>
  );
}

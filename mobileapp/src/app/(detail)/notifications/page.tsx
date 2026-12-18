import type { Metadata } from "next";
import { NotificationsScreen } from "@/components/features/notifications/NotificationsScreen";
import { getCurrentUser } from "@/services/user";

export const metadata: Metadata = {
  title: "Notifications | Clothing Store",
};

export default async function NotificationsPage() {
  const user = await getCurrentUser();
  return <NotificationsScreen userId={user?.id} />;
}

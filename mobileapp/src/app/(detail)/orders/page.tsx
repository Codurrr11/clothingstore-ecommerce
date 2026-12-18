import type { Metadata } from "next";
import { redirect } from "next/navigation";
import { ROUTES } from "@/lib/constants";
import { getCurrentUser } from "@/services/user";
import { OrdersScreen } from "@/components/features/order/OrdersScreen";

export const metadata: Metadata = {
  title: "My orders | Clothing Store",
};

export default async function OrdersPage() {
  if (!(await getCurrentUser())) redirect(`${ROUTES.login}?next=${encodeURIComponent(ROUTES.orders)}`);
  return <OrdersScreen />;
}

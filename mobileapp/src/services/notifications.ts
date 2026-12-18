import { ROUTES } from "@/lib/constants";
import { formatPrice } from "@/lib/format";
import { StoreError, storeRequest } from "@/lib/store-request";
import type { AppNotification, OrderStage } from "@/types/catalog";

type NotificationEvent = {
  id: string;
  event: "registered" | "login" | "profile" | "password" | "payment" | "refund" | "wallet" | "wishlist";
  reference: string;
  amountInPaise: number;
  createdAt: string;
};

type NotificationFeed = {
  orders: { id: string; label: string; updatedAt: string; stage: OrderStage | null }[];
  events: NotificationEvent[];
};

type NotificationCopy = Pick<AppNotification, "kind" | "title" | "body" | "href">;

function getEventCopy({ event, reference, amountInPaise }: NotificationEvent): NotificationCopy {
  const amount = formatPrice(amountInPaise / 100);
  const orderHref = reference ? ROUTES.track(reference) : ROUTES.orders;

  switch (event) {
    case "registered":
      return { kind: "account", title: "Welcome to Clothing Store", body: "Your account is ready.", href: ROUTES.account };
    case "login":
      return { kind: "account", title: "New sign-in", body: "A sign-in was recorded on your account.", href: ROUTES.account };
    case "profile":
      return { kind: "account", title: "Profile updated", body: "Your account details were updated.", href: ROUTES.profileInfo };
    case "password":
      return { kind: "account", title: "Password changed", body: "Contact support if you didn’t make this change.", href: ROUTES.help };
    case "payment":
      return { kind: "order", title: "Payment received", body: `Payment received for order #${reference}.`, href: orderHref };
    case "refund":
      return { kind: "order", title: "Refund processed", body: `${amount} refunded for order #${reference}.`, href: orderHref };
    case "wallet":
      return { kind: "account", title: "RK Wallet credited", body: `${amount} was returned to your RK Wallet.`, href: ROUTES.wallet };
    case "wishlist":
      return { kind: "offer", title: "Wishlist reminder", body: "Check the latest prices and availability of your saved sarees.", href: ROUTES.wishlist };
  }
}

export async function getNotifications(): Promise<AppNotification[]> {
  try {
    const { orders, events } = await storeRequest<NotificationFeed>("notifications");
    const orderUpdates = orders.map((order): AppNotification => ({
      id: `${order.id}-${order.updatedAt}`,
      kind: "order",
      title: `Order #${order.id}`,
      body: order.label,
      createdAt: order.updatedAt,
      href: ROUTES.track(order.id),
      isRead: false,
      stage: order.stage ?? undefined,
    }));
    const accountUpdates = events.map((event): AppNotification => ({
      ...getEventCopy(event), id: `event-${event.id}`, createdAt: event.createdAt, isRead: false,
    }));
    return [...orderUpdates, ...accountUpdates].sort((a, b) => Date.parse(b.createdAt) - Date.parse(a.createdAt));
  } catch (error) {
    if (error instanceof StoreError && error.status === 401) return [];
    throw error;
  }
}

import Image from "@/components/shared/AppImage";
import Link from "next/link";
import { memo } from "react";
import { cn } from "@/lib/cn";
import { ROUTES } from "@/lib/constants";
import { formatPrice } from "@/lib/format";
import { formatOrderDate, getEstimatedDelivery } from "@/lib/order-tracking";
import type { Order } from "@/types/catalog";
import { OrderStatusBadge } from "./OrderStatusBadge";

const THUMBNAIL_LIMIT = 3;

type OrderCardProps = {
  order: Order;
};

const PILL_CLASS =
  "relative flex h-32 items-center rounded-full px-14 text-chip font-semibold transition-transform duration-150 ease-brand after:absolute after:-inset-y-6 after:inset-x-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary active:scale-[.95] motion-reduce:transition-none";

function getDeliveryNote(order: Order): string {
  if (order.closed) return order.statusLabel ?? "Closed";
  if (order.status === "delivered") {
    return `Delivered on ${formatOrderDate(new Date(order.updatedAt))}`;
  }
  if (order.status === "out-for-delivery") {
    return "Arriving today";
  }
  return `Expected by ${formatOrderDate(getEstimatedDelivery(order))}`;
}

export const OrderCard = memo(function OrderCard({ order }: OrderCardProps) {
  const isDelivered = order.status === "delivered";
  const itemCount = order.items.reduce((sum, { quantity }) => sum + quantity, 0);
  const extraCount = order.items.length - THUMBNAIL_LIMIT;

  return (
    <li className="animate-rise rounded-card bg-mist p-12 motion-reduce:animate-none">
      <div className="flex items-start justify-between gap-10">
        <div className="min-w-0">
          <h3 className="truncate text-label font-semibold">Order #{order.id}</h3>
          <p className="mt-2 text-micro text-ink-muted">Placed on {formatOrderDate(new Date(order.placedAt))}</p>
        </div>
        <OrderStatusBadge stage={order.status} label={order.statusLabel} />
      </div>

      <div className="mt-12 flex items-center gap-10">
        <div className="flex -space-x-14">
          {order.items.slice(0, THUMBNAIL_LIMIT).map(({ productId, image, title }, index) => (
            <span key={`${productId}-${index}`} className="relative size-48 overflow-hidden rounded-field border-2 border-mist bg-surface">
              <Image src={image.src} alt={title} fill sizes="192px" className="object-cover object-top" />
            </span>
          ))}
          {extraCount > 0 && (
            <span className="relative flex size-48 items-center justify-center rounded-field border-2 border-mist bg-surface text-chip font-semibold">
              +{extraCount}
            </span>
          )}
        </div>
        <div className="min-w-0 flex-1">
          <p className="truncate text-label font-medium">{order.items[0]?.title ?? "Order details"}</p>
          <p className="mt-2 text-micro text-ink-muted">
            {itemCount} {itemCount === 1 ? "saree" : "sarees"} · {formatPrice(order.total)}
          </p>
        </div>
      </div>

      <div className="mt-12 flex items-center justify-between gap-8 border-t border-line pt-10">
        <p className={cn("text-chip font-medium", isDelivered ? "text-success" : "text-ink")}>{getDeliveryNote(order)}</p>
        <div className="flex gap-8">
          {isDelivered && (
            <Link href={ROUTES.review(order.id)} className={cn(PILL_CLASS, "bg-surface text-ink")}>
              Rate
            </Link>
          )}
          <Link href={ROUTES.track(order.id)} className={cn(PILL_CLASS, "bg-primary text-surface")}>
            {isDelivered ? "Details" : "Track"}
          </Link>
        </div>
      </div>
    </li>
  );
});

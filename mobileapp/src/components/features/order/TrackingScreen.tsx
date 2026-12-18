"use client";

import { CalendarDays, PackageSearch } from "lucide-react";
import { DetailHeader } from "@/components/layout/DetailHeader";
import { EmptyState } from "@/components/shared/EmptyState";
import { ErrorState } from "@/components/shared/ErrorState";
import { Button } from "@/components/ui/Button";
import { Skeleton } from "@/components/ui/Skeleton";
import { useOrders } from "@/hooks/useOrders";
import { ROUTES, STORE_ORIGIN } from "@/lib/constants";
import { formatOrderDate, getEstimatedDelivery } from "@/lib/order-tracking";
import { OrderStatusBadge } from "./OrderStatusBadge";
import { OrderItemsSummary } from "./OrderItemsSummary";
import { OrderStageTracker } from "./OrderStageTracker";

type TrackingScreenProps = {
  orderId: string;
};

export function TrackingScreen({ orderId }: TrackingScreenProps) {
  const { orders, isLoading, isError, refetch } = useOrders();
  const order = orders.find(({ id }) => id === orderId);

  function renderTrackingDetails() {
    if (isLoading) {
      return (
        <div aria-busy="true" aria-label="Loading order" className="flex flex-col gap-12">
          <Skeleton className="h-132 rounded-panel" />
          <Skeleton className="h-196 rounded-panel" />
        </div>
      );
    }
    if (isError) {
      return <ErrorState onRetry={refetch} />;
    }
    if (!order) {
      return (
        <EmptyState icon={PackageSearch} title="Order not found" message="We could not find this order on your account.">
          <Button href={ROUTES.home}>Go to homepage</Button>
        </EmptyState>
      );
    }
    const isDelivered = order.status === "delivered";
    const deliveryDate = isDelivered ? new Date(order.updatedAt) : getEstimatedDelivery(order);

    return (
      <>
        <section aria-label="Delivery summary" className="overflow-hidden rounded-panel border border-line bg-surface shadow-soft">
          <div className="flex flex-wrap items-center justify-between gap-x-8 gap-y-5 px-14 py-9">
            <p className="min-w-0 text-caption font-semibold wrap-anywhere text-ink">Order #{order.id}</p>
            <OrderStatusBadge stage={order.status} label={order.statusLabel} />
          </div>
          {!order.closed && <div className="flex items-center gap-10 border-y border-line bg-grain-cream px-14 py-13">
            <span className="grid size-38 shrink-0 place-items-center rounded-field bg-brand-header text-accent">
              <CalendarDays strokeWidth={1.75} aria-hidden="true" className="size-19" />
            </span>
            <div>
              <h2 className="text-caption font-medium text-ink-muted">{isDelivered ? "Delivered on" : "Estimated delivery"}</h2>
              <p className="mt-3 font-display text-display-md text-maroon">
                <time dateTime={deliveryDate.toISOString()}>{formatOrderDate(deliveryDate)}</time>
              </p>
            </div>
          </div>}
          <dl className="grid grid-cols-2 divide-x divide-line text-caption">
            <div className="min-w-0 px-14 py-9">
              <dt className="text-ink-muted">Order placed</dt>
              <dd className="mt-2 font-semibold">{formatOrderDate(new Date(order.placedAt))}</dd>
            </div>
            <div className="min-w-0 px-14 py-9">
              <dt className="text-ink-muted">Ships from</dt>
              <dd className="mt-2 font-semibold">{STORE_ORIGIN}</dd>
            </div>
          </dl>
        </section>
        {!order.closed && <section aria-labelledby="tracking-timeline" className="mt-12 rounded-panel border border-line bg-surface p-14">
          <h2 id="tracking-timeline" className="font-display text-display-sm">Order progress</h2>
          <OrderStageTracker stage={order.status} />
        </section>}
        <OrderItemsSummary order={order} />
        <div className="mt-16 grid grid-cols-2 gap-8">
          <Button href={ROUTES.help} variant="light" className="border border-line px-8! text-label!">
            Need help?
          </Button>
          {isDelivered ? (
            <Button href={ROUTES.review(order.id)} className="px-8! text-label!">
              Rate order
            </Button>
          ) : (
            <Button href={ROUTES.home} className="px-8! text-label!">
              Keep shopping
            </Button>
          )}
        </div>
      </>
    );
  }

  return (
    <main className="min-h-dvh bg-mist/40">
      <DetailHeader title="Tracking Order" fallbackHref={ROUTES.home} />
      <div className="px-14 pt-16 pb-[calc(var(--du)*32+env(safe-area-inset-bottom))]">
        {renderTrackingDetails()}
      </div>
    </main>
  );
}

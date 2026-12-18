"use client";

import { Package } from "lucide-react";
import { useState } from "react";
import { DetailHeader } from "@/components/layout/DetailHeader";
import { CategoryTabRow } from "@/components/shared/CategoryTabRow";
import { EmptyState } from "@/components/shared/EmptyState";
import { ErrorState } from "@/components/shared/ErrorState";
import { Button } from "@/components/ui/Button";
import { Skeleton } from "@/components/ui/Skeleton";
import { useOrders } from "@/hooks/useOrders";
import { ORDER_FILTERS, ROUTES } from "@/lib/constants";
import { isOrderActive } from "@/lib/order-tracking";
import { OrderCard } from "./OrderCard";

type OrderFilter = (typeof ORDER_FILTERS)[number]["id"];

const SKELETON_KEYS = ["a", "b", "c"];

export function OrdersScreen() {
  const { orders, isLoading, isError, refetch } = useOrders();
  const [filter, setFilter] = useState<OrderFilter>("all");

  const visible = orders.filter((order) =>
    filter === "all" ? true : filter === "active" ? isOrderActive(order) : order.status === "delivered",
  );

  const tabs = ORDER_FILTERS.map(({ id, label }) => {
    const count = id === "all" ? orders.length : orders.filter((order) => id === "active" ? isOrderActive(order) : order.status === "delivered").length;
    return { id, label: `${label} (${count})`, isActive: id === filter, onSelect: () => setFilter(id) };
  });

  function renderContent() {
    if (isLoading) {
      return (
        <div aria-busy="true" aria-label="Loading orders" className="flex flex-col gap-10 px-14">
          {SKELETON_KEYS.map((key) => (
            <Skeleton key={key} className="h-170 rounded-card" />
          ))}
        </div>
      );
    }
    if (isError) {
      return <ErrorState onRetry={refetch} />;
    }
    if (orders.length === 0) {
      return (
        <EmptyState icon={Package} title="No orders yet" message="Your orders will show up here once you place one.">
          <Button href={ROUTES.home}>Start shopping</Button>
        </EmptyState>
      );
    }
    return (
      <>
        <CategoryTabRow ariaLabel="Filter orders" tabs={tabs} />
        {visible.length === 0 ? (
          <EmptyState
            icon={Package}
            title={filter === "delivered" ? "Nothing delivered yet" : "No active orders"}
            message="Try another filter to see the rest of your orders."
          />
        ) : (
          <ul className="mt-12 flex flex-col gap-10 px-14">
            {visible.map((order) => (
              <OrderCard key={order.id} order={order} />
            ))}
          </ul>
        )}
      </>
    );
  }

  return (
    <main className="min-h-dvh pb-[calc(var(--du)*24+env(safe-area-inset-bottom))]">
      <DetailHeader title="My Orders" fallbackHref={ROUTES.account} />
      <div className="mt-18">{renderContent()}</div>
    </main>
  );
}

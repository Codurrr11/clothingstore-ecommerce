"use client";

import { BellOff, CheckCheck } from "lucide-react";
import { useState } from "react";
import { DetailHeader } from "@/components/layout/DetailHeader";
import { CategoryTabRow } from "@/components/shared/CategoryTabRow";
import { EmptyState } from "@/components/shared/EmptyState";
import { ErrorState } from "@/components/shared/ErrorState";
import { Skeleton } from "@/components/ui/Skeleton";
import { useNotifications } from "@/hooks/useNotifications";
import { NOTIFICATION_FILTERS, ROUTES } from "@/lib/constants";
import { useNotificationsStore } from "@/store/notifications";
import type { AppNotification } from "@/types/catalog";
import { NotificationItem } from "./NotificationItem";

type NotificationFilter = (typeof NOTIFICATION_FILTERS)[number]["id"];

const DAY_MS = 24 * 60 * 60 * 1000;
const WEEK_DAYS = 7;
const SKELETON_KEYS = ["a", "b", "c", "d"];

function groupByAge(items: AppNotification[], now: number): { title: string; items: AppNotification[] }[] {
  const age = ({ createdAt }: AppNotification) => (now - new Date(createdAt).getTime()) / DAY_MS;
  return [
    { title: "Today", items: items.filter((item) => age(item) < 1) },
    { title: "This week", items: items.filter((item) => age(item) >= 1 && age(item) < WEEK_DAYS) },
    { title: "Earlier", items: items.filter((item) => age(item) >= WEEK_DAYS) },
  ].filter(({ items: group }) => group.length > 0);
}

export function NotificationsScreen({ userId }: { userId?: string }) {
  const { notifications, unreadCount, isLoading, isError, refetch } = useNotifications(userId);
  const markRead = useNotificationsStore(({ markRead }) => markRead);
  const markAllRead = useNotificationsStore(({ markAllRead }) => markAllRead);
  const [filter, setFilter] = useState<NotificationFilter>("all");
  const [now] = useState(() => Date.now());

  const visible = filter === "all" ? notifications : notifications.filter(({ kind }) => kind === filter);
  const tabs = NOTIFICATION_FILTERS.map(({ id, label }) => ({
    id,
    label,
    isActive: id === filter,
    onSelect: () => setFilter(id),
  }));

  function renderContent() {
    if (isLoading) {
      return (
        <div aria-busy="true" aria-label="Loading notifications" className="flex flex-col gap-8 px-14">
          {SKELETON_KEYS.map((key) => (
            <Skeleton key={key} className="h-76 rounded-card" />
          ))}
        </div>
      );
    }
    if (isError && notifications.length === 0) {
      return <ErrorState onRetry={refetch} />;
    }
    if (visible.length === 0) {
      return (
        <EmptyState
          icon={BellOff}
          title="You are all caught up"
          message="Order, wallet and account updates will show up here."
        />
      );
    }
    return (
      <div className="flex flex-col gap-16 px-14">
        {groupByAge(visible, now).map(({ title, items }) => (
          <section key={title} aria-label={title}>
            <h2 className="mb-6 text-chip font-semibold tracking-[0.12em] text-ink-muted uppercase">{title}</h2>
            <ul className="flex flex-col gap-6">
              {items.map((notification) => (
                <NotificationItem key={notification.id} notification={notification} now={now} onOpen={markRead} />
              ))}
            </ul>
          </section>
        ))}
      </div>
    );
  }

  return (
    <main className="min-h-dvh pb-[calc(var(--du)*24+env(safe-area-inset-bottom))]">
      <DetailHeader title="Notifications" fallbackHref={ROUTES.home} hasCartLink={false} />
      <div className="mt-16 flex items-center justify-between px-14">
        <p aria-live="polite" className="text-label text-ink-muted">
          {unreadCount > 0 ? (
            <>
              You have <span className="font-semibold text-ink">{unreadCount} unread</span>
            </>
          ) : (
            "No unread notifications"
          )}
        </p>
        <button
          type="button"
          onClick={() => markAllRead(notifications.map(({ id }) => id))}
          disabled={unreadCount === 0}
          className="relative flex items-center gap-4 text-chip font-semibold after:absolute after:-inset-x-6 after:-inset-y-14 focus-visible:outline-2 focus-visible:outline-primary disabled:text-ink-muted/60"
        >
          <CheckCheck strokeWidth={2} aria-hidden="true" className="size-14" />
          Mark all as read
        </button>
      </div>
      <CategoryTabRow ariaLabel="Filter notifications" tabs={tabs} className="mt-10" />
      <div className="mt-14">{renderContent()}</div>
    </main>
  );
}

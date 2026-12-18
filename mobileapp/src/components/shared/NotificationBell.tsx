"use client";

import { ArrowUpRight, Bell, CheckCheck, Gift, Trash2 } from "lucide-react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useEffect, useId, useRef, useState } from "react";
import { toast } from "sonner";
import { NotificationItem } from "@/components/features/notifications/NotificationItem";
import { useNotifications } from "@/hooks/useNotifications";
import { ROUTES } from "@/lib/constants";
import { showAppAlert } from "@/lib/app-alert";
import { useNotificationsStore } from "@/store/notifications";

type NotificationBellProps = {
  className: string;
  userId?: string;
  showAlerts: boolean;
};

export function NotificationBell({ className, userId, showAlerts }: NotificationBellProps) {
  const { notifications, unreadCount, isLoading, isError, isSuccess, refetch } = useNotifications(userId);
  const markRead = useNotificationsStore(({ markRead }) => markRead);
  const markAllRead = useNotificationsStore(({ markAllRead }) => markAllRead);
  const clearNotifications = useNotificationsStore((state) => state.clearNotifications);
  const router = useRouter();
  const panelId = useId();
  const panelRef = useRef<HTMLDivElement>(null);
  const seen = useRef<{ userId: string; ids: Set<string> } | null>(null);
  const activeToast = useRef<string | null>(null);
  const [now] = useState(() => Date.now());

  useEffect(() => {
    if (!showAlerts || !userId || !isSuccess) return;
    const previous = seen.current?.userId === userId ? seen.current.ids : null;
    seen.current = { userId, ids: new Set(notifications.map(({ id }) => id)) };
    if (!previous) return;

    const arrivals = notifications.filter(({ id, isRead }) => !previous.has(id) && !isRead);
    const latest = arrivals[0];
    if (!latest) return;

    if (activeToast.current) toast.dismiss(activeToast.current);
    const toastId = `notification-${userId}-${latest.id}`;
    activeToast.current = toastId;
    toast(arrivals.length === 1 ? latest.title : `${arrivals.length} new notifications`, {
      id: toastId,
      position: "top-right",
      icon: <Bell aria-hidden="true" size={18} />,
      description: arrivals.length === 1 ? latest.body : undefined,
      action: { label: "View", onClick: () => router.push(ROUTES.notifications) },
    });
  }, [notifications, isSuccess, router, showAlerts, userId]);

  useEffect(() => () => {
    if (activeToast.current) {
      toast.dismiss(activeToast.current);
      activeToast.current = null;
    }
  }, [userId]);

  function closePanel() {
    panelRef.current?.hidePopover();
  }

  async function handleClearAll() {
    if (!userId || !notifications.length) return;
    closePanel();
    const confirmed = await showAppAlert({
      title: "Clear all notifications?",
      text: "This removes your current notifications from this device.",
      confirmButtonText: "Clear all",
      confirmRemoval: true,
    });
    if (confirmed) clearNotifications(userId, notifications.map(({ id }) => id));
    panelRef.current?.showPopover();
  }

  return (
    <>
      <button type="button" popoverTarget={panelId} aria-label={unreadCount ? `Notifications, ${unreadCount} unread` : "Notifications"} className={className}>
        <Bell strokeWidth={1.75} aria-hidden="true" className="size-14" />
        {unreadCount > 0 && (
          <span key={unreadCount} aria-hidden="true" className="absolute -top-1 -right-1 grid h-[16px] min-w-[16px] animate-bump place-items-center rounded-full bg-collection-line px-[3px] text-[10px] leading-none font-bold text-store-plum-ink motion-reduce:animate-none">
            {unreadCount > 99 ? "99+" : unreadCount}
          </span>
        )}
      </button>
      <div
        id={panelId}
        ref={panelRef}
        popover="auto"
        aria-label="Recent notifications"
        role="region"
        className="design-scale fixed inset-auto top-[calc(env(safe-area-inset-top)+max(48px,var(--du)*45))] right-[max(12px,calc((100vw-var(--app-max-w))/2+12px))] m-0 w-[min(calc(100vw-24px),356px)] overflow-hidden rounded-card border border-gold-trim/50 bg-surface text-ink shadow-float"
      >
        <div className="border-b border-gold-trim/40 bg-store-plum px-11 pt-10 text-surface">
          <div className="flex items-center justify-between gap-6">
            <h2 className="flex items-center gap-7 font-display text-title font-semibold">
              <span className="grid size-24 shrink-0 place-items-center rounded-full border border-gold-trim/60 bg-white/10 text-collection-line">
                <Gift aria-hidden="true" className="size-13 motion-safe:animate-nav-icon" />
              </span>
              Notifications
            </h2>
            {unreadCount > 0 && <span className="shrink-0 rounded-full bg-collection-cream px-7 py-3 text-micro font-semibold text-store-plum-ink">{unreadCount} unread</span>}
          </div>
          <div className="mt-4 flex flex-wrap items-center justify-between gap-x-6 text-chip font-semibold">
            {unreadCount > 0 && <button type="button" onClick={() => markAllRead(notifications.map(({ id }) => id))} className="inline-flex min-h-[36px] items-center gap-4 rounded-field focus-visible:outline-2 focus-visible:outline-surface">
              <CheckCheck aria-hidden="true" className="size-12 text-collection-line" />
              Mark all as read
            </button>}
            {userId && notifications.length > 0 && (
              <button type="button" onClick={() => void handleClearAll()} className="inline-flex min-h-[36px] items-center gap-4 rounded-field focus-visible:outline-2 focus-visible:outline-surface">
                <Trash2 aria-hidden="true" className="size-12" /> Clear all
              </button>
            )}
            <Link href={ROUTES.notifications} onNavigate={closePanel} className="inline-flex min-h-[36px] items-center gap-4 rounded-field text-collection-line focus-visible:outline-2 focus-visible:outline-surface">
              View all <ArrowUpRight aria-hidden="true" className="size-12" />
            </Link>
          </div>
        </div>
        <div className="max-h-[min(52dvh,360px)] overflow-y-auto overscroll-contain p-8 [scrollbar-width:thin]">
        {notifications.length > 0 ? (
          <ul className="flex flex-col gap-4">
            {notifications.slice(0, 5).map((notification) => (
              <NotificationItem key={notification.id} notification={notification} now={now} compact onOpen={(id) => { markRead(id); closePanel(); }} />
            ))}
          </ul>
        ) : isError ? (
          <button type="button" onClick={() => void refetch()} className="px-5 py-9 text-caption font-semibold text-store-plum-ink underline">Couldn’t load notifications. Try again</button>
        ) : (
          <p className="px-5 py-9 text-caption text-ink-muted">{isLoading ? "Loading notifications…" : userId ? "No notifications" : "Sign in to see your notifications."}</p>
        )}
        </div>
      </div>
    </>
  );
}

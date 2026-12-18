"use client";

import { useQuery } from "@tanstack/react-query";
import { useMemo } from "react";
import { getNotifications } from "@/services/notifications";
import { useNotificationsStore } from "@/store/notifications";
import type { AppNotification } from "@/types/catalog";
import { usePersistHydrated } from "./usePersistHydrated";

/** Notifications with read state applied from this device. */
export function useNotifications(userId: string | undefined) {
  const isHydrated = usePersistHydrated(useNotificationsStore);
  const readIds = useNotificationsStore(({ readIds }) => readIds);
  const clearedIds = useNotificationsStore(({ clearedByUser }) => userId ? clearedByUser[userId] : undefined);
  const query = useQuery({
    queryKey: ["notifications", userId],
    queryFn: getNotifications,
    enabled: Boolean(userId),
    refetchInterval: 30_000,
    refetchOnWindowFocus: "always",
  });

  const notifications = useMemo<AppNotification[]>(
    () =>
      (query.data ?? []).filter(({ id }) => !isHydrated || !clearedIds?.includes(id)).map((notification) => ({
        ...notification,
        isRead: notification.isRead || (isHydrated && readIds.includes(notification.id)),
      })),
    [query.data, readIds, clearedIds, isHydrated],
  );

  return {
    notifications,
    unreadCount: isHydrated ? notifications.filter(({ isRead }) => !isRead).length : 0,
    isLoading: Boolean(userId) && query.isPending,
    isError: query.isError,
    isSuccess: query.isSuccess,
    refetch: query.refetch,
  };
}

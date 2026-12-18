import { create } from "zustand";
import { persist } from "zustand/middleware";

type NotificationsState = {
  readIds: string[];
  clearedByUser: Record<string, string[]>;
  clearNotifications: (userId: string, ids: string[]) => void;
  markRead: (id: string) => void;
  markAllRead: (ids: string[]) => void;
};

/** Which notifications the shopper has opened on this device. */
export const useNotificationsStore = create<NotificationsState>()(
  persist(
    (set) => ({
      readIds: [],
      clearedByUser: {},
      clearNotifications: (userId, ids) => set(({ clearedByUser }) => ({
        clearedByUser: { ...clearedByUser, [userId]: [...new Set([...(clearedByUser[userId] ?? []), ...ids])] },
      })),
      markRead: (id) => set(({ readIds }) => ({ readIds: readIds.includes(id) ? readIds : [...readIds, id] })),
      markAllRead: (ids) => set(({ readIds }) => ({ readIds: [...new Set([...readIds, ...ids])] })),
    }),
    { name: "rk-notifications" },
  ),
);

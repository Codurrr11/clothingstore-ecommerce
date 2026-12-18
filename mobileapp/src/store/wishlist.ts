import { create } from "zustand";
import { persist } from "zustand/middleware";
import { storeRequest } from "@/lib/store-request";

type WishlistState = {
  ids: Record<string, true>;
  toggle: (productId: string) => void;
  remove: (productId: string) => void;
  restore: (productIds: string[]) => void;
};

function without(ids: Record<string, true>, productId: string): Record<string, true> {
  return Object.fromEntries(Object.entries(ids).filter(([id]) => id !== productId)) as Record<string, true>;
}

let sync = Promise.resolve();

function syncReminderItems(operation: "add" | "remove", ids: string[]) {
  sync = sync.then(async () => {
    await storeRequest("whatsapp-wishlist", { operation, ids }).catch(() => undefined);
  });
}

export const useWishlistStore = create<WishlistState>()(
  persist(
    (set, get) => ({
      ids: {},
      toggle: (productId) => {
        if (get().ids[productId]) get().remove(productId);
        else get().restore([productId]);
      },
      remove: (productId) => {
        set(({ ids }) => ({ ids: without(ids, productId) }));
        syncReminderItems("remove", [productId]);
      },
      restore: (productIds) => {
        set(({ ids }) => ({ ids: { ...ids, ...Object.fromEntries(productIds.map((id) => [id, true as const])) } }));
        if (productIds.length) syncReminderItems("add", productIds);
      },
    }),
    { name: "rk-wishlist" },
  ),
);

/** Saved ids, most recently saved first. */
export function selectWishlistIds({ ids }: WishlistState): string[] {
  return Object.keys(ids).reverse();
}

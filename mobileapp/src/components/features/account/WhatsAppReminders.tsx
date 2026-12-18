"use client";

import { useState } from "react";
import { storeRequest } from "@/lib/store-request";
import { getSession } from "@/services/auth";
import { selectWishlistIds, useWishlistStore } from "@/store/wishlist";

export function WhatsAppReminders({ initialEnabled, hasMobile }: { initialEnabled: boolean; hasMobile: boolean }) {
  const [enabled, setEnabled] = useState(initialEnabled);
  const [pending, setPending] = useState(false);
  const [message, setMessage] = useState("");

  async function save(next: boolean) {
    setPending(true);
    setMessage("");
    try {
      const { csrf } = await getSession();
      const ids = next ? selectWishlistIds(useWishlistStore.getState()).slice(0, 500) : [];
      const result = await storeRequest<{ enabled: boolean }>("whatsapp-wishlist", { operation: "preference", enabled: next, ids, csrf });
      setEnabled(result.enabled);
      setMessage(result.enabled ? "Wishlist reminders enabled." : "Wishlist reminders turned off.");
    } catch (error) {
      setMessage(error instanceof Error ? error.message : "Could not update your preference. Try again.");
    } finally {
      setPending(false);
    }
  }

  return (
    <section aria-labelledby="whatsapp-reminders-title" className="rounded-card border border-line bg-surface p-14 shadow-soft">
      <h2 id="whatsapp-reminders-title" className="font-display text-title font-semibold text-maroon">WhatsApp reminders</h2>
      <label className="mt-7 flex items-center gap-7 text-label font-medium">
        <input type="checkbox" checked={enabled} disabled={pending || (!hasMobile && !enabled)} className="size-16 accent-primary" onChange={(event) => void save(event.target.checked)} />
        Wishlist offers and reminders every three days
      </label>
      {!hasMobile && <p className="mt-5 text-caption text-ink-muted">Add a mobile number to receive reminders.</p>}
      <p role="status" className="mt-5 text-caption text-ink-muted">{message}</p>
    </section>
  );
}

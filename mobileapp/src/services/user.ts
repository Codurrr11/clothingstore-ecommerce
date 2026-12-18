import { cookies } from "next/headers";
import { cache } from "react";
import { storeCookieHeader, storeEndpoint } from "@/lib/store-backend";
import type { User } from "@/types/catalog";

export async function getAccountData<T>(action: "session" | "orders" | "addresses" | "checkout-addresses" | "wallet" | "gallery" | "refund-details" | "whatsapp-wishlist", query?: Record<string, string>): Promise<T | null> {
  const jar = await cookies();
  const cookie = storeCookieHeader((name) => jar.get(name)?.value);
  if (!cookie) return null;
  const url = storeEndpoint(action);
  for (const [name, value] of Object.entries(query ?? {})) url.searchParams.set(name, value);
  const response = await fetch(url, {
    headers: { Cookie: cookie },
    cache: "no-store",
    signal: AbortSignal.timeout(10000),
  });
  if (response.status === 401) return null;
  if (!response.ok) throw new Error("Your account is temporarily unavailable.");
  return response.json();
}

export const getCurrentUser = cache(async (): Promise<User | null> =>
  (await getAccountData<{ user: User | null }>("session"))?.user ?? null,
);

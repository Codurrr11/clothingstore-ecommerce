const base = new URL(
  process.env.RK_PHP_STORE_URL ?? "http://127.0.0.1:8080/clothingstore/",
);
if (!base.pathname.endsWith("/")) base.pathname += "/";

export function storeCookieHeader(read: (name: string) => string | undefined) {
  return [["rk_mobile_session", "rk_mobile_session"], ["rk_mobile_remember", "rk_customer_remember"]]
    .flatMap(([name, upstreamName]) => {
      const value = read(name);
      return value ? [`${upstreamName}=${encodeURIComponent(value)}`] : [];
    }).join("; ");
}

export function storeUrl(path: string) {
  return new URL(path, base);
}

export function storeEndpoint(action: string) {
  const url = storeUrl("mobileapp/backend/api.php");
  url.searchParams.set("action", action);
  return url;
}

export async function fetchStoreData<T>(action: "catalog" | "content"): Promise<T> {
  const response = await fetch(storeEndpoint(action), {
    next: { revalidate: 30 },
    signal: AbortSignal.timeout(10000),
  });
  if (!response.ok) throw new Error("The store is temporarily unavailable.");
  return response.json();
}

import { PROFILE_PHOTO_REQUEST_LIMIT_BYTES, STORE_MEDIA_TIMEOUT_MS, STORE_REQUEST_LIMIT_BYTES, STORE_REQUEST_TIMEOUT_MS, TRY_ON_REQUEST_LIMIT_BYTES, TRY_ON_REQUEST_TIMEOUT_MS } from "@/lib/constants";
import { storeCookieHeader, storeEndpoint, storeUrl } from "@/lib/store-backend";
import type { NextRequest } from "next/server";

const READ_ACTIONS = new Set(["catalog", "content", "session", "orders", "notifications", "addresses", "checkout-addresses", "wallet", "gallery", "try-on-image", "reviews", "review-eligibility", "refund-details"]);
const WRITE_ACTIONS = new Set(["login", "signup", "google", "firebase-session", "logout", "profile", "profile-photo", "refund-details", "wallet", "address", "quote", "checkout", "try-on", "review"]);
READ_ACTIONS.add("whatsapp-wishlist");
WRITE_ACTIONS.add("whatsapp-wishlist");
const MEDIA_PATH = /^(?:uploads\/(?:products|categories|hero|branding|avatars)|(?:admin\/)?assets\/images)\/(?:[\p{L}\p{N} _@().-]+\/)*[\p{L}\p{N} _@().-]+\.(?:png|jpe?g|webp|gif|avif|ico|svg)$/iu;

async function media(request: NextRequest) {
  const path = request.nextUrl.searchParams.get("path") ?? "";
  if (!MEDIA_PATH.test(path) || path.split("/").some((part) => part === "." || part === "..")) {
    return new Response(null, { status: 404 });
  }
  const response = await fetch(storeUrl(path.split("/").map(encodeURIComponent).join("/")), {
    redirect: "manual",
    next: { revalidate: 300 },
    signal: AbortSignal.timeout(STORE_MEDIA_TIMEOUT_MS),
  });
  const contentType = response.headers.get("content-type") ?? "";
  if (!response.ok || !contentType.startsWith("image/")) return new Response(null, { status: 404 });
  return new Response(response.body, {
    headers: {
      "Content-Type": contentType,
      "Cache-Control": "public, max-age=300",
      "Content-Security-Policy": "default-src 'none'; sandbox",
      "X-Content-Type-Options": "nosniff",
    },
  });
}

async function forward(request: NextRequest, action: string) {
  const isGet = request.method === "GET";
  const isPublic = action === "catalog" || action === "content" || action === "reviews";
  if (!isGet) {
    const origin = request.headers.get("origin");
    const host = request.headers.get("host");
    const parsedOrigin = origin !== null && URL.canParse(origin) ? new URL(origin) : null;
    const allowedOrigin = origin === null || (parsedOrigin?.origin === origin && parsedOrigin.host === host && ["http:", "https:"].includes(parsedOrigin.protocol));
    if (request.headers.get("x-rk-mobile") !== "1" || !allowedOrigin) {
      return Response.json({ message: "Invalid app request." }, { status: 403 });
    }
  }
  const url = storeEndpoint(action);
  for (const parameter of ["id", "page", "download"]) {
    const value = request.nextUrl.searchParams.get(parameter);
    if (value !== null) url.searchParams.set(parameter, value);
  }
  const headers = new Headers();
  if (!isPublic) {
    const cookie = storeCookieHeader((name) => request.cookies.get(name)?.value);
    if (cookie) headers.set("Cookie", cookie);
  }
  if (!isGet) {
    headers.set("X-RK-Mobile", "1");
    headers.set("Content-Type", request.headers.get("content-type") ?? "application/json");
  }
  const limit = action === "try-on" ? TRY_ON_REQUEST_LIMIT_BYTES : action === "profile-photo" ? PROFILE_PHOTO_REQUEST_LIMIT_BYTES : STORE_REQUEST_LIMIT_BYTES;
  if (Number(request.headers.get("content-length") ?? 0) > limit) {
    return Response.json({ message: "The request is too large." }, { status: 413 });
  }
  const body = isGet ? undefined : await request.arrayBuffer();
  if (body && body.byteLength > limit) return Response.json({ message: "The request is too large." }, { status: 413 });
  const response = await fetch(url, {
    method: request.method,
    headers,
    body,
    redirect: "manual",
    signal: AbortSignal.timeout(action === "try-on" ? TRY_ON_REQUEST_TIMEOUT_MS : STORE_REQUEST_TIMEOUT_MS),
    ...(isPublic ? { next: { revalidate: 30 } } : { cache: "no-store" }),
  });
  if (response.status >= 300 && response.status < 400) throw new Error("Unexpected backend redirect");
  const outgoing = new Headers({
    "Cache-Control": isPublic && response.ok ? "public, max-age=15" : "private, no-store",
    "X-Content-Type-Options": "nosniff",
  });
  for (const name of ["Content-Type", "Content-Disposition", "X-Try-On-Saved", "X-Try-On-Gallery-Id"]) {
    const value = response.headers.get(name);
    if (value) outgoing.set(name, value);
  }
  for (const cookie of response.headers.getSetCookie()) {
    if (cookie.startsWith("rk_mobile_session=")) outgoing.append("Set-Cookie", cookie);
    if (cookie.startsWith("rk_customer_remember=")) {
      outgoing.append("Set-Cookie", cookie.replace(/^rk_customer_remember=/, "rk_mobile_remember="));
    }
  }
  return new Response(response.body, { status: response.status, headers: outgoing });
}

type Context = { params: Promise<{ action: string }> };

async function handle(request: NextRequest, context: Context) {
  const { action } = await context.params;
  const isGet = request.method === "GET";
  try {
    if (isGet && action === "media") return await media(request);
    if (!(isGet ? READ_ACTIONS : WRITE_ACTIONS).has(action)) {
      return Response.json({ message: "Unknown endpoint." }, { status: 404 });
    }
    return await forward(request, action);
  } catch {
    return Response.json({ message: "The store is temporarily unavailable. Please try again." }, { status: 502 });
  }
}

export { handle as GET, handle as POST };

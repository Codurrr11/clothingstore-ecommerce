"use client";

import { usePathname } from "next/navigation";
import { Toaster } from "sonner";
import { ROUTES } from "@/lib/constants";

const SIDE_OFFSET = "max(12px, calc((100vw - var(--app-max-w)) / 2 + 12px))";
const SAFE_BOTTOM = "env(safe-area-inset-bottom)";

function getBottomOffset(pathname: string): string {
  if (pathname === ROUTES.home || pathname === ROUTES.cart) {
    const clearance = pathname === ROUTES.cart ? 128 : 112;
    return `calc(max(${SAFE_BOTTOM}, var(--du) * 16) + var(--du) * ${clearance})`;
  }
  if (pathname.startsWith("/product/") || pathname === ROUTES.checkoutAddress) {
    return `calc(${SAFE_BOTTOM} + max(108px, var(--du) * 96))`;
  }
  if (
    pathname.startsWith("/c/") ||
    pathname === ROUTES.categories ||
    pathname === ROUTES.account ||
    pathname === ROUTES.wishlist
  ) {
    return `calc(${SAFE_BOTTOM} + var(--du) * 56)`;
  }
  return `calc(${SAFE_BOTTOM} + 16px)`;
}

/** Rendered outside .design-scale, so spacing here uses the standard Tailwind scale. */
export function AppToaster() {
  const bottom = getBottomOffset(usePathname());
  const top = "calc(env(safe-area-inset-top) + max(50px, var(--du) * 46))";

  return (
    <Toaster
      position="bottom-center"
      offset={{ bottom, top, right: SIDE_OFFSET }}
      mobileOffset={{ bottom, top, left: SIDE_OFFSET, right: SIDE_OFFSET }}
      toastOptions={{
        unstyled: true,
        classNames: {
          toast:
            "flex w-full items-center gap-3 rounded-card border border-line border-l-4 border-l-maroon bg-surface px-3 py-2.5 font-sans text-ink shadow-float",
          content: "min-w-0 flex-1",
          title: "text-label leading-snug font-medium break-words",
          description: "text-chip leading-snug text-ink-muted",
          actionButton:
            "min-h-9 shrink-0 rounded-full bg-maroon px-3 text-chip font-semibold whitespace-nowrap text-surface focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon",
        },
      }}
    />
  );
}

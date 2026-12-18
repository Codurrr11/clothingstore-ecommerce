"use client";

import { useCartHydrated } from "@/hooks/useCartHydrated";
import { cn } from "@/lib/cn";
import { selectCartCount, useCartStore } from "@/store/cart";

type CartCountBadgeProps = {
  /** Placement and colours; the badge sets neither, so callers never fight its defaults. */
  className: string;
};

export function CartCountBadge({ className }: CartCountBadgeProps) {
  const count = useCartStore(selectCartCount);
  const isHydrated = useCartHydrated();

  if (!isHydrated || count === 0) {
    return null;
  }

  return (
    <span
      key={count}
      className={cn(
        "absolute flex h-16 min-w-16 animate-bump items-center justify-center rounded-full px-4 text-micro leading-none font-semibold tabular-nums ring-2 motion-reduce:animate-none",
        className,
      )}
    >
      <span className="sr-only">Items in cart: </span>
      {count > 99 ? "99+" : count}
    </span>
  );
}

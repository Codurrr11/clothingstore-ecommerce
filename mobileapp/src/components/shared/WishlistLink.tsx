"use client";

import { Heart } from "lucide-react";
import Link from "next/link";
import { usePersistHydrated } from "@/hooks/usePersistHydrated";
import { ROUTES } from "@/lib/constants";
import { useWishlistStore } from "@/store/wishlist";

type WishlistLinkProps = {
  className: string;
};

export function WishlistLink({ className }: WishlistLinkProps) {
  const isHydrated = usePersistHydrated(useWishlistStore);
  const storedCount = useWishlistStore(({ ids }) => Object.keys(ids).length);
  const count = isHydrated ? storedCount : 0;

  return (
    <Link href={ROUTES.wishlist} aria-label={count ? `Wishlist, ${count} saved` : "Wishlist"} className={className}>
      <Heart strokeWidth={1.75} aria-hidden="true" className="size-14" />
      {count > 0 && (
        <span
          key={count}
          aria-hidden="true"
          className="absolute top-0 right-0 size-[8px] animate-bump rounded-full bg-[#e64576] motion-reduce:animate-none"
        />
      )}
    </Link>
  );
}

"use client";

import { Heart } from "lucide-react";
import { showAppAlert } from "@/lib/app-alert";
import { cn } from "@/lib/cn";
import { useWishlistStore } from "@/store/wishlist";

type WishlistButtonProps = {
  productId: string;
  productTitle: string;
  className?: string;
};

export function WishlistButton({ productId, productTitle, className }: WishlistButtonProps) {
  const isSaved = useWishlistStore(({ ids }) => Boolean(ids[productId]));
  const toggle = useWishlistStore(({ toggle }) => toggle);

  async function handleClick() {
    if (!isSaved) {
      toggle(productId);
      return;
    }
    if (await showAppAlert({ title: "Remove from wishlist?", text: productTitle, confirmButtonText: "Remove", confirmRemoval: true })) {
      useWishlistStore.getState().remove(productId);
    }
  }

  return (
    <button
      type="button"
      aria-pressed={isSaved}
      aria-label={`${isSaved ? "Remove" : "Save"} ${productTitle} ${isSaved ? "from" : "to"} wishlist`}
      onClick={handleClick}
      className={cn(
        "flex size-26 items-center justify-center rounded-full bg-surface text-danger shadow-soft transition-transform duration-150 ease-brand after:absolute after:-inset-9 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary active:scale-[.9] motion-reduce:transition-none",
        className,
      )}
    >
      <Heart
        strokeWidth={2}
        aria-hidden="true"
        className={cn("size-13", isSaved && "animate-bump fill-current motion-reduce:animate-none")}
      />
    </button>
  );
}

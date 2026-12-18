"use client";

import { Check, Plus } from "lucide-react";
import { useAddToCart } from "@/hooks/useAddToCart";
import { useCartHydrated } from "@/hooks/useCartHydrated";
import { cn } from "@/lib/cn";
import { useCartStore } from "@/store/cart";
import type { Product } from "@/types/catalog";

type AddToCartButtonProps = {
  product: Product;
  className?: string;
};

/** Quick add from a product card: one tap adds, the check shows it is already in the cart. */
export function AddToCartButton({ product, className }: AddToCartButtonProps) {
  const isHydrated = useCartHydrated();
  const isInCart = useCartStore(({ quantities }) => Boolean(quantities[product.id])) && isHydrated;
  const addToCart = useAddToCart();

  if (product.stock === 0) {
    return null;
  }

  const Icon = isInCart ? Check : Plus;

  return (
    <button
      type="button"
      onClick={() => addToCart(product)}
      aria-label={isInCart ? `${product.title} is in your cart, add one more` : `Add ${product.title} to cart`}
      className={cn(
        "flex size-26 items-center justify-center rounded-full shadow-soft transition-[transform,background-color,color] duration-150 ease-brand after:absolute after:-inset-9 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary active:scale-[.88] motion-reduce:transition-none",
        isInCart ? "bg-accent text-ink" : "bg-primary text-surface",
        className,
      )}
    >
      <Icon strokeWidth={2.25} aria-hidden="true" className={cn("size-13", isInCart && "animate-bump motion-reduce:animate-none")} />
    </button>
  );
}

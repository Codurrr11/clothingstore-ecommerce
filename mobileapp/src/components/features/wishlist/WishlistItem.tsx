"use client";

import { ShoppingCart, Trash2 } from "lucide-react";
import { memo } from "react";
import { ProductCard } from "@/components/shared/ProductCard";
import type { Product } from "@/types/catalog";

type WishlistItemProps = {
  product: Product;
  isAboveFold: boolean;
  onMoveToCart: (product: Product) => void;
  onRemove: (product: Product) => void;
};

export const WishlistItem = memo(function WishlistItem({ product, isAboveFold, onMoveToCart, onRemove }: WishlistItemProps) {
  const isInStock = product.stock > 0;

  return (
    <li className="flex animate-rise flex-col motion-reduce:animate-none">
      <ProductCard product={product} variant="shelf" isAboveFold={isAboveFold} />
      <div className="mt-5 flex gap-6">
        {isInStock ? (
          <button
            type="button"
            onClick={() => onMoveToCart(product)}
            className="flex h-34 min-w-0 flex-1 items-center justify-center gap-4 rounded-full border border-gold-trim/70 bg-store-plum px-7 text-chip font-semibold text-surface shadow-soft transition-transform duration-150 ease-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary active:scale-[.96] motion-reduce:transition-none"
          >
            <ShoppingCart strokeWidth={2} aria-hidden="true" className="size-14 shrink-0 text-gold-trim" />
            <span className="truncate">Add to cart</span>
          </button>
        ) : (
          <span className="flex h-34 min-w-0 flex-1 items-center justify-center rounded-full bg-danger/10 px-5 text-chip font-semibold text-danger">
            Out of stock
          </span>
        )}
        <button
          type="button"
          onClick={() => onRemove(product)}
          aria-label={`Remove ${product.title} from wishlist`}
          className="flex h-34 w-34 shrink-0 items-center justify-center rounded-full border border-gold-trim/50 bg-cream/70 text-store-plum-ink transition-colors hover:border-danger/50 hover:bg-danger/5 hover:text-danger focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary active:scale-[.96] motion-reduce:transition-none"
        >
          <Trash2 strokeWidth={1.8} aria-hidden="true" className="size-14 shrink-0" />
        </button>
      </div>
    </li>
  );
});

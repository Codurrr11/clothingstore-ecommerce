"use client";

import { Trash2 } from "lucide-react";
import Image from "@/components/shared/AppImage";
import Link from "next/link";
import { memo } from "react";
import { QuantityStepper } from "@/components/shared/QuantityStepper";
import { VerifiedBadge } from "@/components/shared/VerifiedBadge";
import { showAppAlert } from "@/lib/app-alert";
import { cn } from "@/lib/cn";
import { LOW_STOCK_THRESHOLD, MAX_CART_QUANTITY, ROUTES } from "@/lib/constants";
import { formatPrice } from "@/lib/format";
import type { CartLine } from "@/lib/cart-totals";
import { useCartStore } from "@/store/cart";

type CartItemRowProps = {
  line: CartLine;
};

export const CartItemRow = memo(function CartItemRow({ line: { product, quantity } }: CartItemRowProps) {
  const setQuantity = useCartStore(({ setQuantity }) => setQuantity);
  const removeItem = useCartStore(({ removeItem }) => removeItem);
  const isInStock = product.stock > 0;
  const [image] = product.images;
  const hasDiscount = product.mrp > product.price;

  async function confirmRemove() {
    if (await showAppAlert({ title: "Remove from cart?", text: product.title, confirmButtonText: "Remove", confirmRemoval: true })) {
      removeItem(product.id);
    }
  }

  return (
    <li className="animate-rise overflow-hidden rounded-card border border-gold-trim/35 bg-surface shadow-soft motion-reduce:animate-none">
      <div className="flex items-center gap-10 p-9">
        <Link
          href={ROUTES.product(product.slug)}
          tabIndex={-1}
          aria-hidden="true"
          className="relative aspect-[4/5] w-63 shrink-0 overflow-hidden rounded-field bg-mist"
        >
          <Image
            src={image.src}
            alt=""
            fill
            sizes="(min-width: 480px) 90px, 19vw"
            className={cn("object-cover object-top", !isInStock && "opacity-50 grayscale")}
          />
        </Link>
        <div className="min-w-0 flex-1">
          {product.fabric && <p className="flex items-center gap-3 text-micro font-medium text-ink-muted">
            <span>{product.fabric}</span>
            <VerifiedBadge className="size-10 shrink-0" />
          </p>}
          <h3 className="mt-2 text-label leading-snug font-semibold text-store-plum-ink wrap-anywhere">
            <Link href={ROUTES.product(product.slug)} className="hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
              {product.title}
            </Link>
          </h3>
          <p className="mt-6 flex flex-wrap items-baseline gap-x-5 gap-y-2">
            <span className="font-display text-title leading-none font-semibold text-maroon">{formatPrice(product.price)}</span>
            {hasDiscount && <del className="text-micro text-ink-muted">{formatPrice(product.mrp)}</del>}
            {product.discount > 0 && <span className="rounded-full bg-success/10 px-4 py-1 text-micro font-semibold text-success-ink">{product.discount}% off</span>}
          </p>
          {isInStock && product.stock <= LOW_STOCK_THRESHOLD && (
            <p className="mt-4 text-micro font-semibold text-coral">Only {product.stock} left in stock</p>
          )}
        </div>
      </div>
      <div className="flex min-h-[44px] items-center gap-7 border-t border-line bg-mist/65 px-9">
        {isInStock ? (
          <QuantityStepper
            value={quantity}
            max={Math.min(MAX_CART_QUANTITY, product.stock)}
            label={product.title}
            size="small"
            className="border border-gold-trim/45"
            incrementTone="maroon"
            onChange={(next) => next === 0 ? void confirmRemove() : setQuantity(product.id, next)}
          />
        ) : (
          <span className="rounded-full bg-danger/10 px-8 py-3 text-chip font-medium text-danger">Out of stock</span>
        )}
        <div className="ml-auto flex min-w-0 items-center gap-5">
          {isInStock && quantity > 1 && (
            <span aria-label="Item total" className="text-right text-caption font-semibold text-maroon tabular-nums">{formatPrice(product.price * quantity)}</span>
          )}
          <button
            type="button"
            onClick={confirmRemove}
            aria-label={`Remove ${product.title} from cart`}
            className="grid min-h-[44px] min-w-[44px] shrink-0 place-items-center rounded-full text-ink-muted transition-colors hover:bg-danger/10 hover:text-danger focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary"
          >
            <Trash2 strokeWidth={1.75} aria-hidden="true" className="size-16" />
          </button>
        </div>
      </div>
    </li>
  );
});

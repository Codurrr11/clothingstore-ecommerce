"use client";

import { ShoppingCart, Zap } from "lucide-react";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { toast } from "sonner";
import { QuantityStepper } from "@/components/shared/QuantityStepper";
import { Button } from "@/components/ui/Button";
import { useCartHydrated } from "@/hooks/useCartHydrated";
import { LOW_STOCK_THRESHOLD, MAX_CART_QUANTITY, ROUTES } from "@/lib/constants";
import { formatPrice } from "@/lib/format";
import { useCartStore } from "@/store/cart";
import type { Product } from "@/types/catalog";

type ProductActionsProps = {
  product: Product;
};

const BAR_CLASS =
  "fixed inset-x-0 bottom-0 z-40 mx-auto max-w-(--app-max-w) rounded-t-card border-t border-gold-trim/55 bg-grain-cream px-14 pt-8 pb-[calc(var(--du)*7+env(safe-area-inset-bottom))] shadow-bar";

const PURCHASE_BUTTON_CLASS = "h-[calc(var(--du)*27.6)]! border border-gold-trim shadow-soft";

export function ProductActions({ product }: ProductActionsProps) {
  const router = useRouter();
  const isHydrated = useCartHydrated();
  const storedInCart = useCartStore(({ quantities }) => quantities[product.id] ?? 0);
  const inCart = isHydrated ? storedInCart : 0;
  const setQuantity = useCartStore(({ setQuantity }) => setQuantity);
  const addItem = useCartStore(({ addItem }) => addItem);
  const [quantity, setPickedQuantity] = useState(1);
  const maxQuantity = Math.min(MAX_CART_QUANTITY, product.stock);
  const roomLeft = maxQuantity - inCart;
  const isLowStock = product.stock <= LOW_STOCK_THRESHOLD;
  const total = formatPrice(product.price * quantity);
  const originalTotal = formatPrice(product.mrp * quantity);
  const savings = product.mrp > product.price || product.discount > 0 ? (
    <div className="flex flex-wrap items-baseline justify-end gap-x-5 text-micro">
      {product.mrp > product.price && <del aria-label={`Original price ${originalTotal}`} className="text-ink-muted">{originalTotal}</del>}
      {product.discount > 0 && <span className="rounded-full bg-maroon/10 px-5 font-semibold text-maroon">{product.discount}% off</span>}
    </div>
  ) : null;

  function handleAddToCart() {
    const added = Math.min(quantity, roomLeft);
    if (added <= 0) {
      toast(
        isLowStock
          ? `All ${product.stock} pieces left are already in your cart`
          : `You already have the most we can offer of ${product.title}`,
        { id: product.id },
      );
      return;
    }
    addItem(product.id, maxQuantity, added);
    setPickedQuantity(1);
  }

  function handleBuyNow() {
    if (inCart < quantity) {
      setQuantity(product.id, Math.min(quantity, maxQuantity));
    }
    router.push(ROUTES.checkoutAddress);
  }

  if (product.stock === 0) {
    return (
      <div className={BAR_CLASS}>
        {product.price > 0 && (
          <div className="mb-4 flex flex-wrap items-baseline justify-center gap-x-6">
            <span className="font-display text-body font-semibold text-maroon">{total}</span>
            {savings}
          </div>
        )}
        <p className="text-center text-label font-medium text-danger">This saree is out of stock right now.</p>
        <Button href={ROUTES.categories} variant="dark" className="mt-10 w-full">
          Browse similar sarees
        </Button>
      </div>
    );
  }

  return (
    <div className={BAR_CLASS}>
      <div className="flex min-h-[36px] flex-wrap items-center justify-between gap-x-8 gap-y-4">
        <div className="flex shrink-0 items-center gap-6">
          <span className="font-display text-caption font-semibold">Quantity</span>
          <QuantityStepper
            value={quantity}
            min={1}
            max={maxQuantity}
            label={product.title}
            size="compact"
            className="border border-gold-trim bg-mist! shadow-soft"
            incrementTone="maroon"
            onChange={setPickedQuantity}
          />
        </div>
        <div aria-live="polite" className="ml-auto border-l border-gold-trim/70 pl-9">
          <p className="flex items-baseline justify-end gap-x-5 whitespace-nowrap">
            <span className="font-display text-caption font-semibold">Total</span>
            <span className="font-display text-body leading-none font-semibold text-maroon tabular-nums">{total}</span>
            <span className="text-micro text-ink-muted">{inCart > 0 ? `${inCart} in cart` : `${formatPrice(product.price)} each`}</span>
          </p>
          {savings}
        </div>
      </div>
      <div className="mt-5 grid min-h-[44px] grid-cols-2 items-center gap-8">
        <Button variant="dark" size="compact" onClick={handleAddToCart} className={PURCHASE_BUTTON_CLASS}>
          <ShoppingCart strokeWidth={2} aria-hidden="true" className="size-11 shrink-0" />
          Add to cart
        </Button>
        <Button size="compact" onClick={handleBuyNow} className={`bg-grain-maroon ${PURCHASE_BUTTON_CLASS}`}>
          <Zap strokeWidth={2} aria-hidden="true" className="size-11 shrink-0 fill-current" />
          Buy now
        </Button>
      </div>
    </div>
  );
}

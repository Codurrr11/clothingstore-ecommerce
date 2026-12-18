"use client";

import { keepPreviousData, useQuery } from "@tanstack/react-query";
import { Heart } from "lucide-react";
import { useCallback, useMemo } from "react";
import { toast } from "sonner";
import { useShallow } from "zustand/react/shallow";
import { DetailHeader } from "@/components/layout/DetailHeader";
import { EmptyState } from "@/components/shared/EmptyState";
import { ErrorState } from "@/components/shared/ErrorState";
import { Button } from "@/components/ui/Button";
import { Skeleton } from "@/components/ui/Skeleton";
import { useAddToCart } from "@/hooks/useAddToCart";
import { usePersistHydrated } from "@/hooks/usePersistHydrated";
import { MAX_CART_QUANTITY, ROUTES, UNDO_TOAST_MS } from "@/lib/constants";
import { showAppAlert } from "@/lib/app-alert";
import { getProductsByIds } from "@/services/products";
import { useCartStore } from "@/store/cart";
import { selectWishlistIds, useWishlistStore } from "@/store/wishlist";
import type { Product } from "@/types/catalog";
import { WishlistItem } from "./WishlistItem";

const SKELETON_KEYS = ["a", "b", "c", "d"];
const ABOVE_FOLD_COUNT = 2;

export function WishlistScreen() {
  const isHydrated = usePersistHydrated(useWishlistStore);
  const ids = useWishlistStore(useShallow(selectWishlistIds));
  const idsKey = ids.join(",");
  const remove = useWishlistStore(({ remove }) => remove);
  const restore = useWishlistStore(({ restore }) => restore);
  const addItem = useCartStore(({ addItem }) => addItem);
  const removeFromCart = useCartStore(({ removeItem }) => removeItem);
  const addToCart = useAddToCart();

  const query = useQuery({
    queryKey: ["wishlist-products", idsKey],
    queryFn: () => getProductsByIds(idsKey.split(",")),
    enabled: isHydrated && ids.length > 0,
    placeholderData: keepPreviousData,
  });

  const products = useMemo(() => {
    const byId = new Map((query.data ?? []).map((product) => [product.id, product]));
    return ids.map((id) => byId.get(id)).filter((product): product is Product => Boolean(product));
  }, [ids, query.data]);
  const inStock = products.filter(({ stock }) => stock > 0);

  const handleMoveToCart = useCallback(
    (product: Product) => {
      addToCart(product);
      remove(product.id);
    },
    [addToCart, remove],
  );

  const handleRemove = useCallback(async (product: Product) => {
    const confirmed = await showAppAlert({
      title: "Remove from wishlist?",
      text: product.title,
      confirmButtonText: "Remove",
      confirmRemoval: true,
    });
    if (!confirmed) return;

    remove(product.id);
    toast("Removed from wishlist", {
      duration: UNDO_TOAST_MS,
      action: {
        label: "Undo",
        onClick: () => restore([product.id]),
      },
    });
  }, [remove, restore]);

  function handleMoveAll() {
    inStock.forEach(({ id, stock }) => {
      addItem(id, Math.min(MAX_CART_QUANTITY, stock));
      remove(id);
    });
    const movedIds = inStock.map(({ id }) => id);
    toast(`${movedIds.length} ${movedIds.length === 1 ? "saree" : "sarees"} moved to cart`, {
      duration: UNDO_TOAST_MS,
      action: {
        label: "Undo",
        onClick: () => {
          movedIds.forEach(removeFromCart);
          restore(movedIds);
        },
      },
    });
  }

  function renderContent() {
    if (!isHydrated || (ids.length > 0 && query.isPending)) {
      return (
        <div aria-busy="true" aria-label="Loading wishlist" className="grid grid-cols-2 gap-x-12 gap-y-18">
          {SKELETON_KEYS.map((key) => (
            <div key={key}>
              <Skeleton className="h-186 rounded-card" />
              <Skeleton className="mt-8 h-8 w-1/2 rounded-full" />
              <Skeleton className="mt-5 h-11 w-4/5 rounded-full" />
              <Skeleton className="mt-8 h-36 rounded-full" />
            </div>
          ))}
        </div>
      );
    }
    if (ids.length === 0) {
      return (
        <EmptyState
          icon={Heart}
          title="Your wishlist is empty"
          message="Tap the heart on any saree to save it here for later."
        >
          <Button href={ROUTES.home}>Explore sarees</Button>
        </EmptyState>
      );
    }
    if (query.isError && products.length === 0) {
      return <ErrorState onRetry={query.refetch} />;
    }
    return (
      <ul className="grid grid-cols-2 gap-x-12 gap-y-18">
        {products.map((product, index) => (
          <WishlistItem
            key={product.id}
            product={product}
            isAboveFold={index < ABOVE_FOLD_COUNT}
            onMoveToCart={handleMoveToCart}
            onRemove={handleRemove}
          />
        ))}
      </ul>
    );
  }

  return (
    <main className="min-h-dvh pb-[calc(var(--du)*24+env(safe-area-inset-bottom))]">
      <DetailHeader title="Wishlist" fallbackHref={ROUTES.account} compact />
      {inStock.length > 1 && (
        <div className="mt-14 flex justify-end px-14">
          <button
            type="button"
            onClick={handleMoveAll}
            className="relative shrink-0 rounded-full bg-accent px-12 py-7 text-chip font-semibold transition-transform duration-150 ease-brand after:absolute after:-inset-y-6 after:inset-x-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary active:scale-[.95] motion-reduce:transition-none"
          >
            Move all to cart
          </button>
        </div>
      )}
      <div className="mt-16 px-14">{renderContent()}</div>
    </main>
  );
}

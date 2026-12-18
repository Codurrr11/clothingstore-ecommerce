"use client";

import { ShoppingBag } from "lucide-react";
import { useRouter } from "next/navigation";
import { EmptyState } from "@/components/shared/EmptyState";
import { ErrorState } from "@/components/shared/ErrorState";
import { Button } from "@/components/ui/Button";
import { useCartLines } from "@/hooks/useCartLines";
import { showAppAlert } from "@/lib/app-alert";
import { ROUTES } from "@/lib/constants";
import { useCartStore } from "@/store/cart";
import { CartCheckoutBar } from "./CartCheckoutBar";
import { CartItemRow } from "./CartItemRow";
import { CartSkeleton } from "./CartSkeleton";
import { CartSummary } from "./CartSummary";

export function CartScreen() {
  const router = useRouter();
  const clear = useCartStore(({ clear }) => clear);
  const { lines, totals, isLoading, isEmpty, isError, refetch } = useCartLines();
  const hasItems = !isEmpty && !isLoading && !isError && lines.length > 0;

  async function confirmClear() {
    if (await showAppAlert({ title: "Clear your cart?", text: "All items will be removed from your cart.", confirmButtonText: "Clear cart", confirmRemoval: true })) clear();
  }

  function renderContent() {
    if (isLoading) {
      return <CartSkeleton />;
    }
    if (isEmpty || (!isError && lines.length === 0)) {
      return (
        <EmptyState
          icon={ShoppingBag}
          title="Your cart is empty"
          message="Find a saree you love and it will wait for you here."
        >
          <Button href={ROUTES.home}>Start shopping</Button>
        </EmptyState>
      );
    }
    if (isError) {
      return <ErrorState onRetry={refetch} />;
    }
    return (
      <>
        <ul className="flex flex-col gap-10">
          {lines.map((line) => (
            <CartItemRow key={line.product.id} line={line} />
          ))}
        </ul>
        <CartSummary totals={totals} />
        <CartCheckoutBar
          total={totals.total}
          isDisabled={totals.itemCount === 0}
          onCheckout={() => router.push(ROUTES.checkoutAddress)}
        />
      </>
    );
  }

  return (
    <main className={hasItems ? "pb-80" : undefined}>
      <header className="sticky-app-header flex items-center justify-between gap-8 bg-store-plum px-14 pt-[calc(var(--du)*9+env(safe-area-inset-top))] pb-9 text-surface">
        <div>
          <h1 className="font-display text-title">My Cart</h1>
          <p className="mt-2 text-chip text-surface/75">
            {hasItems
              ? `${totals.itemCount} ${totals.itemCount === 1 ? "saree" : "sarees"} ready to checkout`
              : "Your picks, all in one place"}
          </p>
        </div>
        {hasItems && (
          <button
            type="button"
            onClick={confirmClear}
            className="relative shrink-0 rounded-full border border-surface/20 px-8 py-5 text-chip font-medium text-surface hover:bg-surface/10 focus-visible:outline-2 focus-visible:outline-surface"
          >
            Clear all
          </button>
        )}
      </header>
      <div className="mt-16 px-14">{renderContent()}</div>
    </main>
  );
}

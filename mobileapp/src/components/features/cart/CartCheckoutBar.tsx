import { Button } from "@/components/ui/Button";
import { formatPrice } from "@/lib/format";

type CartCheckoutBarProps = {
  total: number;
  isDisabled: boolean;
  onCheckout: () => void;
};

/** Sits just above the bottom nav so the total and CTA stay in reach while scrolling. */
export function CartCheckoutBar({ total, isDisabled, onCheckout }: CartCheckoutBarProps) {
  return (
    <div className="fixed bottom-[calc(max(calc(var(--du)*16),env(safe-area-inset-bottom))+var(--du)*66)] left-1/2 z-30 w-[calc(min(100vw,var(--app-max-w))-var(--du)*32)] -translate-x-1/2">
      <div className="flex items-center justify-between gap-10 rounded-full border border-line bg-surface/90 py-4 pr-5 pl-16 shadow-float backdrop-blur-md">
        <div>
          <p className="text-micro text-ink-muted">Total</p>
          <p className="font-display text-display-sm leading-none">{formatPrice(total)}</p>
        </div>
        <Button onClick={onCheckout} isDisabled={isDisabled} className="h-[max(44px,calc(var(--du)*36))] px-20 text-label">
          Checkout
        </Button>
      </div>
    </div>
  );
}

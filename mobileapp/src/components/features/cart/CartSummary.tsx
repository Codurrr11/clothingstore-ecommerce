import { Truck } from "lucide-react";
import type { CartTotals } from "@/lib/cart-totals";
import { formatPrice } from "@/lib/format";

type CartSummaryProps = {
  totals: CartTotals;
};

export function CartSummary({ totals }: CartSummaryProps) {

  return (
    <section aria-labelledby="summary" className="mt-18">
      {totals.itemCount > 0 && totals.delivery === 0 && (
        <p className="flex items-center gap-8 rounded-card border border-success/25 bg-success/5 p-8 text-caption font-semibold text-success-ink">
          <span className="grid size-25 shrink-0 place-items-center rounded-full bg-success/10">
            <Truck strokeWidth={1.75} aria-hidden="true" className="size-14" />
          </span>
          Free delivery on this order
        </p>
      )}

      <h2 id="summary" className="mt-18 text-title font-medium">
        Order Summary
      </h2>
      <dl className="mt-8 flex flex-col gap-8 rounded-card border border-line bg-surface p-12 text-label shadow-soft">
        <div className="flex justify-between">
          <dt className="text-ink-muted">Price ({totals.itemCount} {totals.itemCount === 1 ? "item" : "items"})</dt>
          <dd>{formatPrice(totals.mrpTotal)}</dd>
        </div>
        <div className="flex justify-between">
          <dt className="text-ink-muted">Discount</dt>
          <dd className="text-success">−{formatPrice(totals.mrpTotal - totals.subtotal)}</dd>
        </div>
        <div className="flex justify-between">
          <dt className="text-ink-muted">Delivery</dt>
          <dd className={totals.delivery === 0 ? "font-medium text-success" : undefined}>
            {totals.delivery === 0 ? "Free" : formatPrice(totals.delivery)}
          </dd>
        </div>
        <div className="flex justify-between">
          <dt className="text-ink-muted">GST</dt>
          <dd>{formatPrice(totals.tax)}</dd>
        </div>
        <div className="flex justify-between border-t border-dashed border-line pt-8 text-body font-semibold">
          <dt>Total</dt>
          <dd>{formatPrice(totals.total)}</dd>
        </div>
      </dl>
      {totals.savings > 0 && (
        <p className="mt-8 rounded-full bg-success/10 py-6 text-center text-chip font-medium text-success">
          You save {formatPrice(totals.savings)} on this order
        </p>
      )}
    </section>
  );
}

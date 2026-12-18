import { ChevronRight, MapPin, Phone } from "lucide-react";
import Image from "@/components/shared/AppImage";
import Link from "next/link";
import { ROUTES } from "@/lib/constants";
import { formatPrice } from "@/lib/format";
import type { Order } from "@/types/catalog";

type OrderItemsSummaryProps = {
  order: Order;
};

const CARD_CLASS = "rounded-card border border-line bg-surface";

/** Items, bill and delivery address for one order, as a stack of cards under the tracker. */
export function OrderItemsSummary({ order }: OrderItemsSummaryProps) {
  const { items, address, total, coupon } = order;
  const itemCount = items.reduce((sum, { quantity }) => sum + quantity, 0);
  const subtotal = order.subtotal ?? items.reduce((sum, { price, quantity }) => sum + price * quantity, 0);
  const couponDiscount = coupon?.discount ?? 0;
  const delivery = order.delivery ?? 0;

  return (
    <div className="mt-18 flex flex-col gap-12">
      <section aria-labelledby="order-items">
        <div className="flex items-baseline justify-between">
          <h2 id="order-items" className="text-title font-medium">
            Items in this order
          </h2>
          <span className="text-chip text-ink-muted">
            {itemCount} {itemCount === 1 ? "saree" : "sarees"}
          </span>
        </div>
        <ul className={`mt-8 divide-y divide-line ${CARD_CLASS}`}>
          {items.map(({ id, productId, slug, title, fabric, image, price, quantity }, index) => (
            <li key={id ?? `${productId}-${index}`}>
              <Link
                href={slug ? ROUTES.product(slug) : ROUTES.categories}
                className="group flex items-center gap-12 p-10 transition-colors duration-150 hover:bg-mist focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary"
              >
                <span className="relative h-72 w-58 shrink-0 overflow-hidden rounded-field bg-mist">
                  <Image src={image.src} alt="" fill sizes="232px" className="object-cover object-top" />
                </span>
                <span className="min-w-0 flex-1">
                  <span className="block text-micro font-medium tracking-wide text-indigo uppercase">{fabric}</span>
                  <span className="mt-2 line-clamp-2 block text-label font-medium">{title}</span>
                  <span className="mt-4 flex items-center gap-6 text-chip text-ink-muted">
                    <span className="rounded-full bg-mist px-7 py-2 font-semibold text-ink">Qty {quantity}</span>
                    {formatPrice(price)} each
                  </span>
                </span>
                <span className="flex shrink-0 flex-col items-end gap-6">
                  <span className="text-body font-semibold text-price">{formatPrice(price * quantity)}</span>
                  <ChevronRight
                    strokeWidth={1.75}
                    aria-hidden="true"
                    className="size-15 text-ink-muted transition-transform duration-150 group-hover:translate-x-2 motion-reduce:transition-none"
                  />
                </span>
              </Link>
            </li>
          ))}
        </ul>
      </section>

      <section aria-labelledby="order-bill" className={`p-12 ${CARD_CLASS}`}>
        <h2 id="order-bill" className="text-label font-semibold">
          Bill details
        </h2>
        <dl className="mt-8 flex flex-col gap-6 text-label">
          <div className="flex justify-between">
            <dt className="text-ink-muted">Item total</dt>
            <dd>{formatPrice(subtotal)}</dd>
          </div>
          <div className="flex justify-between">
            <dt className="text-ink-muted">Delivery</dt>
            <dd className={delivery === 0 ? "font-medium text-success" : undefined}>
              {delivery === 0 ? "Free" : formatPrice(delivery)}
            </dd>
          </div>
          {Boolean(order.tax) && (
            <div className="flex justify-between"><dt className="text-ink-muted">GST</dt><dd>{formatPrice(order.tax ?? 0)}</dd></div>
          )}
          {coupon && (
            <div className="flex justify-between">
              <dt className="text-ink-muted">Coupon ({coupon.code})</dt>
              <dd className="text-success">−{formatPrice(couponDiscount)}</dd>
            </div>
          )}
          <div className="mt-2 flex justify-between border-t border-dashed border-line pt-8 text-body font-semibold">
            <dt>Order total</dt>
            <dd>{formatPrice(total)}</dd>
          </div>
          {(order.walletPaidInPaise ?? 0) > 0 && (
            <div className="flex justify-between text-success-ink"><dt>Paid from RK Wallet</dt><dd>{formatPrice((order.walletPaidInPaise ?? 0) / 100)}</dd></div>
          )}
          {(order.codDueInPaise ?? 0) > 0 && (
            <div className="flex justify-between font-semibold"><dt>Due on delivery</dt><dd>{formatPrice((order.codDueInPaise ?? 0) / 100)}</dd></div>
          )}
        </dl>
      </section>

      <section aria-labelledby="order-address" className={`flex gap-10 p-12 ${CARD_CLASS}`}>
        <span className="flex size-36 shrink-0 items-center justify-center rounded-field bg-accent">
          <MapPin strokeWidth={1.75} aria-hidden="true" className="size-17" />
        </span>
        <div className="min-w-0">
          <h2 id="order-address" className="text-label font-semibold">
            Delivering to {address.fullName}
          </h2>
          <p className="mt-2 text-caption leading-snug text-ink-muted">
            {address.line1}, {address.city}, {address.state} {address.pincode}
          </p>
          <p className="mt-4 flex items-center gap-4 text-chip font-medium">
            <Phone strokeWidth={1.75} aria-hidden="true" className="size-12" />
            +91 {address.phone}
          </p>
        </div>
      </section>
    </div>
  );
}

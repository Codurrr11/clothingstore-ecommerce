import { RotateCcw, ShieldCheck, Truck } from "lucide-react";
import Image from "@/components/shared/AppImage";
import { formatPrice } from "@/lib/format";
import type { Product } from "@/types/catalog";

export function RetailProductDetails({ retail }: { retail: NonNullable<Product["retail"]> }) {
  return (
    <>
      {retail.relatedProducts.length > 0 && <section aria-labelledby="related-sarees" className="mt-18">
        <div className="flex flex-wrap items-baseline justify-between gap-5">
          <h2 id="related-sarees" className="text-title font-medium">More Sarees to Explore</h2>
          <a href={retail.collectionUrl} className="text-caption font-semibold text-maroon underline underline-offset-4">View all</a>
        </div>
        <ul className="mt-8 flex snap-x gap-10 overflow-x-auto pb-5">
          {retail.relatedProducts.map(({ slug, title, image, price, mrp }) => (
            <li key={slug} className="w-132 shrink-0 snap-start">
              <a href={new URL(slug, retail.url).href} className="block overflow-hidden rounded-card border border-line bg-surface focus-visible:outline-2 focus-visible:-outline-offset-2">
                <div className="relative aspect-[4/5] bg-mist">
                  <Image src={image.src} alt="" fill sizes="(min-width: 480px) 188px, 39vw" className="object-cover object-top" />
                </div>
                <div className="p-8">
                  <h3 className="line-clamp-2 text-caption font-semibold">{title}</h3>
                  <p className="mt-4 flex flex-wrap items-baseline gap-5 text-caption">
                    <span className="font-semibold text-price">{formatPrice(price)}</span>
                    <del className="text-micro text-ink-muted">{formatPrice(mrp)}</del>
                  </p>
                </div>
              </a>
            </li>
          ))}
        </ul>
      </section>}
    </>
  );
}

export function RetailProductBenefits({ retailUrl }: { retailUrl: string }) {
  return (
    <a
      href={new URL("/policies#shipping", retailUrl).href}
      aria-label="Retail policies for free shipping, secure payment and 7-day returns"
      className="mt-10 grid grid-cols-3 gap-4 rounded-card border border-line bg-surface p-8 text-center text-micro font-semibold"
    >
      <span className="grid justify-items-center gap-3"><Truck aria-hidden="true" className="size-15 text-maroon" />Free shipping</span>
      <span className="grid justify-items-center gap-3"><ShieldCheck aria-hidden="true" className="size-15 text-maroon" />Secure payment</span>
      <span className="grid justify-items-center gap-3"><RotateCcw aria-hidden="true" className="size-15 text-maroon" />7-day returns</span>
    </a>
  );
}

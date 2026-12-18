import { ArrowRight, ChevronDown, Shirt, Truck, Waypoints } from "lucide-react";
import type { Product } from "@/types/catalog";

const SHIPPING_DETAILS = [
  { title: "Dispatch", text: "Orders are sent within 24 working hours of confirmation. Pre-orders ship once the saree is back in stock." },
  { title: "Complimentary Fall & Piku", text: "The retail store includes fall and piku stitching. To skip finishing, use the Notes for the atelier field at retail checkout. Finishing does not affect return or exchange eligibility." },
  { title: "Delivery", text: "Delivery across India usually takes 3–5 business days after dispatch, depending on your location. The store shares tracking once your order ships." },
];

const DISCLOSURE_CLASS = "group flex cursor-pointer list-none items-center justify-between gap-8 py-10 text-label font-semibold [&::-webkit-details-marker]:hidden";
const CHEVRON_CLASS = "size-14 shrink-0 text-maroon group-open:rotate-180";

export function ProductGuide({ specifications }: { specifications: Product["specifications"] }) {
  return (
    <>
      <section aria-labelledby="shipping-returns" className="mt-14 overflow-hidden rounded-card border border-line bg-surface">
        <div className="border-b border-accent bg-grain-maroon p-12 text-surface">
          <h2 id="shipping-returns" className="flex items-center gap-8 font-display text-display-sm">
            <Truck aria-hidden="true" className="size-17 shrink-0 text-accent" />
            Shipping &amp; Returns
          </h2>
          <p className="mt-6 text-caption">Clothing Store Retail offers free shipping in India. Sarees are checked and packed at the Kota store before dispatch.</p>
        </div>
        <div className="px-12 pb-12">
          <div className="divide-y divide-line">
            {SHIPPING_DETAILS.map(({ title, text }) => (
              <details key={title} open={title === "Dispatch"}>
                <summary className={DISCLOSURE_CLASS}>
                  {title}
                  <ChevronDown aria-hidden="true" className={CHEVRON_CLASS} />
                </summary>
                <p className="pb-10 text-caption text-ink-muted">{text}</p>
              </details>
            ))}
          </div>
          <a href="https://clothingstore.in/policies#shipping" className="mt-4 inline-flex items-center gap-6 rounded-full border border-line bg-mist px-10 py-7 text-caption font-semibold text-maroon">
            Read full retail policy
            <ArrowRight aria-hidden="true" className="size-12" />
          </a>
        </div>
      </section>
      <div className="mt-10 divide-y divide-line rounded-card border border-line bg-surface px-12">
        <details>
          <summary className={DISCLOSURE_CLASS}>
            <span className="flex items-center gap-7"><Shirt aria-hidden="true" className="size-14 text-maroon" />Care instructions</span>
            <ChevronDown aria-hidden="true" className={CHEVRON_CLASS} />
          </summary>
          <p className="pb-10 text-caption text-ink-muted">{specifications?.careInstructions ?? specifications?.care ?? "Care details are pending for this saree."}</p>
        </details>
        <details>
          <summary className={DISCLOSURE_CLASS}>
            <span className="flex items-center gap-7"><Waypoints aria-hidden="true" className="size-14 text-maroon" />Craft &amp; heritage</span>
            <ChevronDown aria-hidden="true" className={CHEVRON_CLASS} />
          </summary>
          <p className="pb-10 text-caption text-ink-muted">{specifications?.heritage ?? "Craft details are pending for this saree."}</p>
        </details>
      </div>
    </>
  );
}

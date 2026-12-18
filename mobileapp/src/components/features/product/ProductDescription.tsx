import type { Product } from "@/types/catalog";

export function ProductDescription({ product }: { product: Product }) {
  const { specifications } = product;
  const details = [
    ["Fabric", product.fabric],
    ["Design", specifications?.weave],
    ["Colour", product.colors.join(", ")],
    ["Length", specifications?.length],
    ["Care", specifications?.care],
  ].filter(([, value]) => Boolean(value));
  return (
    <section aria-labelledby="description" className="mt-18 overflow-hidden rounded-panel border border-line bg-surface shadow-soft">
      <div className="p-14">
        <h2 id="description" className="font-display text-display-md text-maroon-deep">Product details</h2>
        <p className="mt-8 text-label leading-relaxed whitespace-pre-line text-ink-muted">{product.description}</p>
      </div>
      <div className="border-t border-line bg-mist/45 px-14 pt-11 pb-5">
        <h3 className="text-chip font-semibold tracking-[.1em] text-maroon uppercase">Saree Details</h3>
        <dl className="mt-3 divide-y divide-line">
          {details.map(([label, value]) => (
            <div key={label} className="grid grid-cols-[minmax(0,1fr)_minmax(0,2fr)] items-baseline gap-8 py-7 text-caption">
              <dt className="text-ink-muted">{label}</dt>
              <dd className="font-semibold break-words text-ink">{value}</dd>
            </div>
          ))}
        </dl>
      </div>
    </section>
  );
}

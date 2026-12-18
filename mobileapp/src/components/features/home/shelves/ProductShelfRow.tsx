import { ProductCard } from "@/components/shared/ProductCard";
import type { Product } from "@/types/catalog";

type ProductShelfRowProps = {
  labelledBy: string;
  products: Product[];
};

/** A swipeable row of product cards that snaps card by card. */
export function ProductShelfRow({ labelledBy, products }: ProductShelfRowProps) {
  return (
    <ul
      aria-labelledby={labelledBy}
      className="no-scrollbar mt-12 flex snap-x snap-mandatory scroll-px-14 gap-12 overflow-x-auto px-14 pb-4"
    >
      {products.map((product) => (
        <li key={product.id} className="w-146 shrink-0 snap-start">
          <ProductCard product={product} variant="shelf" isAboveFold={false} />
        </li>
      ))}
    </ul>
  );
}

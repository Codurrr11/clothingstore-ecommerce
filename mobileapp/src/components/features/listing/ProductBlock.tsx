import { memo } from "react";
import { ProductCard } from "@/components/shared/ProductCard";
import type { Product } from "@/types/catalog";

type ProductBlockProps = {
  products: Product[];
  isFirstBlock: boolean;
};

/**
 * Four staggered cards. Both columns add up to the same height, so every block
 * is the same height, which is what makes the feed cheap to virtualize.
 */
export const ProductBlock = memo(function ProductBlock({ products, isFirstBlock }: ProductBlockProps) {
  const [topLeft, topRight, bottomLeft, bottomRight] = products;

  return (
    <div className="grid grid-cols-2 gap-x-12">
      <div className="flex flex-col gap-14">
        <ProductCard product={topLeft} variant="short" isAboveFold={isFirstBlock} />
        {bottomLeft && <ProductCard product={bottomLeft} variant="tall" isAboveFold={false} />}
      </div>
      <div className="flex flex-col gap-14">
        {topRight && <ProductCard product={topRight} variant="tall" isAboveFold={isFirstBlock} />}
        {bottomRight && <ProductCard product={bottomRight} variant="short" isAboveFold={false} />}
      </div>
    </div>
  );
});

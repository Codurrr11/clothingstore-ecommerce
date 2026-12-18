"use client";

import { useWindowVirtualizer } from "@tanstack/react-virtual";
import { useCallback, useMemo, useState } from "react";
import { useDesignUnit } from "@/hooks/useDesignUnit";
import type { Product } from "@/types/catalog";
import { ProductBlock } from "./ProductBlock";

const CARDS_PER_BLOCK = 4;
/** Short card (174) + tall card (258) + the gap between them and the gap to the next block (14 each). */
const BLOCK_DESIGN_HEIGHT = 460;
const OVERSCAN_BLOCKS = 2;

type VirtualProductGridProps = {
  products: Product[];
};

export function VirtualProductGrid({ products }: VirtualProductGridProps) {
  const designUnit = useDesignUnit();
  const [listTop, setListTop] = useState(0);
  const blockHeight = BLOCK_DESIGN_HEIGHT * designUnit;

  const blocks = useMemo(
    () =>
      Array.from({ length: Math.ceil(products.length / CARDS_PER_BLOCK) }, (_, index) =>
        products.slice(index * CARDS_PER_BLOCK, (index + 1) * CARDS_PER_BLOCK),
      ),
    [products],
  );

  const virtualizer = useWindowVirtualizer({
    count: blocks.length,
    estimateSize: () => blockHeight,
    overscan: OVERSCAN_BLOCKS,
    scrollMargin: listTop,
  });

  // Re-measure whenever the page grows, because sections above the grid can stream in after it mounts.
  const measureList = useCallback((node: HTMLDivElement | null) => {
    if (!node) {
      return;
    }
    const measure = () => setListTop(node.getBoundingClientRect().top + window.scrollY);
    measure();
    const observer = new ResizeObserver(measure);
    observer.observe(document.body);
    return () => observer.disconnect();
  }, []);

  return (
    <div ref={measureList} className="relative" style={{ height: virtualizer.getTotalSize() }}>
      {virtualizer.getVirtualItems().map(({ index, start }) => (
        <div
          key={index}
          className="absolute inset-x-0 top-0"
          style={{ transform: `translateY(${start - listTop}px)` }}
        >
          <ProductBlock products={blocks[index]} isFirstBlock={index === 0} />
        </div>
      ))}
    </div>
  );
}

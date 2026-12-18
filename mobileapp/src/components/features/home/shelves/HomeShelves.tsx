import { Skeleton } from "@/components/ui/Skeleton";
import { cn } from "@/lib/cn";
import type { HomeShelf } from "@/types/catalog";
import { InstagramShelfRow } from "./InstagramShelfRow";
import { ProductShelfRow } from "./ProductShelfRow";
import { ShelfHeader } from "./ShelfHeader";

type HomeShelvesProps = {
  shelves: HomeShelf[];
};

/** Curated rows on alternating bands so each collection reads as its own section. */
export function HomeShelves({ shelves }: HomeShelvesProps) {
  return (
    <div className="mt-20 flex flex-col">
      {shelves.map(({ id, title, subtitle, href, layout, products }, index) => {
        const headingId = `shelf-${id}`;
        return (
          <section
            key={id}
            aria-labelledby={headingId}
            className={cn("py-18", layout === "instagram" ? "bg-grain-wash" : index % 2 === 1 && "bg-grain-cream")}
          >
            <ShelfHeader
              headingId={headingId}
              title={title}
              subtitle={subtitle}
              href={href}
            />
            {layout === "instagram" ? (
              <InstagramShelfRow labelledBy={headingId} products={products} />
            ) : (
              <ProductShelfRow labelledBy={headingId} products={products} />
            )}
          </section>
        );
      })}
    </div>
  );
}

const CARD_KEYS = ["a", "b", "c"];

export function HomeShelvesSkeleton() {
  return (
    <div aria-busy="true" aria-label="Loading collections" className="mt-20 py-18">
      <div className="flex items-end justify-between px-14">
        <div>
          <Skeleton className="h-16 w-170 rounded-full" />
          <Skeleton className="mt-6 h-10 w-120 rounded-full" />
        </div>
        <Skeleton className="h-28 w-84 rounded-full" />
      </div>
      <div className="mt-12 flex gap-12 overflow-hidden px-14">
        {CARD_KEYS.map((key) => (
          <div key={key} className="w-146 shrink-0">
            <Skeleton className="h-186 rounded-card" />
            <Skeleton className="mt-8 h-8 w-1/2 rounded-full" />
            <Skeleton className="mt-5 h-11 w-4/5 rounded-full" />
          </div>
        ))}
      </div>
    </div>
  );
}

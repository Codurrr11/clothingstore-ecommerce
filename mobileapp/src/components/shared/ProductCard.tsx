import { Star } from "lucide-react";
import Image from "@/components/shared/AppImage";
import Link from "next/link";
import { memo } from "react";
import { cn } from "@/lib/cn";
import { ROUTES } from "@/lib/constants";
import { formatPrice, formatRating } from "@/lib/format";
import type { Product } from "@/types/catalog";
import { AddToCartButton } from "./AddToCartButton";
import { VerifiedBadge } from "./VerifiedBadge";
import { WishlistButton } from "./WishlistButton";

export type ProductCardVariant = "short" | "tall" | "shelf";

const IMAGE_HEIGHT: Record<ProductCardVariant, string> = { short: "h-124", tall: "h-208", shelf: "h-186" };

type ProductCardProps = {
  product: Product;
  variant: ProductCardVariant;
  isAboveFold: boolean;
};

export const ProductCard = memo(function ProductCard({ product, variant, isAboveFold }: ProductCardProps) {
  const [image] = product.images;

  return (
    <article className="relative">
      <Link
        href={ROUTES.product(product.slug)}
        className="group block rounded-card bg-surface shadow-collection-card focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-collection-focus"
      >
        <div
          className={cn(
            "relative overflow-hidden rounded-t-card bg-mist",
            IMAGE_HEIGHT[variant],
          )}
        >
          <Image
            src={image.src}
            alt={product.title}
            fill
            preload={isAboveFold}
            placeholder={image.blurDataUrl ? "blur" : "empty"}
            blurDataURL={image.blurDataUrl}
            sizes="(min-width: 480px) 210px, 44vw"
            className="object-cover object-top motion-safe:transition-transform motion-safe:duration-300 motion-safe:ease-brand motion-safe:group-hover:scale-[1.025]"
          />
          <span className="absolute right-7 bottom-7 rounded-full border border-gold-trim/60 bg-surface px-8 py-4 text-caption leading-none font-bold text-store-plum-ink tabular-nums shadow-soft">
            {formatPrice(product.price)}
          </span>
        </div>
        <div className="h-50 rounded-b-card border-x border-b border-gold-trim/35 bg-linear-to-b from-surface to-collection-cream/35 px-7 pt-5">
          <div className="flex h-13 min-w-0 items-center justify-between gap-4">
            <p className={cn(
              "flex min-w-0 items-center gap-3 text-micro leading-none font-semibold text-collection-label",
              product.fabric && "rounded-full bg-collection-cream py-1 pr-5 pl-3 ring-1 ring-gold-trim/30 ring-inset",
            )}>
              <VerifiedBadge className="size-10" />
              {product.fabric && <span className="truncate">{product.fabric}</span>}
            </p>
            {product.rating > 0 && (
              <span className="flex shrink-0 items-center gap-2 text-micro leading-none text-ink-muted tabular-nums">
                <Star aria-hidden="true" className="size-10 fill-star text-star" />
                {formatRating(product.rating)}
              </span>
            )}
          </div>
          <h3 className="mt-2 line-clamp-2 text-chip leading-[1.2] font-semibold wrap-anywhere text-store-plum-ink" title={product.title}>
            {product.title}
          </h3>
        </div>
      </Link>
      <div className={cn("pointer-events-none absolute inset-x-0 top-0", IMAGE_HEIGHT[variant])}>
        <WishlistButton productId={product.id} productTitle={product.title} className="pointer-events-auto absolute top-7 right-7 border border-line" />
        <AddToCartButton product={product} className="pointer-events-auto absolute bottom-7 left-7 border border-gold-trim/45 hover:brightness-110" />
      </div>
    </article>
  );
});

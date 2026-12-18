import { Heart } from "lucide-react";
import Image from "@/components/shared/AppImage";
import Link from "next/link";
import { InstagramMark } from "@/components/shared/InstagramMark";
import { INSTAGRAM_HANDLE, ROUTES } from "@/lib/constants";
import { formatPrice } from "@/lib/format";
import type { Product } from "@/types/catalog";

type InstagramShelfRowProps = {
  labelledBy: string;
  products: Product[];
};

/** Feed-style tiles: full-bleed photo, shop handle and price, each opening the saree. */
export function InstagramShelfRow({ labelledBy, products }: InstagramShelfRowProps) {
  return (
    <ul
      aria-labelledby={labelledBy}
      className="no-scrollbar mt-12 flex snap-x snap-mandatory scroll-px-14 gap-10 overflow-x-auto px-14 pb-4"
    >
      {products.map((product) => (
        <li key={product.id} className="w-132 shrink-0 snap-start">
          <Link
            href={ROUTES.product(product.slug)}
            className="group relative block h-176 overflow-hidden rounded-card bg-mist focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
          >
            <Image
              src={product.images[0].src}
              alt={product.title}
              fill
              sizes="(min-width: 480px) 190px, 40vw"
              className="object-cover object-top transition-transform duration-300 ease-brand group-hover:scale-105 motion-reduce:transition-none"
            />
            <span className="absolute inset-0 bg-linear-to-t from-ink/75 via-ink/10 to-transparent" />
            <span className="absolute top-8 right-8 flex size-26 items-center justify-center rounded-full bg-surface/25 text-surface backdrop-blur-md">
              <InstagramMark className="size-14" />
            </span>
            <span className="absolute inset-x-8 bottom-8 text-surface">
              <span className="flex items-center gap-4 text-micro font-semibold">
                <span className="flex size-18 items-center justify-center rounded-full bg-linear-to-tr from-warning via-coral to-confetti text-surface ring-1 ring-surface/60">
                  <InstagramMark className="size-11" />
                </span>
                {INSTAGRAM_HANDLE}
              </span>
              <span className="mt-4 flex items-center justify-between gap-6">
                <span className="truncate text-chip font-medium">{product.title}</span>
                <span className="flex shrink-0 items-center gap-2 text-micro">
                  <Heart strokeWidth={2} aria-hidden="true" className="size-10 fill-current" />
                  {product.reviewCount}
                </span>
              </span>
              <span className="mt-2 block text-chip font-semibold text-accent">{formatPrice(product.price)}</span>
            </span>
          </Link>
        </li>
      ))}
    </ul>
  );
}

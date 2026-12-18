import Image from "@/components/shared/AppImage";
import Link from "next/link";
import { memo } from "react";
import { ROUTES } from "@/lib/constants";
import { formatPrice } from "@/lib/format";
import type { Product } from "@/types/catalog";

type ProductMiniCardProps = {
  product: Product;
};

export const ProductMiniCard = memo(function ProductMiniCard({ product }: ProductMiniCardProps) {
  return (
    <li className="w-110 shrink-0">
      <Link
        href={ROUTES.product(product.slug)}
        className="block rounded-card focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
      >
        <div className="relative h-130 overflow-hidden rounded-card bg-mist">
          <Image src={product.images[0].src} alt={product.title} fill sizes="440px" className="object-cover object-top" />
          <span className="absolute right-6 bottom-6 rounded-full bg-accent px-7 py-3 text-micro font-semibold">
            {formatPrice(product.price)}
          </span>
        </div>
        <p className="mt-5 truncate text-chip font-medium">{product.title}</p>
      </Link>
    </li>
  );
});

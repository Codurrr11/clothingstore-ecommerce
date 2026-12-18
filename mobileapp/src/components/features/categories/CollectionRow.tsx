import { Star } from "lucide-react";
import Image from "@/components/shared/AppImage";
import Link from "next/link";
import { memo } from "react";
import { VerifiedBadge } from "@/components/shared/VerifiedBadge";
import { ROUTES } from "@/lib/constants";
import { formatRating } from "@/lib/format";
import type { Collection } from "@/types/catalog";

type CollectionRowProps = {
  collection: Collection;
};

export const CollectionRow = memo(function CollectionRow({ collection }: CollectionRowProps) {
  const { name, slug, mainSlug, mainName, image, productCount, rating, reviewCount } = collection;

  return (
    <li className="flex items-center gap-10 rounded-card bg-mist p-8">
      <div className="relative size-64 shrink-0 overflow-hidden rounded-field bg-surface">
        <Image src={image.src} alt="" fill sizes="256px" className="object-cover object-top" />
      </div>
      <div className="min-w-0 flex-1">
        <h3 className="flex items-center gap-4 text-label font-medium">
          <span className="truncate">{name}</span>
          <VerifiedBadge className="size-12" />
        </h3>
        <p className="mt-2 truncate text-micro text-ink-muted">
          @{slug} • {mainName}
        </p>
        <p className="mt-3 flex items-center gap-3 text-micro font-medium">
          <Star aria-hidden="true" className="size-10 fill-star text-star" />
          {formatRating(rating)}
          <span className="font-normal text-ink-muted">
            ({reviewCount} Reviews · {productCount} {productCount === 1 ? "saree" : "sarees"})
          </span>
        </p>
      </div>
      <Link
        href={ROUTES.collection(mainSlug, slug)}
        aria-label={`Explore ${name}`}
        className="relative flex h-26 shrink-0 items-center rounded-full bg-accent px-12 text-chip font-medium transition-transform duration-150 ease-brand after:absolute after:-inset-y-9 after:inset-x-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary active:scale-[.95] motion-reduce:transition-none"
      >
        Explore
      </Link>
    </li>
  );
});

import { ChevronRight, Flower2 } from "lucide-react";
import Image from "@/components/shared/AppImage";
import Link from "next/link";
import { Skeleton } from "@/components/ui/Skeleton";
import { ROUTES } from "@/lib/constants";
import type { Collection } from "@/types/catalog";

type CollectionStoriesProps = {
  collections: Collection[];
};

const ROW_CLASS = "mt-11 grid min-w-0 auto-cols-[calc((100%-4*var(--collection-gap))/5)] grid-flow-col snap-x snap-proximity scroll-px-12 gap-(--collection-gap) overflow-x-auto overscroll-x-contain px-12 py-3 [--collection-gap:clamp(5px,2vw,10px)] [scrollbar-width:thin]";
const CARD_CLASS = "overflow-hidden rounded-[clamp(11px,calc(var(--du)*13),18px)] border border-collection-line bg-collection-cream shadow-collection-card";

function SectionHeading() {
  return (
    <div className="flex items-center justify-between gap-5 px-12 text-collection-heading">
      <h2 id="collections" className="flex items-center gap-5 font-display text-[clamp(18px,calc(var(--du)*19),27px)] leading-tight font-semibold">
        <Flower2 aria-hidden="true" className="size-[clamp(18px,calc(var(--du)*19),27px)] shrink-0 text-collection-gold" strokeWidth={1.7} />
        Shop by Collection
      </h2>
      <Link
        href={ROUTES.categories}
        className="relative flex shrink-0 items-center gap-3 text-[clamp(11px,calc(var(--du)*10),15px)] font-semibold after:absolute after:-inset-x-6 after:-inset-y-9 focus-visible:outline-2 focus-visible:outline-collection-focus"
      >
        See All
        <ChevronRight strokeWidth={1.75} aria-hidden="true" className="size-12" />
      </Link>
    </div>
  );
}

export function CollectionStories({ collections }: CollectionStoriesProps) {
  return (
    <section aria-labelledby="collections">
      <SectionHeading />
      <ul className={ROW_CLASS}>
        {collections.map(({ id, name, slug, mainSlug, image }, index) => (
          <li
            key={id}
            className="min-w-0 snap-start animate-rise motion-reduce:animate-none"
            style={{ animationDelay: `${Math.min(index, 4) * 40}ms` }}
          >
            <Link
              href={ROUTES.collection(mainSlug, slug)}
              className={`${CARD_CLASS} flex h-full flex-col focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-collection-focus`}
            >
              <span className="relative block aspect-[1.08] w-full bg-mist">
                <Image src={image.src} alt="" fill sizes="(min-width: 480px) 84px, 19vw" className="object-cover object-center" />
              </span>
              <span className="flex min-h-[clamp(31px,calc(var(--du)*27),38px)] flex-1 items-center justify-center px-2 py-3 text-center text-[clamp(9px,calc(var(--du)*9),13px)] leading-[1.12] font-semibold text-collection-label">
                {name}
              </span>
            </Link>
          </li>
        ))}
      </ul>
    </section>
  );
}

export function CollectionStoriesSkeleton() {
  return (
    <div>
      <SectionHeading />
      <div className={ROW_CLASS}>
        {[0, 1, 2, 3, 4].map((key) => (
          <div key={key} className={CARD_CLASS}>
            <Skeleton className="aspect-[1.08] w-full rounded-none!" />
            <Skeleton className="mx-auto my-8 h-7 w-3/5 rounded-full" />
          </div>
        ))}
      </div>
    </div>
  );
}

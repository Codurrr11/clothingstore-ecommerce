import { ChevronLeft } from "lucide-react";
import Link from "next/link";
import { Suspense } from "react";
import { CartCountBadge } from "@/components/shared/CartCountBadge";
import { CartIcon } from "@/components/shared/CartIcon";
import { MainCategoryTabs } from "@/components/shared/MainCategoryTabs";
import { Skeleton } from "@/components/ui/Skeleton";
import { ROUTES } from "@/lib/constants";
import type { MainCategory } from "@/types/catalog";
import { ListingFilters } from "./filters/ListingFilters";
import { ListingSearch } from "./ListingSearch";
import { ProductFeed } from "./ProductFeed";
import { ProductFeedSkeleton } from "./ProductFeedSkeleton";
import { SubCategoryTabs } from "./SubCategoryTabs";

type ListingScreenProps = {
  activeSlug: string;
  categories: MainCategory[];
};

export function ListingScreen({ activeSlug, categories }: ListingScreenProps) {
  const mainCategory = categories.find(({ slug }) => slug === activeSlug);

  return (
    <main>
      <header className="sticky-app-header flex items-center gap-7 bg-store-plum px-14 pt-[calc(var(--du)*6+env(safe-area-inset-top))] pb-6 [--listing-search-height:clamp(34px,calc(var(--du)*28),40px)]">
        <Link
          href={ROUTES.home}
          aria-label="Back to home"
          className="relative flex size-(--listing-search-height) shrink-0 items-center justify-center rounded-full border border-gold-trim/60 bg-surface text-store-plum-ink transition-transform duration-150 ease-brand after:absolute after:top-1/2 after:left-1/2 after:size-[44px] after:-translate-1/2 hover:bg-collection-cream focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-surface active:scale-[.95] motion-reduce:transition-none"
        >
          <ChevronLeft strokeWidth={1.75} aria-hidden="true" className="size-15" />
        </Link>
        <Suspense fallback={<Skeleton className="h-(--listing-search-height) min-w-0 flex-1 rounded-full bg-surface/15!" />}>
          <ListingSearch />
        </Suspense>
        <Link
          href={ROUTES.cart}
          className="relative grid size-(--listing-search-height) shrink-0 place-items-center rounded-full border border-gold-trim/60 bg-surface text-store-plum-ink after:absolute after:top-1/2 after:left-0 after:h-[44px] after:w-full after:-translate-y-1/2 hover:bg-collection-cream focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-surface"
        >
          <span className="sr-only">Cart</span>
          <CartIcon className="size-15" />
          <CartCountBadge className="pointer-events-none -top-2 -right-3 bg-collection-line text-store-plum-ink ring-store-plum-ink" />
        </Link>
      </header>

      <div className="mx-10 mt-8 min-w-0 overflow-hidden rounded-card border border-gold-trim/40 bg-mist/70 shadow-soft">
        <MainCategoryTabs categories={categories} activeSlug={activeSlug} />
        {mainCategory && (
          <Suspense fallback={<Skeleton className="mx-8 my-4 h-[max(32px,calc(var(--du)*24))] rounded-full" />}>
            <SubCategoryTabs mainCategory={mainCategory} />
          </Suspense>
        )}
      </div>

      <section aria-label="Sarees" className="mt-14">
        <Suspense
          fallback={
            <div className="px-14">
              <div className="flex items-center justify-between gap-5 rounded-card border border-gold-trim/40 bg-surface px-7 py-4">
                <div className="space-y-2 pl-6">
                  <Skeleton className="h-17 w-84 rounded-full" />
                  <Skeleton className="h-11 w-45 rounded-full" />
                </div>
                <Skeleton className="h-[36px] w-68 rounded-full" />
              </div>
              <div className="mt-12">
                <ProductFeedSkeleton />
              </div>
            </div>
          }
        >
          <ProductFeed mainCategory={mainCategory} />
        </Suspense>
      </section>
      <Suspense>
        <ListingFilters main={mainCategory?.slug} />
      </Suspense>
    </main>
  );
}

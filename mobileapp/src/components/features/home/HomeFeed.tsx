"use client";

import { keepPreviousData, useInfiniteQuery } from "@tanstack/react-query";
import { ChevronDown, SearchX } from "lucide-react";
import Link from "next/link";
import { usePathname, useRouter, useSearchParams } from "next/navigation";
import { useMemo } from "react";
import { FeedFooter } from "@/components/features/listing/FeedFooter";
import { ProductFeedSkeleton } from "@/components/features/listing/ProductFeedSkeleton";
import { VirtualProductGrid } from "@/components/features/listing/VirtualProductGrid";
import { CategoryTabRow } from "@/components/shared/CategoryTabRow";
import { EmptyState } from "@/components/shared/EmptyState";
import { ErrorState } from "@/components/shared/ErrorState";
import { useDesignUnit } from "@/hooks/useDesignUnit";
import { useInfiniteScrollTrigger } from "@/hooks/useInfiniteScrollTrigger";
import { cn } from "@/lib/cn";
import { ALL_CATEGORY_SLUG, HOME_FEED_PARAM, HOME_FEEDS, ROUTES } from "@/lib/constants";
import { getProducts } from "@/services/products";

const [DEFAULT_FEED] = HOME_FEEDS;

export function HomeFeed() {
  const router = useRouter();
  const pathname = usePathname();
  const designUnit = useDesignUnit();
  const feedId = useSearchParams().get(HOME_FEED_PARAM);
  const feed = HOME_FEEDS.find(({ id }) => id === feedId) ?? DEFAULT_FEED;

  const query = useInfiniteQuery({
    queryKey: ["products", feed.filters, feed.sort],
    queryFn: ({ pageParam }) => getProducts({ cursor: pageParam, filters: feed.filters, sort: feed.sort }),
    initialPageParam: null as string | null,
    getNextPageParam: ({ nextCursor }) => nextCursor,
    placeholderData: keepPreviousData,
  });
  const { data, fetchNextPage, hasNextPage, isFetchingNextPage, isFetchNextPageError } = query;
  const products = useMemo(() => data?.pages.flatMap(({ items }) => items) ?? [], [data]);

  const sentinelRef = useInfiniteScrollTrigger({
    isEnabled: hasNextPage && !isFetchingNextPage && !isFetchNextPageError,
    onTrigger: fetchNextPage,
  });

  const tabs = HOME_FEEDS.map(({ id, label }) => ({
    id,
    label,
    isActive: id === feed.id,
    onSelect: () =>
      router.replace(id === DEFAULT_FEED.id ? pathname : `${pathname}?${HOME_FEED_PARAM}=${id}`, {
        scroll: false,
      }),
  }));

  const seeAllParams = new URLSearchParams({
    ...(feed.sort === "trending" && { sort: feed.sort }),
    ...(feed.filters.occasion && { occasion: feed.filters.occasion }),
    ...(feed.filters.maxPrice !== undefined && { max: String(feed.filters.maxPrice) }),
  }).toString();

  function renderContent() {
    if (query.isPending) {
      return <ProductFeedSkeleton />;
    }
    if (query.isError && products.length === 0) {
      return <ErrorState onRetry={query.refetch} />;
    }
    if (products.length === 0) {
      return (
        <EmptyState icon={SearchX} title="Nothing here yet" message="New sarees for this edit are on their way." />
      );
    }
    return (
      <div className={cn("transition-opacity duration-150", query.isPlaceholderData && "opacity-60")}>
        <VirtualProductGrid key={`${designUnit}-${feed.id}`} products={products} />
        <FeedFooter
          ref={sentinelRef}
          hasNextPage={hasNextPage}
          isFetching={isFetchingNextPage}
          hasFailed={isFetchNextPageError}
          onLoadMore={fetchNextPage}
        />
      </div>
    );
  }

  return (
    <section aria-labelledby="discover" className="mt-18">
      <div className="flex items-center justify-between px-14">
        <h2 id="discover" className="text-title font-medium">
          Discover For You
        </h2>
        <Link
          href={`${ROUTES.category(ALL_CATEGORY_SLUG)}${seeAllParams ? `?${seeAllParams}` : ""}`}
          className="relative flex items-center gap-2 text-chip text-ink after:absolute after:-inset-x-6 after:-inset-y-14 focus-visible:outline-2 focus-visible:outline-primary"
        >
          See All
          <ChevronDown strokeWidth={1.75} aria-hidden="true" className="size-12" />
        </Link>
      </div>
      <CategoryTabRow ariaLabel="Discover filters" tabs={tabs} className="mt-8" />
      <div className="mt-12 px-14">{renderContent()}</div>
    </section>
  );
}

"use client";

import { keepPreviousData, useInfiniteQuery } from "@tanstack/react-query";
import { SearchX } from "lucide-react";
import { useMemo } from "react";
import { EmptyState } from "@/components/shared/EmptyState";
import { ErrorState } from "@/components/shared/ErrorState";
import { Button } from "@/components/ui/Button";
import { countActiveFilters, useCatalogParams } from "@/hooks/useCatalogParams";
import { useDesignUnit } from "@/hooks/useDesignUnit";
import { useInfiniteScrollTrigger } from "@/hooks/useInfiniteScrollTrigger";
import { cn } from "@/lib/cn";
import { DEFAULT_SORT } from "@/lib/constants";
import { getFeedTitle } from "@/lib/feed-title";
import { getProducts } from "@/services/products";
import type { MainCategory } from "@/types/catalog";
import { FeedFooter } from "./FeedFooter";
import { ActiveFilterChips } from "./filters/ActiveFilterChips";
import { FilterEdgeButton } from "./filters/FilterEdgeButton";
import { FeedHeader } from "./FeedHeader";
import { ProductFeedSkeleton } from "./ProductFeedSkeleton";
import { VirtualProductGrid } from "./VirtualProductGrid";

type ProductFeedProps = {
  mainCategory: MainCategory | undefined;
};

export function ProductFeed({ mainCategory }: ProductFeedProps) {
  const { filters, sort, setParams } = useCatalogParams();
  const designUnit = useDesignUnit();
  const scopedFilters = useMemo(
    () => ({ ...filters, main: mainCategory?.slug }),
    [filters, mainCategory],
  );

  const query = useInfiniteQuery({
    queryKey: ["products", scopedFilters, sort],
    queryFn: ({ pageParam }) => getProducts({ cursor: pageParam, filters: scopedFilters, sort }),
    initialPageParam: null as string | null,
    getNextPageParam: ({ nextCursor }) => nextCursor,
    placeholderData: keepPreviousData,
  });
  const { data, fetchNextPage, hasNextPage, isFetchingNextPage, isFetchNextPageError } = query;

  const products = useMemo(() => data?.pages.flatMap(({ items }) => items) ?? [], [data]);
  const hasFilters = Boolean(filters.q) || countActiveFilters(filters, sort) > 0;

  const sentinelRef = useInfiniteScrollTrigger({
    isEnabled: hasNextPage && !isFetchingNextPage && !isFetchNextPageError,
    onTrigger: fetchNextPage,
  });

  function clearFilters() {
    setParams({
      cats: undefined,
      q: undefined,
      occasion: undefined,
      fabric: undefined,
      colour: undefined,
      min: undefined,
      max: undefined,
      sort: undefined,
    });
  }

  function renderContent() {
    if (query.isPending) {
      return <ProductFeedSkeleton />;
    }
    if (query.isError && products.length === 0) {
      return <ErrorState onRetry={query.refetch} />;
    }
    if (products.length === 0) {
      return (
        <EmptyState
          icon={SearchX}
          title="No sarees found"
          message="Try a different search or remove a filter to see more."
        >
          <Button onClick={clearFilters}>Clear filters</Button>
        </EmptyState>
      );
    }
    return (
      <div className={cn("transition-opacity duration-150", query.isPlaceholderData && "opacity-60")}>
        <VirtualProductGrid key={designUnit} products={products} />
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
    <>
      <FeedHeader
        title={getFeedTitle(filters, sort, mainCategory)}
        hasFilters={hasFilters}
        total={query.isPlaceholderData ? undefined : data?.pages[0]?.total}
        sort={sort}
        onSortChange={(nextSort) => setParams({ sort: nextSort === DEFAULT_SORT ? undefined : nextSort })}
        onClear={clearFilters}
      />
      <ActiveFilterChips main={mainCategory?.slug} />
      <div className="relative mt-12 px-14">
        {renderContent()}
        <div className="pointer-events-none absolute inset-y-0 right-0 z-30 w-[44px]">
          <FilterEdgeButton />
        </div>
      </div>
    </>
  );
}

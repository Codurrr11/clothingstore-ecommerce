"use client";

import { keepPreviousData, useQuery } from "@tanstack/react-query";
import { ArrowRight, SlidersHorizontal, X } from "lucide-react";
import { type MouseEvent, useEffect, useRef } from "react";
import { ChoiceChips } from "@/components/shared/ChoiceChips";
import { ErrorState } from "@/components/shared/ErrorState";
import { Button } from "@/components/ui/Button";
import { Skeleton } from "@/components/ui/Skeleton";
import { PRICE_FILTER, SORT_OPTIONS } from "@/lib/constants";
import { getProductCount } from "@/services/products";
import { CategoryTreeFilter } from "./CategoryTreeFilter";
import { FilterSection } from "./FilterSection";
import { OptionListFilter } from "./OptionListFilter";
import { PriceRangeFilter } from "./PriceRangeFilter";
import {
  draftToFilters,
  type FilterDraft,
  useFilterDraft,
} from "./useFilterDraft";
import { useProductFacets } from "./useProductFacets";

type FilterDrawerProps = {
  main: string | undefined;
  q: string | undefined;
  initial: FilterDraft;
  onApply: (draft: FilterDraft) => void;
  onClose: () => void;
};

const SKELETON_ROWS = ["a", "b", "c", "d", "e"];

export function FilterDrawer({
  main,
  q,
  initial,
  onApply,
  onClose,
}: FilterDrawerProps) {
  const dialogRef = useRef<HTMLDialogElement>(null);
  const { draft, toggle, updateCats, setPrice, setSort, reset } =
    useFilterDraft(initial);
  const refinements = draftToFilters(draft, main);
  const facets = useProductFacets(main, q, refinements);
  const count = useQuery({
    queryKey: ["product-count", main, q, refinements],
    queryFn: () => getProductCount({ ...refinements, main, q }),
    placeholderData: keepPreviousData,
  });

  useEffect(() => {
    dialogRef.current?.showModal();
  }, []);

  function handleBackdropClick({ target }: MouseEvent<HTMLDialogElement>) {
    if (target === dialogRef.current) {
      onClose();
    }
  }

  const isPriceSet =
    draft.minPrice > PRICE_FILTER.min || draft.maxPrice < PRICE_FILTER.max;

  function renderFacets() {
    if (facets.isPending) {
      return (
        <div
          aria-busy="true"
          aria-label="Loading filters"
          className="flex flex-col gap-10 pt-12"
        >
          {SKELETON_ROWS.map((key) => (
            <Skeleton key={key} className="h-28 rounded-field" />
          ))}
        </div>
      );
    }
    if (facets.isError) {
      return <ErrorState onRetry={facets.refetch} />;
    }
    const { categories, fabrics, colours } = facets.data;
    return (
      <>
        <FilterSection title="Category" selectedCount={draft.cats.length}>
          <CategoryTreeFilter
            categories={categories}
            selected={draft.cats}
            onChange={updateCats}
          />
        </FilterSection>
        <FilterSection title="Price" selectedCount={isPriceSet ? 1 : 0}>
          <PriceRangeFilter
            min={draft.minPrice}
            max={draft.maxPrice}
            onChange={setPrice}
          />
        </FilterSection>
        <FilterSection title="Fabric" selectedCount={draft.fabrics.length}>
          <OptionListFilter
            label="fabrics"
            options={fabrics}
            selected={draft.fabrics}
            onToggle={(id) => toggle("fabrics", id)}
          />
        </FilterSection>
        <FilterSection title="Colour" selectedCount={draft.colours.length}>
          <OptionListFilter
            label="colours"
            options={colours}
            selected={draft.colours}
            onToggle={(id) => toggle("colours", id)}
          />
        </FilterSection>
      </>
    );
  }

  return (
    <dialog
      ref={dialogRef}
      aria-labelledby="filter-drawer-title"
      onClose={onClose}
      onClick={handleBackdropClick}
      className="design-scale fixed inset-y-0 right-[max(0px,calc((100vw-var(--app-max-w))/2))] left-auto m-0 h-dvh max-h-dvh w-[calc(min(100vw,var(--app-max-w))*0.9)] max-w-none animate-drawer-in overflow-hidden rounded-l-panel bg-mist text-ink shadow-float backdrop:bg-ink/45 backdrop:backdrop-blur-[2px] motion-reduce:animate-none"
    >
      <div className="grid h-full grid-rows-[auto_minmax(0,1fr)_auto]">
        <header className="flex items-center justify-between border-b border-gold-trim/55 bg-store-plum px-11 pt-[calc(var(--du)*7+env(safe-area-inset-top))] pb-7 text-surface">
          <h2 id="filter-drawer-title" className="flex items-center gap-7 font-display text-display-sm font-semibold">
            <SlidersHorizontal aria-hidden="true" className="size-14 text-collection-line" />
            Filters
          </h2>
          <button
            type="button"
            onClick={onClose}
            aria-label="Close filters"
            className="flex size-[44px] items-center justify-center rounded-full border border-surface/25 bg-surface/10 hover:bg-surface/20 focus-visible:outline-2 focus-visible:outline-surface"
          >
            <X strokeWidth={1.75} aria-hidden="true" className="size-15" />
          </button>
        </header>

        <div className="min-h-0 space-y-8 overflow-y-auto overscroll-contain px-9 py-9 [scrollbar-color:var(--color-line)_transparent] [scrollbar-width:thin]">
          <div className="rounded-card border border-gold-trim/45 bg-collection-cream/45 px-8 py-7">
            <ChoiceChips
              label="Sort by"
              options={SORT_OPTIONS}
              value={draft.sort}
              onChange={setSort}
              compact
            />
          </div>
          {renderFacets()}
        </div>

        <footer className="flex items-center gap-6 border-t border-gold-trim/40 bg-surface px-10 pt-7 pb-[calc(var(--du)*7+env(safe-area-inset-bottom))]">
          <button
            type="button"
            onClick={reset}
            className="min-h-[44px] shrink-0 rounded-field border border-line bg-mist px-9 text-chip font-semibold whitespace-nowrap text-store-plum-ink hover:bg-collection-cream focus-visible:outline-2 focus-visible:outline-primary"
          >
            Clear all
          </button>
          <Button
            onClick={() => onApply(draft)}
            isDisabled={count.data === 0}
            className="h-[44px]! min-w-0 flex-1 gap-6 rounded-field! border border-gold-trim bg-store-plum px-6! text-caption! whitespace-normal!"
          >
            {count.data === undefined
              ? "Show sarees"
              : count.data === 0
                ? "No sarees match"
                : `Show ${count.data} ${count.data === 1 ? "saree" : "sarees"}`}
            {count.data !== 0 && <ArrowRight aria-hidden="true" className="size-13 shrink-0 text-collection-line" />}
          </Button>
        </footer>
      </div>
    </dialog>
  );
}

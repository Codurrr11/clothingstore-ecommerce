"use client";

import dynamic from "next/dynamic";
import { useCatalogParams } from "@/hooks/useCatalogParams";
import { DEFAULT_SORT } from "@/lib/constants";
import { useFilterPanelStore } from "@/store/filter-panel";
import { draftToFilters, type FilterDraft, toDraft } from "./useFilterDraft";

const FilterDrawer = dynamic(
  () => import("./FilterDrawer").then((module) => module.FilterDrawer),
  { ssr: false },
);

type ListingFiltersProps = {
  main: string | undefined;
};

export function ListingFilters({ main }: ListingFiltersProps) {
  const { filters, sort, setParams } = useCatalogParams();
  const isOpen = useFilterPanelStore(({ isOpen }) => isOpen);
  const close = useFilterPanelStore(({ close }) => close);

  function handleApply(draft: FilterDraft) {
    const next = draftToFilters(draft, main);
    setParams({
      cats: next.cats,
      fabric: next.fabrics,
      colour: next.colours,
      min: next.minPrice,
      max: next.maxPrice,
      occasion: next.occasion,
      sort: draft.sort === DEFAULT_SORT ? undefined : draft.sort,
    });
    close();
    window.scrollTo({ top: 0, behavior: "smooth" });
  }

  return isOpen ? (
    <FilterDrawer
      main={main}
      q={filters.q}
      initial={toDraft(filters, sort)}
      onApply={handleApply}
      onClose={close}
    />
  ) : null;
}

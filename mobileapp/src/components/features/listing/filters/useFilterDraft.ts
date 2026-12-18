"use client";

import { useCallback, useState } from "react";
import { DEFAULT_SORT, PRICE_FILTER } from "@/lib/constants";
import type { Occasion, ProductFilters, SortKey } from "@/types/catalog";

export type FilterDraft = {
  cats: string[];
  fabrics: string[];
  colours: string[];
  minPrice: number;
  maxPrice: number;
  occasion: Occasion | undefined;
  sort: SortKey;
};

export type ListKey = "cats" | "fabrics" | "colours";

function toggleIn(list: string[], id: string): string[] {
  return list.includes(id) ? list.filter((item) => item !== id) : [...list, id];
}

export function toDraft(filters: ProductFilters, sort: SortKey): FilterDraft {
  return {
    cats: filters.cats ?? [],
    fabrics: filters.fabrics ?? [],
    colours: filters.colours ?? [],
    minPrice: filters.minPrice ?? PRICE_FILTER.min,
    maxPrice: filters.maxPrice ?? PRICE_FILTER.max,
    occasion: filters.occasion,
    sort,
  };
}

export const EMPTY_DRAFT: FilterDraft = toDraft({}, DEFAULT_SORT);

/** Edits stay local while the drawer is open and only reach the URL when the shopper taps Show. */
export function useFilterDraft(initial: FilterDraft) {
  const [draft, setDraft] = useState(initial);

  const toggle = useCallback((key: ListKey, id: string) => {
    setDraft((current) => ({ ...current, [key]: toggleIn(current[key], id) }));
  }, []);

  const updateCats = useCallback(
    (update: (cats: string[]) => string[]) =>
      setDraft((current) => ({ ...current, cats: update(current.cats) })),
    [],
  );
  const setPrice = useCallback(
    (minPrice: number, maxPrice: number) =>
      setDraft((current) => ({ ...current, minPrice, maxPrice })),
    [],
  );
  const setSort = useCallback(
    (sort: SortKey) => setDraft((current) => ({ ...current, sort })),
    [],
  );
  const reset = useCallback(() => setDraft(EMPTY_DRAFT), []);

  return { draft, toggle, updateCats, setPrice, setSort, reset };
}

/** Draft → query filters, dropping defaults so URLs stay short; ticking only the page's own main category means "all". */
export function draftToFilters(
  draft: FilterDraft,
  main?: string,
): ProductFilters {
  const isWholeMain = draft.cats.length === 1 && draft.cats[0] === main;
  return {
    cats: isWholeMain ? [] : draft.cats,
    occasion: draft.occasion,
    fabrics: draft.fabrics,
    colours: draft.colours,
    minPrice: draft.minPrice > PRICE_FILTER.min ? draft.minPrice : undefined,
    maxPrice: draft.maxPrice < PRICE_FILTER.max ? draft.maxPrice : undefined,
  };
}

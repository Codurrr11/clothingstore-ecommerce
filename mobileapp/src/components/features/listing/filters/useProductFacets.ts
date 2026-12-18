"use client";

import { keepPreviousData, useQuery } from "@tanstack/react-query";
import { getProductFacets } from "@/services/products";
import type { ProductFilters } from "@/types/catalog";

/** Filter options for the page scope, counted against the given refinements (none for plain labels). */
export function useProductFacets(
  main: string | undefined,
  q: string | undefined,
  refinements: ProductFilters = {},
) {
  return useQuery({
    queryKey: ["facets", main ?? "all", q ?? "", refinements],
    queryFn: () => getProductFacets({ ...refinements, main, q }),
    placeholderData: keepPreviousData,
  });
}

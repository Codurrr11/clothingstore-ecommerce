"use client";

import { useSearchParams } from "next/navigation";
import { useCallback, useMemo } from "react";
import { DEFAULT_SORT, OCCASIONS, SORT_OPTIONS } from "@/lib/constants";
import type { ProductFilters, SortKey } from "@/types/catalog";

type CatalogParamKey = "cats" | "q" | "occasion" | "fabric" | "colour" | "min" | "max" | "sort";
type ParamValue = string | number | string[] | undefined;
export type CatalogParamUpdates = Partial<Record<CatalogParamKey, ParamValue>>;
type HistoryMode = "push" | "replace";

function readList(value: string | null): string[] | undefined {
  const items = value?.split(",").filter(Boolean);
  return items?.length ? items : undefined;
}

function readNumber(value: string | null): number | undefined {
  const parsed = value === null ? Number.NaN : Number(value);
  return Number.isFinite(parsed) ? parsed : undefined;
}

function serialize(value: ParamValue): string | undefined {
  if (Array.isArray(value)) {
    return value.length ? value.join(",") : undefined;
  }
  return value === undefined || value === "" ? undefined : String(value);
}

/** Every listing filter lives in the URL, so results are shareable and survive the back button. */
export function useCatalogParams() {
  const searchParams = useSearchParams();

  const { filters, sort } = useMemo(() => {
    const parsed: ProductFilters = {
      cats: readList(searchParams.get("cats")),
      q: searchParams.get("q") ?? undefined,
      occasion: OCCASIONS.find(({ id }) => id === searchParams.get("occasion"))?.id,
      fabrics: readList(searchParams.get("fabric")),
      colours: readList(searchParams.get("colour")),
      minPrice: readNumber(searchParams.get("min")),
      maxPrice: readNumber(searchParams.get("max")),
    };
    const sortKey: SortKey = SORT_OPTIONS.find(({ id }) => id === searchParams.get("sort"))?.id ?? DEFAULT_SORT;
    return { filters: parsed, sort: sortKey };
  }, [searchParams]);

  const setParams = useCallback((updates: CatalogParamUpdates, mode: HistoryMode = "push") => {
    const next = new URLSearchParams(window.location.search);
    Object.entries(updates).forEach(([key, value]) => {
      const serialized = serialize(value);
      if (serialized) {
        next.set(key, serialized);
      } else {
        next.delete(key);
      }
    });
    const query = next.toString();
    const url = query ? `?${query}` : window.location.pathname;
    if (mode === "push") {
      window.history.pushState(null, "", url);
    } else {
      window.history.replaceState(null, "", url);
    }
  }, []);

  return { filters, sort, setParams };
}

/** Counts the shopper's own refinements (not the page scope or search) for badges. */
export function countActiveFilters(filters: ProductFilters, sort: SortKey): number {
  return (
    (filters.cats?.length ?? 0) +
    (filters.fabrics?.length ?? 0) +
    (filters.colours?.length ?? 0) +
    (filters.occasion ? 1 : 0) +
    (filters.minPrice !== undefined || filters.maxPrice !== undefined ? 1 : 0) +
    (sort !== DEFAULT_SORT ? 1 : 0)
  );
}

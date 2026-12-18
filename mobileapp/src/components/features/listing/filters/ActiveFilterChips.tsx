"use client";

import { X } from "lucide-react";
import {
  type CatalogParamUpdates,
  useCatalogParams,
} from "@/hooks/useCatalogParams";
import {
  DEFAULT_SORT,
  OCCASIONS,
  PRICE_FILTER,
  SORT_OPTIONS,
} from "@/lib/constants";
import { formatPrice } from "@/lib/format";
import type { FacetOption } from "@/types/catalog";
import { useProductFacets } from "./useProductFacets";

type ActiveFilterChipsProps = {
  main: string | undefined;
};

type Chip = { key: string; label: string; update: CatalogParamUpdates };

function labelFor(options: FacetOption[] | undefined, id: string): string {
  return (
    options?.find((option) => option.id === id)?.label ??
    id.replaceAll("-", " ")
  );
}

/** One removable chip per applied refinement, so shoppers can undo a single choice without the drawer. */
export function ActiveFilterChips({ main }: ActiveFilterChipsProps) {
  const { filters, sort, setParams } = useCatalogParams();
  const { data: facets } = useProductFacets(main, filters.q);
  const categoryOptions = facets?.categories.flatMap((category) => [
    category,
    ...category.children,
  ]);
  const {
    cats = [],
    fabrics = [],
    colours = [],
    minPrice,
    maxPrice,
    occasion,
  } = filters;

  const chips: Chip[] = [
    ...cats.map((id) => ({
      key: `cat-${id}`,
      label: labelFor(categoryOptions, id),
      update: { cats: cats.filter((item) => item !== id) },
    })),
    ...fabrics.map((id) => ({
      key: `fabric-${id}`,
      label: labelFor(facets?.fabrics, id),
      update: { fabric: fabrics.filter((item) => item !== id) },
    })),
    ...colours.map((id) => ({
      key: `colour-${id}`,
      label: labelFor(facets?.colours, id),
      update: { colour: colours.filter((item) => item !== id) },
    })),
  ];
  if (minPrice !== undefined || maxPrice !== undefined) {
    const upper =
      maxPrice === undefined || maxPrice >= PRICE_FILTER.max
        ? "+"
        : ` – ${formatPrice(maxPrice)}`;
    chips.push({
      key: "price",
      label: `${formatPrice(minPrice ?? PRICE_FILTER.min)}${upper}`,
      update: { min: undefined, max: undefined },
    });
  }
  if (occasion) {
    const label =
      OCCASIONS.find(({ id }) => id === occasion)?.label ?? occasion;
    chips.push({ key: "occasion", label, update: { occasion: undefined } });
  }
  const sortLabel = SORT_OPTIONS.find(({ id }) => id === sort)?.label;
  if (sort !== DEFAULT_SORT && sortLabel) {
    chips.push({
      key: "sort",
      label: `Sort: ${sortLabel}`,
      update: { sort: undefined },
    });
  }

  if (chips.length === 0) {
    return null;
  }

  return (
    <ul
      aria-label="Applied filters"
      className="no-scrollbar mt-10 flex gap-6 overflow-x-auto px-14 py-2"
    >
      {chips.map(({ key, label, update }) => (
        <li
          key={key}
          className="shrink-0 animate-rise motion-reduce:animate-none"
        >
          <button
            type="button"
            onClick={() => setParams(update)}
            aria-label={`Remove ${label}`}
            className="flex h-28 items-center gap-4 rounded-full bg-accent pr-6 pl-12 text-chip font-medium capitalize transition-transform duration-150 ease-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary active:scale-[.95] motion-reduce:transition-none"
          >
            {label}
            <span className="flex size-18 items-center justify-center rounded-full bg-primary/10">
              <X strokeWidth={2.25} aria-hidden="true" className="size-11" />
            </span>
          </button>
        </li>
      ))}
    </ul>
  );
}

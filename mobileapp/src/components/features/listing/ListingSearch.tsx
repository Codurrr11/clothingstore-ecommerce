"use client";

import { ListFilter } from "lucide-react";
import {
  type ChangeEvent,
  type FormEvent,
  useEffect,
  useRef,
  useState,
} from "react";
import { SearchField } from "@/components/shared/SearchField";
import { countActiveFilters, useCatalogParams } from "@/hooks/useCatalogParams";
import { SEARCH_DEBOUNCE_MS } from "@/lib/constants";
import { useFilterPanelStore } from "@/store/filter-panel";

export function ListingSearch() {
  const { filters, sort, setParams } = useCatalogParams();
  const [query, setQuery] = useState(filters.q ?? "");
  const openFilters = useFilterPanelStore(({ open }) => open);
  const debounceTimer = useRef<ReturnType<typeof setTimeout>>(undefined);
  const activeCount = countActiveFilters(filters, sort);

  useEffect(() => () => clearTimeout(debounceTimer.current), []);

  function handleChange({ target: { value } }: ChangeEvent<HTMLInputElement>) {
    setQuery(value);
    clearTimeout(debounceTimer.current);
    debounceTimer.current = setTimeout(
      () => setParams({ q: value.trim() || undefined }, "replace"),
      SEARCH_DEBOUNCE_MS,
    );
  }

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    clearTimeout(debounceTimer.current);
    setParams({ q: query.trim() || undefined }, "replace");
  }

  return (
    <SearchField
      value={query}
      onChange={handleChange}
      onSubmit={handleSubmit}
      className="h-(--listing-search-height)! pr-3! pl-9! focus-within:outline-accent! [&>input]:ml-5 [&>input]:text-[16px] [&>input]:placeholder:text-ellipsis [&>svg]:size-13"
    >
      <button
        type="button"
        onClick={openFilters}
        aria-haspopup="dialog"
        aria-label={activeCount ? `Filters, ${activeCount} applied` : "Filters"}
        className="relative flex size-[clamp(28px,calc(var(--du)*24),35px)] shrink-0 items-center justify-center rounded-full bg-collection-cream text-store-plum-ink after:absolute after:top-1/2 after:right-0 after:size-[44px] after:-translate-y-1/2 focus-visible:outline-2 focus-visible:outline-primary"
      >
        <ListFilter strokeWidth={1.75} aria-hidden="true" className="size-13" />
        {activeCount > 0 && (
          <span aria-hidden="true" className="absolute top-0 right-0 min-w-[13px] rounded-full bg-store-plum-ink px-1 text-center text-[9px] leading-[13px] font-semibold text-surface">{activeCount}</span>
        )}
      </button>
    </SearchField>
  );
}

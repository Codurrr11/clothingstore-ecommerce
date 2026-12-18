"use client";

import { SlidersHorizontal } from "lucide-react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { type ChangeEvent, type FormEvent, useState } from "react";
import { ALL_CATEGORY_SLUG, ROUTES } from "@/lib/constants";
import { useFilterPanelStore } from "@/store/filter-panel";
import { SearchField } from "./SearchField";

const ALL_SAREES = ROUTES.category(ALL_CATEGORY_SLUG);

/** Search box for Home and Categories: submitting opens the full catalogue with the query applied. */
export function CatalogSearch() {
  const router = useRouter();
  const [query, setQuery] = useState("");
  const openFilters = useFilterPanelStore(({ open }) => open);
  const trimmed = query.trim();
  const catalogHref = trimmed ? `${ALL_SAREES}?q=${encodeURIComponent(trimmed)}` : ALL_SAREES;

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    router.push(catalogHref);
  }

  return (
    <SearchField
      value={query}
      onChange={({ target }: ChangeEvent<HTMLInputElement>) => setQuery(target.value)}
      onSubmit={handleSubmit}
      submitLabel="Search catalog"
      className="h-[var(--catalog-search-height)]! gap-2 border-[#eadce7]! bg-[#fffafa]! pr-1.5! pl-12! focus-within:outline-[#e5bc67]! [&_input]:placeholder:text-ellipsis [&_svg]:text-current [&>button]:text-[#43154d]"
    >
      <Link href={catalogHref} onNavigate={openFilters} aria-label="Filters" className="grid h-[calc(100%-4px)] w-[clamp(42px,calc(var(--du)*39),55px)] shrink-0 place-items-center rounded-full bg-[#42154d] text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#e5bc67]">
        <SlidersHorizontal strokeWidth={1.75} aria-hidden="true" className="size-[clamp(17px,calc(var(--du)*15),22px)]" />
      </Link>
    </SearchField>
  );
}

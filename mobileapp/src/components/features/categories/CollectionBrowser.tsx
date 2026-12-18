"use client";

import { ChevronDown, PackageSearch } from "lucide-react";
import { usePathname, useRouter, useSearchParams } from "next/navigation";
import { useMemo } from "react";
import { CategoryTabRow } from "@/components/shared/CategoryTabRow";
import { EmptyState } from "@/components/shared/EmptyState";
import { getMainCategoryIcon } from "@/lib/category-icons";
import { COLLECTION_MAIN_PARAM, COLLECTION_SORT_PARAM, COLLECTION_SORTS } from "@/lib/constants";
import type { Collection, MainCategory } from "@/types/catalog";
import { CollectionRow } from "./CollectionRow";

type CollectionBrowserProps = {
  categories: MainCategory[];
  collections: Collection[];
};

const [DEFAULT_SORT] = COLLECTION_SORTS;

export function CollectionBrowser({ categories, collections }: CollectionBrowserProps) {
  const router = useRouter();
  const pathname = usePathname();
  const searchParams = useSearchParams();
  const activeMain = searchParams.get(COLLECTION_MAIN_PARAM) ?? undefined;
  const sort = COLLECTION_SORTS.find(({ id }) => id === searchParams.get(COLLECTION_SORT_PARAM)) ?? DEFAULT_SORT;

  const visible = useMemo(() => {
    const scoped = activeMain ? collections.filter(({ mainSlug }) => mainSlug === activeMain) : collections;
    return [...scoped].sort((a, b) =>
      sort.id === "az" ? a.name.localeCompare(b.name) : b.reviewCount - a.reviewCount,
    );
  }, [activeMain, collections, sort.id]);

  function updateParams(updates: Record<string, string | undefined>) {
    const next = new URLSearchParams(searchParams.toString());
    Object.entries(updates).forEach(([key, value]) => (value ? next.set(key, value) : next.delete(key)));
    const query = next.toString();
    router.replace(query ? `${pathname}?${query}` : pathname, { scroll: false });
  }

  const tabs = [
    { id: "all", label: "All", slug: undefined },
    ...categories.map(({ slug, name }) => ({ id: slug, label: name, slug })),
  ].map(({ id, label, slug }) => ({
    id,
    label,
    icon: getMainCategoryIcon(id),
    count: slug ? collections.filter(({ mainSlug }) => mainSlug === slug).length : collections.length,
    isActive: slug === activeMain,
    onSelect: () => updateParams({ [COLLECTION_MAIN_PARAM]: slug }),
  }));
  const activeName = categories.find(({ slug }) => slug === activeMain)?.name;

  const nextSort = COLLECTION_SORTS[(COLLECTION_SORTS.indexOf(sort) + 1) % COLLECTION_SORTS.length];

  return (
    <>
      <div className="mt-20 px-14">
        <h2 className="font-display text-display-sm">Shop by category</h2>
        <p className="mt-2 text-caption text-ink-muted">Pick a category to see its collections</p>
      </div>
      <CategoryTabRow ariaLabel="Main categories" tabs={tabs} className="mt-10" />
      <div className="mt-16 flex items-center justify-between px-14">
        <h2 className="text-title font-medium">
          {activeName ? `${activeName} collections` : "All collections"}
          <span className="ml-6 text-chip font-normal text-ink-muted">{visible.length}</span>
        </h2>
        <button
          type="button"
          onClick={() => updateParams({ [COLLECTION_SORT_PARAM]: nextSort === DEFAULT_SORT ? undefined : nextSort.id })}
          aria-label={`Sorted by ${sort.label}. Sort by ${nextSort.label}`}
          className="relative flex items-center gap-3 text-chip after:absolute after:-inset-x-6 after:-inset-y-14 focus-visible:outline-2 focus-visible:outline-primary"
        >
          {sort.label}
          <ChevronDown strokeWidth={1.75} aria-hidden="true" className="size-13" />
        </button>
      </div>
      {visible.length === 0 ? (
        <EmptyState icon={PackageSearch} title="No collections yet" message="New collections are on their way." />
      ) : (
        <ul className="mt-10 flex flex-col gap-8 px-14">
          {visible.map((collection) => (
            <CollectionRow key={collection.id} collection={collection} />
          ))}
        </ul>
      )}
    </>
  );
}

"use client";

import { type CategoryTab, CategoryTabRow } from "@/components/shared/CategoryTabRow";
import { useCatalogParams } from "@/hooks/useCatalogParams";
import type { MainCategory } from "@/types/catalog";

type SubCategoryTabsProps = {
  mainCategory: MainCategory;
};

export function SubCategoryTabs({ mainCategory }: SubCategoryTabsProps) {
  const { filters, setParams } = useCatalogParams();
  const selected = filters.cats ?? [];

  const tabs: CategoryTab[] = [
    {
      id: "all",
      label: "All",
      isActive: selected.length === 0,
      onSelect: () => setParams({ cats: undefined }),
    },
    ...mainCategory.subCategories.map(({ slug, name }) => {
      const id = `${mainCategory.slug}.${slug}`;
      const isActive = selected.length === 1 && selected[0] === id;
      return {
        id,
        label: name,
        isActive,
        onSelect: () => setParams({ cats: isActive ? undefined : [id] }),
      };
    }),
  ];

  return <CategoryTabRow ariaLabel={`${mainCategory.name} sub-categories`} tabs={tabs} variant="catalog" className="border-t border-line/80" />;
}

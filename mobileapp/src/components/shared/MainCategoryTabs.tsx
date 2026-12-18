"use client";

import { useRouter } from "next/navigation";
import { getMainCategoryIcon } from "@/lib/category-icons";
import { ALL_CATEGORY_SLUG, ROUTES } from "@/lib/constants";
import type { MainCategory } from "@/types/catalog";
import { type CategoryTab, CategoryTabRow } from "./CategoryTabRow";

type MainCategoryTabsProps = {
  categories: MainCategory[];
  activeSlug?: string;
};

export function MainCategoryTabs({ categories, activeSlug }: MainCategoryTabsProps) {
  const router = useRouter();

  const toTab = (slug: string, label: string): CategoryTab => ({
    id: slug,
    label,
    icon: getMainCategoryIcon(slug),
    isActive: activeSlug === slug,
    onSelect: () => router.push(ROUTES.category(slug)),
  });

  const tabs = [
    toTab(ALL_CATEGORY_SLUG, "All"),
    ...categories.map(({ slug, name }) => toTab(slug, name)),
  ];

  return <CategoryTabRow ariaLabel="Main categories" tabs={tabs} variant="catalog" />;
}

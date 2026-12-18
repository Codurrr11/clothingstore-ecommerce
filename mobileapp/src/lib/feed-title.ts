import { OCCASIONS } from "@/lib/constants";
import type { MainCategory, ProductFilters, SortKey } from "@/types/catalog";

function asSareeTitle(name: string): string {
  if (name.endsWith("Sarees")) {
    return name;
  }
  return `${name.replace(/Silks$/, "Silk")} Sarees`;
}

/** Names what the shopper is looking at, starting from their most specific choice. */
export function getFeedTitle(
  filters: ProductFilters,
  sort: SortKey,
  mainCategory: MainCategory | undefined,
): string {
  if (filters.q) {
    return `Results for “${filters.q}”`;
  }
  const [onlyCat] = filters.cats?.length === 1 ? filters.cats : [];
  const subCategory = mainCategory?.subCategories.find(({ slug }) => `${mainCategory.slug}.${slug}` === onlyCat);
  if (subCategory) {
    return asSareeTitle(subCategory.name);
  }
  if (mainCategory) {
    return asSareeTitle(mainCategory.name);
  }
  const occasion = OCCASIONS.find(({ id }) => id === filters.occasion);
  if (occasion) {
    return asSareeTitle(occasion.label);
  }
  if (filters.maxPrice !== undefined) {
    return "Sarees in Your Budget";
  }
  return sort === "trending" ? "Trending Now" : "All Sarees";
}

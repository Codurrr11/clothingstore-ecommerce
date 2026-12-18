import { PRICE_FILTER, PRODUCT_PAGE_SIZE } from "@/lib/constants";
import { toSlug } from "@/lib/slug";
import { getCatalogData } from "./catalog-data";
import type {
  FacetOption,
  Product,
  ProductFacets,
  ProductFilters,
  ProductPage,
  SortKey,
} from "@/types/catalog";

type GetProductsParams = {
  cursor: string | null;
  filters: ProductFilters;
  sort: SortKey;
};

const SORT_COMPARATORS: Partial<Record<SortKey, (a: Product, b: Product) => number>> = {
  trending: (a, b) => b.reviewCount - a.reviewCount,
  "price-asc": (a, b) => a.price - b.price,
  "price-desc": (a, b) => b.price - a.price,
};

function matchesList(
  selected: string[] | undefined,
  values: string[],
): boolean {
  return !selected?.length || values.some((value) => selected.includes(value));
}

function matchesScope(product: Product, { main, q }: ProductFilters): boolean {
  const query = q?.trim().toLowerCase();
  return (
    (!main || memberships(product).some((entry) => entry.main === main)) &&
    (!query || [product.title, product.fabric, product.sku, ...product.colors].some((value) => value?.toLowerCase().includes(query)))
  );
}

function memberships(product: Product) {
  return product.categoryMemberships ?? [{ main: product.mainCategory, category: product.category }];
}

function matchesFilters(product: Product, filters: ProductFilters): boolean {
  const { cats, occasion, fabrics, colours, minPrice, maxPrice } = filters;
  const hasUpperBound = maxPrice !== undefined && maxPrice < PRICE_FILTER.max;
  return (
    matchesScope(product, filters) &&
    matchesList(cats, memberships(product).filter((entry) => !filters.main || entry.main === filters.main)
      .flatMap(({ main, category }) => [main, `${main}.${category}`])) &&
    (!occasion || product.occasion === occasion) &&
    matchesList(fabrics, [toSlug(product.fabric)]) &&
    matchesList(colours, product.colors.map(toSlug)) &&
    (minPrice === undefined || product.price >= minPrice) &&
    (!hasUpperBound || product.price <= maxPrice)
  );
}

type FacetGroup = "cats" | "fabrics" | "colours";
type FacetValue = { label: string; swatch?: string[] };

/** Options come from the whole scope so they never vanish; counts come from the products a tick would show. */
function buildFacet(
  scoped: Product[],
  counted: Product[],
  pick: (product: Product) => FacetValue[],
): FacetOption[] {
  const options = new Map<string, FacetOption & { scopeCount: number }>();
  scoped.forEach((product) => {
    pick(product).forEach(({ label, swatch }) => {
      const id = toSlug(label);
      const existing = options.get(id);
      options.set(
        id,
        existing
          ? { ...existing, scopeCount: existing.scopeCount + 1 }
          : { id, label, swatch, count: 0, scopeCount: 1 },
      );
    });
  });
  counted.forEach((product) => {
    new Set(pick(product).map(({ label }) => toSlug(label))).forEach((id) => {
      const option = options.get(id);
      if (option) {
        option.count += 1;
      }
    });
  });
  return [...options.values()]
    .sort(
      (a, b) => b.scopeCount - a.scopeCount || a.label.localeCompare(b.label),
    )
    .map(({ id, label, swatch, count }) => ({ id, label, swatch, count }));
}

/**
 * Filter options for the page scope (main category and search). Each group is counted against every other
 * applied filter but not its own, so a number always equals the results that ticking it would add.
 */
export async function getProductFacets(
  filters: ProductFilters,
): Promise<ProductFacets> {
  const { products, categories: mainCategories } = await getCatalogData();
  const scoped = products.filter((product) =>
    matchesScope(product, filters),
  );
  const matchingAllBut = (group: FacetGroup): Product[] =>
    scoped.filter((product) =>
      matchesFilters(product, { ...filters, [group]: undefined }),
    );
  const forCats = matchingAllBut("cats");

  const categories = mainCategories
    .filter(({ slug }) => !filters.main || slug === filters.main)
    .map((main) => {
      const inScope = scoped.filter(
        (product) => memberships(product).some((entry) => entry.main === main.slug),
      );
      const counted = forCats.filter(
        (product) => memberships(product).some((entry) => entry.main === main.slug),
      );
      return {
        id: main.slug,
        label: main.name,
        count: counted.length,
        isInScope: inScope.length > 0,
        children: main.subCategories
          .filter((sub) =>
            inScope.some((product) => memberships(product).some((entry) => entry.category === sub.slug && entry.main === main.slug)),
          )
          .map((sub) => ({
            id: `${main.slug}.${sub.slug}`,
            label: sub.name,
            count: counted.filter((product) => memberships(product).some((entry) => entry.category === sub.slug && entry.main === main.slug))
              .length,
          })),
      };
    })
    .filter(({ isInScope }) => isInScope)
    .map(({ id, label, count, children }) => ({ id, label, count, children }));

  return {
    categories,
    fabrics: buildFacet(scoped, matchingAllBut("fabrics"), ({ fabric }) => fabric ? [{ label: fabric }] : []),
    colours: buildFacet(
      scoped,
      matchingAllBut("colours"),
      ({ colors, palette }) =>
        colors.map((label) => ({ label, swatch: palette })),
    ),
  };
}

export async function getProductCount(
  filters: ProductFilters,
): Promise<number> {
  const { products } = await getCatalogData();
  return products.filter((product) => matchesFilters(product, filters))
    .length;
}

export async function getProducts({
  cursor,
  filters,
  sort,
}: GetProductsParams): Promise<ProductPage> {
  const { products } = await getCatalogData();
  const matches = products.filter((product) =>
    matchesFilters(product, filters),
  );
  const compare = SORT_COMPARATORS[sort];
  if (compare) {
    matches.sort(compare);
  }

  const start = cursor ? Number(cursor) : 0;
  const end = start + PRODUCT_PAGE_SIZE;

  return {
    items: matches.slice(start, end),
    nextCursor: end < matches.length ? String(end) : null,
    total: matches.length,
  };
}

export async function getProductBySlug(
  slug: string,
): Promise<Product | undefined> {
  const { products } = await getCatalogData();
  return products.find((product) => product.slug === slug);
}

export async function getProductsByIds(ids: string[]): Promise<Product[]> {
  if (!ids.length) return [];
  const { products } = await getCatalogData();
  const wanted = new Set(ids);
  return products.filter(({ id }) => wanted.has(id));
}

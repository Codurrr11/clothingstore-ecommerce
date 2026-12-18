import { ALL_CATEGORY_SLUG, INSTAGRAM_TILE_LIMIT, ROUTES, SHELF_PRODUCT_LIMIT } from "@/lib/constants";
import { getCatalogData } from "./catalog-data";
import type { HomeShelf, Product } from "@/types/catalog";

/** Every nth saree, so the Instagram row mixes collections instead of repeating one look. */
const INSTAGRAM_STRIDE = 7;

const inStock = (product: Product) => product.stock > 0;

function byNewest(a: Product, b: Product): number {
  return Number(b.id) - Number(a.id);
}

/** Curated Home rows, in display order. Shelves with no sarees are left out. */
export async function getHomeShelves(): Promise<HomeShelf[]> {
  const { products, collections } = await getCatalogData();
  const available = products.filter(inStock);
  const allSarees = ROUTES.category(ALL_CATEGORY_SLUG);

  const shelves: HomeShelf[] = [
    {
      id: "handpicked",
      title: "Top Handpicked Sarees",
      subtitle: "Our most loved drapes, chosen by shoppers",
      href: `${allSarees}?sort=trending`,
      layout: "cards",
      products: [...available]
        .sort((a, b) => b.rating - a.rating || b.reviewCount - a.reviewCount)
        .slice(0, SHELF_PRODUCT_LIMIT),
    },
    {
      id: "new-arrivals",
      title: "New Arrival Sarees",
      subtitle: "Fresh off the loom this week",
      href: allSarees,
      layout: "cards",
      products: [...available].sort(byNewest).slice(0, SHELF_PRODUCT_LIMIT),
    },
    {
      id: "instagram",
      title: "Instagram Collection",
      subtitle: "As seen on our feed",
      href: `${allSarees}?sort=trending`,
      layout: "instagram",
      products: available.filter((_, index) => index % INSTAGRAM_STRIDE === 0).slice(0, INSTAGRAM_TILE_LIMIT),
    },
    ...collections.filter(({ featured }) => featured).map((collection): HomeShelf => ({
      id: collection.id,
      title: collection.name,
      subtitle: collection.description ?? "",
      href: collection.mainSlug === collection.slug
        ? ROUTES.category(collection.slug)
        : ROUTES.collection(collection.mainSlug, collection.slug),
      layout: "cards",
      products: available.filter((product) => product.categoryMemberships?.some(({ main, category }) =>
        collection.mainSlug === collection.slug ? main === collection.slug : category === collection.slug,
      )).slice(0, SHELF_PRODUCT_LIMIT),
    })),
  ];

  return shelves.filter(({ products }) => products.length > 0);
}

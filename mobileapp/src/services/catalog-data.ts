import { storeRequest } from "@/lib/store-request";
import { fetchStoreData } from "@/lib/store-backend";
import type { Collection, MainCategory, Product } from "@/types/catalog";

export type CatalogData = { products: Product[]; categories: MainCategory[]; collections: Collection[] };

export function getCatalogData() {
  return typeof window === "undefined"
    ? fetchStoreData<CatalogData>("catalog")
    : storeRequest<CatalogData>("catalog");
}

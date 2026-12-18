import { getCatalogData } from "./catalog-data";
import type { Collection } from "@/types/catalog";

export async function getCollections(): Promise<Collection[]> {
  return (await getCatalogData()).collections;
}

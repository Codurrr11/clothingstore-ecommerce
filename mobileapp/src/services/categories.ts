import { getCatalogData } from "./catalog-data";
import type { MainCategory } from "@/types/catalog";

export async function getMainCategories(): Promise<MainCategory[]> {
  return (await getCatalogData()).categories;
}

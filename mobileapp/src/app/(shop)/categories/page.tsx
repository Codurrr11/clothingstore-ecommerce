import type { Metadata } from "next";
import { Suspense } from "react";
import { CollectionBrowser } from "@/components/features/categories/CollectionBrowser";
import { CollectionListSkeleton } from "@/components/features/categories/CollectionListSkeleton";
import { GreetingHeader, GreetingHeaderSkeleton } from "@/components/layout/GreetingHeader";
import { getMainCategories } from "@/services/categories";
import { getCollections } from "@/services/collections";

export const metadata: Metadata = {
  title: "Categories | Clothing Store",
};

async function LoadedCollectionBrowser() {
  const [categories, collections] = await Promise.all([getMainCategories(), getCollections()]);
  return <CollectionBrowser categories={categories} collections={collections} />;
}

export default function CategoriesPage() {
  return (
    <main>
      <Suspense fallback={<GreetingHeaderSkeleton />}>
        <GreetingHeader />
      </Suspense>
      <Suspense fallback={<CollectionListSkeleton />}>
        <LoadedCollectionBrowser />
      </Suspense>
    </main>
  );
}

import type { Metadata } from "next";
import { Suspense } from "react";
import { CollectionStories, CollectionStoriesSkeleton } from "@/components/features/home/CollectionStories";
import { HomeFeed } from "@/components/features/home/HomeFeed";
import { HomeBannerCarousel } from "@/components/features/home/HomeBannerCarousel";
import { HomeShelves, HomeShelvesSkeleton } from "@/components/features/home/shelves/HomeShelves";
import { TrySearchButton } from "@/components/features/home/TrySearchButton";
import { ProductFeedSkeleton } from "@/components/features/listing/ProductFeedSkeleton";
import { GreetingHeader, GreetingHeaderSkeleton } from "@/components/layout/GreetingHeader";
import { getCollections } from "@/services/collections";
import { getHomeShelves } from "@/services/shelves";
import { getStoreContent } from "@/services/store-content";

export const metadata: Metadata = {
  title: "Clothing Store | Sarees in every variety",
};

async function LoadedCollectionStories() {
  const collections = await getCollections();
  const sortedCollections = [...collections]
    .sort((a, b) => Number(b.featured) - Number(a.featured) || b.reviewCount - a.reviewCount);
  return <CollectionStories collections={sortedCollections} />;
}

async function LoadedHomeShelves() {
  const shelves = await getHomeShelves();
  return <HomeShelves shelves={shelves} />;
}

async function HomeBanners() {
  const { banners } = await getStoreContent();
  return <HomeBannerCarousel banners={banners} />;
}

export default function HomePage() {
  return (
    <main className="bg-[linear-gradient(180deg,#efe0e8_0%,#faf4ec_400px,#fffdf9_700px)]">
      <Suspense fallback={<GreetingHeaderSkeleton />}>
        <GreetingHeader showNotificationAlerts />
      </Suspense>
      <Suspense fallback={null}><HomeBanners /></Suspense>
      <div className="mt-12">
        <Suspense fallback={<CollectionStoriesSkeleton />}>
          <LoadedCollectionStories />
        </Suspense>
      </div>
      <Suspense fallback={<HomeShelvesSkeleton />}>
        <LoadedHomeShelves />
      </Suspense>
      <Suspense
        fallback={
          <div className="mt-60 px-14">
            <ProductFeedSkeleton />
          </div>
        }
      >
        <HomeFeed />
      </Suspense>
      <TrySearchButton />
    </main>
  );
}

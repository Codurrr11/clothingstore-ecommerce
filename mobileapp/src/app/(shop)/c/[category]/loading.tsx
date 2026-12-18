import { ProductFeedSkeleton } from "@/components/features/listing/ProductFeedSkeleton";
import { Skeleton } from "@/components/ui/Skeleton";

export default function CategoryLoading() {
  return (
    <div className="px-14 pt-[calc(var(--du)*16+env(safe-area-inset-top))]">
      <div className="flex gap-7 [--listing-search-height:clamp(34px,calc(var(--du)*28),40px)]">
        <Skeleton className="size-(--listing-search-height) shrink-0 rounded-full" />
        <Skeleton className="h-(--listing-search-height) min-w-0 flex-1 rounded-full" />
        <Skeleton className="size-(--listing-search-height) shrink-0 rounded-full" />
      </div>
      <Skeleton className="mt-10 h-26 rounded-full" />
      <Skeleton className="mt-10 h-26 rounded-full" />
      <Skeleton className="mt-14 h-24 w-180 rounded-full" />
      <div className="mt-12">
        <ProductFeedSkeleton />
      </div>
    </div>
  );
}

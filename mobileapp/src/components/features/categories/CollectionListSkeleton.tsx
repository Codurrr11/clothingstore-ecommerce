import { Skeleton } from "@/components/ui/Skeleton";

const ROW_KEYS = ["a", "b", "c", "d", "e"];

export function CollectionListSkeleton() {
  return (
    <div aria-busy="true" aria-label="Loading collections" className="px-14">
      <Skeleton className="mt-20 h-16 w-160 rounded-full" />
      <Skeleton className="mt-6 h-10 w-190 rounded-full" />
      <div className="mt-12 flex gap-6 overflow-hidden">
        <Skeleton className="h-40 w-80 shrink-0 rounded-full" />
        <Skeleton className="h-40 w-100 shrink-0 rounded-full" />
        <Skeleton className="h-40 w-140 shrink-0 rounded-full" />
      </div>
      <Skeleton className="mt-16 h-14 w-90 rounded-full" />
      <div className="mt-12 flex flex-col gap-8">
        {ROW_KEYS.map((key) => (
          <Skeleton key={key} className="h-80 rounded-card" />
        ))}
      </div>
    </div>
  );
}

import { Skeleton } from "@/components/ui/Skeleton";

const ROW_KEYS = ["a", "b", "c"];

export function CartSkeleton() {
  return (
    <div aria-busy="true" aria-label="Loading your cart">
      <div className="flex flex-col gap-10">
        {ROW_KEYS.map((key) => (
          <Skeleton key={key} className="h-130 rounded-card" />
        ))}
      </div>
      <Skeleton className="mt-18 h-41 rounded-card" />
      <Skeleton className="mt-18 h-14 w-110 rounded-full" />
      <Skeleton className="mt-8 h-124 rounded-card" />
    </div>
  );
}

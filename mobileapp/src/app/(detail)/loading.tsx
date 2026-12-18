import { Skeleton } from "@/components/ui/Skeleton";

export default function DetailLoading() {
  return (
    <div aria-busy="true" aria-label="Loading" className="px-14 pt-[calc(var(--du)*12+env(safe-area-inset-top))]">
      <div className="flex items-center justify-between">
        <Skeleton className="size-40 rounded-full" />
        <Skeleton className="h-16 w-130 rounded-full" />
        <Skeleton className="size-40 rounded-full" />
      </div>
      <div className="mt-24 flex flex-col gap-12">
        <Skeleton className="h-90 rounded-card" />
        <Skeleton className="h-42 rounded-field" />
        <Skeleton className="h-42 rounded-field" />
        <Skeleton className="h-42 rounded-field" />
      </div>
    </div>
  );
}

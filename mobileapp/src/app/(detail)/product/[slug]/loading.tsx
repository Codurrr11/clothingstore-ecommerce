import { Skeleton } from "@/components/ui/Skeleton";

export default function ProductLoading() {
  return (
    <div aria-busy="true" aria-label="Loading saree">
      <div className="sticky-app-header bg-store-plum pt-[env(safe-area-inset-top)]">
        <div className="flex h-37 min-h-[44px] items-center justify-between px-14">
          <Skeleton className="size-25 rounded-full bg-surface/15!" />
          <Skeleton className="h-12 w-90 rounded-full bg-surface/15!" />
          <Skeleton className="size-25 rounded-full bg-surface/15!" />
        </div>
      </div>
      <Skeleton className="h-340 rounded-b-panel" />
      <div className="pt-18">
        <div className="rounded-panel border border-line bg-surface p-14">
          <Skeleton className="h-9 w-80 rounded-full" />
          <Skeleton className="mt-8 h-22 w-3/4 rounded-full" />
          <Skeleton className="mt-8 h-12 w-110 rounded-full" />
          <Skeleton className="mt-16 h-36 rounded-card" />
        </div>
        <Skeleton className="mt-18 h-104 rounded-card" />
      </div>
    </div>
  );
}

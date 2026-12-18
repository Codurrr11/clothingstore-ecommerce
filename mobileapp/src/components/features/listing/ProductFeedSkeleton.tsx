import { Skeleton } from "@/components/ui/Skeleton";

type CardSkeletonProps = {
  isTall: boolean;
};

function CardSkeleton({ isTall }: CardSkeletonProps) {
  return (
    <div className="rounded-card bg-surface">
      <Skeleton className={isTall ? "h-208 rounded-t-card rounded-b-none" : "h-124 rounded-t-card rounded-b-none"} />
      <div className="h-50 rounded-b-card border-x border-b border-gold-trim/35 px-7 pt-5">
        <Skeleton className="h-13 w-1/2 rounded-full" />
        <Skeleton className="mt-3 h-8 w-4/5 rounded-full" />
        <Skeleton className="mt-3 h-8 w-3/5 rounded-full" />
      </div>
    </div>
  );
}

export function ProductFeedSkeleton() {
  return (
    <div aria-busy="true" aria-label="Loading sarees" className="grid grid-cols-2 gap-x-12">
      <div className="flex flex-col gap-14">
        <CardSkeleton isTall={false} />
        <CardSkeleton isTall />
      </div>
      <div className="flex flex-col gap-14">
        <CardSkeleton isTall />
        <CardSkeleton isTall={false} />
      </div>
    </div>
  );
}

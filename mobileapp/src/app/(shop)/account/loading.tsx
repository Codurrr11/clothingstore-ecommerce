import { Skeleton } from "@/components/ui/Skeleton";

const ROW_KEYS = ["a", "b", "c", "d", "e"];

export default function AccountLoading() {
  return (
    <div aria-busy="true" aria-label="Loading profile" className="px-14 pt-[calc(var(--du)*20+env(safe-area-inset-top))]">
      <div className="flex flex-col items-center">
        <Skeleton className="size-96 rounded-avatar" />
        <Skeleton className="mt-14 h-22 w-170 rounded-full" />
        <Skeleton className="mt-8 h-20 w-150 rounded-full" />
      </div>
      <div className="mt-20 grid grid-cols-3 gap-8">
        <Skeleton className="h-100 rounded-card" />
        <Skeleton className="h-100 rounded-card" />
        <Skeleton className="h-100 rounded-card" />
      </div>
      <Skeleton className="mt-18 h-14 w-70 rounded-full" />
      <div className="mt-8 flex flex-col gap-8">
        {ROW_KEYS.map((key) => (
          <Skeleton key={key} className="h-52 rounded-field" />
        ))}
      </div>
    </div>
  );
}

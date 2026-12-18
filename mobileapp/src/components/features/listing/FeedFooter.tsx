import type { Ref } from "react";
import { Skeleton } from "@/components/ui/Skeleton";

type FeedFooterProps = {
  ref: Ref<HTMLButtonElement>;
  hasNextPage: boolean;
  isFetching: boolean;
  hasFailed: boolean;
  onLoadMore: () => void;
};

export function FeedFooter({ ref, hasNextPage, isFetching, hasFailed, onLoadMore }: FeedFooterProps) {
  if (isFetching) {
    return (
      <div aria-busy="true" aria-label="Loading more sarees" className="grid grid-cols-2 gap-x-12 pb-14">
        <Skeleton className="h-124 rounded-card" />
        <Skeleton className="h-124 rounded-card" />
      </div>
    );
  }

  if (!hasNextPage) {
    return null;
  }

  return (
    <div className="flex flex-col items-center gap-4 py-8">
      {hasFailed && <p className="text-caption text-ink-muted">Could not load more sarees.</p>}
      <button
        ref={ref}
        type="button"
        onClick={onLoadMore}
        className="h-44 rounded-full bg-mist px-24 text-label font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
      >
        {hasFailed ? "Try again" : "Load more"}
      </button>
    </div>
  );
}

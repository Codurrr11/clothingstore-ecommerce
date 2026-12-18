import { ArrowDownUp, ChevronDown } from "lucide-react";
import { Skeleton } from "@/components/ui/Skeleton";
import { SORT_OPTIONS } from "@/lib/constants";
import type { SortKey } from "@/types/catalog";

type FeedHeaderProps = {
  title: string;
  hasFilters: boolean;
  total: number | undefined;
  sort: SortKey;
  onSortChange: (sort: SortKey) => void;
  onClear: () => void;
};

export function FeedHeader({ title, hasFilters, total, sort, onSortChange, onClear }: FeedHeaderProps) {
  const sortLabel = SORT_OPTIONS.find(({ id }) => id === sort)?.label.replace(/^Price: /, "");

  return (
    <div className="mx-14 flex items-center justify-between gap-5 rounded-card border border-gold-trim/40 bg-surface px-7 py-4 shadow-soft">
      <div className="min-w-0 border-l-2 border-collection-line pl-6">
        <h1 className="font-display text-title leading-tight font-semibold wrap-anywhere text-store-plum-ink">{title}</h1>
        <div className="mt-2 flex flex-wrap items-center gap-x-6 gap-y-1">
          {total === undefined ? (
            <Skeleton className="h-11 w-45 rounded-full" />
          ) : (
            <p aria-live="polite" className="rounded-full bg-collection-cream px-4 py-1.5 text-micro leading-none font-medium text-collection-label tabular-nums">
              {total} {total === 1 ? "saree" : "sarees"}
            </p>
          )}
          {hasFilters && (
            <button
              type="button"
              onClick={onClear}
              className="min-h-[24px] text-chip font-medium text-store-plum-ink underline underline-offset-2 focus-visible:outline-2 focus-visible:outline-primary"
            >
              Clear
            </button>
          )}
        </div>
      </div>
      <div className="relative flex min-h-[36px] max-w-[54%] shrink-0 items-center gap-3 rounded-full border border-gold-trim bg-store-plum px-6 text-surface shadow-collection-card focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-collection-focus">
        <ArrowDownUp aria-hidden="true" className="size-10 shrink-0 text-collection-line" />
        <span aria-hidden="true" className="flex min-w-0 items-baseline gap-3 whitespace-nowrap">
          <span className="text-micro leading-none text-collection-cream">Sort by</span>
          <span className="truncate text-chip font-semibold">{sortLabel}</span>
        </span>
        <ChevronDown aria-hidden="true" className="size-9 shrink-0 text-collection-line" />
        <select
          aria-label="Sort sarees"
          value={sort}
          onChange={({ currentTarget }) => {
            const option = SORT_OPTIONS.find(({ id }) => id === currentTarget.value);
            if (option) onSortChange(option.id);
          }}
          className="absolute inset-x-0 top-1/2 h-full min-h-[44px] w-full -translate-y-1/2 cursor-pointer bg-surface text-store-plum-ink opacity-0 scheme-light"
        >
          {SORT_OPTIONS.map(({ id, label }) => (
            <option key={id} value={id} className="bg-surface text-store-plum-ink">{label}</option>
          ))}
        </select>
      </div>
    </div>
  );
}

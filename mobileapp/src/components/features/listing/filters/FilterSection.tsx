import { ChevronDown } from "lucide-react";
import type { ReactNode } from "react";

type FilterSectionProps = {
  title: string;
  selectedCount: number;
  children: ReactNode;
};

export function FilterSection({
  title,
  selectedCount,
  children,
}: FilterSectionProps) {
  return (
    <details open className="group rounded-card border border-line bg-surface">
      <summary className="flex min-h-[44px] cursor-pointer list-none items-center gap-6 rounded-card px-8 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary [&::-webkit-details-marker]:hidden">
        <span className="text-label font-semibold text-store-plum-ink">
          {title}
        </span>
        {selectedCount > 0 && (
          <span className="flex h-15 min-w-15 items-center justify-center rounded-full bg-collection-cream px-4 text-micro font-semibold text-collection-label">
            {selectedCount}
          </span>
        )}
        <ChevronDown
          strokeWidth={1.75}
          aria-hidden="true"
          className="ml-auto size-13 text-store-plum-ink transition-transform duration-200 group-open:rotate-180 motion-reduce:transition-none"
        />
      </summary>
      <div className="border-t border-line/75 px-6 pt-5 pb-6">{children}</div>
    </details>
  );
}

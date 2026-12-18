import { SlidersHorizontal } from "lucide-react";
import { useFilterPanelStore } from "@/store/filter-panel";

export function FilterEdgeButton() {
  const openFilters = useFilterPanelStore(({ open }) => open);

  return (
    <button
      type="button"
      onClick={openFilters}
      aria-haspopup="dialog"
      aria-label="Open side filters"
      className="pointer-events-auto sticky top-[42dvh] grid h-[76px] w-full place-items-center rounded-full text-surface focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-collection-focus"
    >
      <span aria-hidden="true" className="flex h-full w-[30px] flex-col items-center justify-center gap-1.5 rounded-full border border-gold-trim/60 bg-store-plum shadow-soft">
        <SlidersHorizontal className="size-[15px] shrink-0" />
        <span className="text-[10px] leading-none font-semibold tracking-[0.08em] uppercase [writing-mode:vertical-rl]">Filter</span>
      </span>
    </button>
  );
}

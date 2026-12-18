import { useState } from "react";
import { FILTER_PREVIEW_COUNT } from "@/lib/constants";
import type { FacetOption } from "@/types/catalog";
import { FilterOptionRow } from "./FilterOptionRow";

type OptionListFilterProps = {
  label: string;
  options: FacetOption[];
  selected: string[];
  onToggle: (id: string) => void;
};

/** Flat checkbox list that shows the most common options first and expands on demand. */
export function OptionListFilter({
  label,
  options,
  selected,
  onToggle,
}: OptionListFilterProps) {
  const [isExpanded, setIsExpanded] = useState(false);
  const hiddenCount = options.length - FILTER_PREVIEW_COUNT;
  const visible = isExpanded ? options : options.slice(0, FILTER_PREVIEW_COUNT);

  return (
    <>
      <ul className="flex flex-col">
        {visible.map(({ id, label: optionLabel, count, swatch }) => (
          <FilterOptionRow
            key={id}
            id={id}
            label={optionLabel}
            count={count}
            swatch={swatch}
            state={selected.includes(id)}
            onToggle={onToggle}
          />
        ))}
      </ul>
      {hiddenCount > 0 && (
        <button
          type="button"
          onClick={() => setIsExpanded((current) => !current)}
          aria-expanded={isExpanded}
          className="mt-4 ml-4 min-h-36 text-chip font-semibold underline underline-offset-2 focus-visible:outline-2 focus-visible:outline-primary"
        >
          {isExpanded
            ? `Show fewer ${label}`
            : `Show all ${options.length} ${label}`}
        </button>
      )}
    </>
  );
}

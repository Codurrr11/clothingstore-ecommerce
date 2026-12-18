import { Minus, Plus } from "lucide-react";
import { useCallback, useId, useState } from "react";
import type { CheckState } from "@/components/ui/CheckboxMark";
import type { CategoryFacet } from "@/types/catalog";
import { FilterOptionRow } from "./FilterOptionRow";

type CategoryTreeFilterProps = {
  categories: CategoryFacet[];
  selected: string[];
  onChange: (update: (cats: string[]) => string[]) => void;
};

function getMainState(main: CategoryFacet, selected: string[]): CheckState {
  if (selected.includes(main.id)) {
    return true;
  }
  return main.children.some(({ id }) => selected.includes(id))
    ? "mixed"
    : false;
}

/** Ticking a main covers all its collections; ticking every collection collapses back to the main. */
export function CategoryTreeFilter({
  categories,
  selected,
  onChange,
}: CategoryTreeFilterProps) {
  const listId = useId();
  const [expandedIds, setExpandedIds] = useState<Set<string>>(() => new Set());

  function toggleExpanded(id: string) {
    setExpandedIds((current) => {
      const next = new Set(current);
      if (next.has(id)) next.delete(id);
      else next.add(id);
      return next;
    });
  }

  const handleMain = useCallback(
    (mainId: string) => {
      const main = categories.find(({ id }) => id === mainId);
      if (!main) {
        return;
      }
      onChange((current) => {
        const withoutMain = current.filter(
          (id) => id !== mainId && !id.startsWith(`${mainId}.`),
        );
        return current.includes(mainId)
          ? withoutMain
          : [...withoutMain, mainId];
      });
    },
    [categories, onChange],
  );

  const handleSub = useCallback(
    (subId: string) => {
      const [mainId] = subId.split(".");
      const main = categories.find(({ id }) => id === mainId);
      if (!main) {
        return;
      }
      const siblings = main.children.map(({ id }) => id);
      onChange((current) => {
        const ticked = current.includes(mainId)
          ? siblings
          : siblings.filter((id) => current.includes(id));
        const next = ticked.includes(subId)
          ? ticked.filter((id) => id !== subId)
          : [...ticked, subId];
        const others = current.filter(
          (id) => id !== mainId && !id.startsWith(`${mainId}.`),
        );
        return next.length === siblings.length
          ? [...others, mainId]
          : [...others, ...next];
      });
    },
    [categories, onChange],
  );

  return (
    <ul className="flex flex-col gap-5">
      {categories.map((main) => {
        const mainState = getMainState(main, selected);
        const hasChildren = main.children.length > 0;
        const isExpanded = expandedIds.has(main.id);
        const childrenId = `${listId}-${main.id}`;
        const ToggleIcon = isExpanded ? Minus : Plus;
        return (
          <FilterOptionRow
            key={main.id}
            id={main.id}
            label={main.label}
            count={main.count}
            state={mainState}
            isEmphasised
            onToggle={handleMain}
            action={hasChildren && (
              <button
                type="button"
                onClick={() => toggleExpanded(main.id)}
                aria-expanded={isExpanded}
                aria-controls={childrenId}
                aria-label={`${isExpanded ? "Hide" : "Show"} ${main.label} subcategories`}
                className="grid min-h-[44px] w-[44px] shrink-0 place-items-center rounded-field border border-gold-trim/40 bg-mist/75 text-store-plum-ink hover:bg-collection-cream focus-visible:outline-2 focus-visible:outline-primary aria-expanded:bg-collection-cream"
              >
                <ToggleIcon aria-hidden="true" strokeWidth={2} className="size-13" />
              </button>
            )}
          >
            {hasChildren && (
              <ul id={childrenId} hidden={!isExpanded}>
                {isExpanded && main.children.map((sub) => (
                  <FilterOptionRow
                    key={sub.id}
                    id={sub.id}
                    label={sub.label}
                    count={sub.count}
                    state={mainState === true || selected.includes(sub.id)}
                    isNested
                    onToggle={handleSub}
                  />
                ))}
              </ul>
            )}
          </FilterOptionRow>
        );
      })}
    </ul>
  );
}

import { memo, type ReactNode } from "react";
import { CheckboxMark, type CheckState } from "@/components/ui/CheckboxMark";
import { cn } from "@/lib/cn";

type FilterOptionRowProps = {
  id: string;
  label: string;
  count: number;
  state: CheckState;
  swatch?: string[];
  isNested?: boolean;
  isEmphasised?: boolean;
  onToggle: (id: string) => void;
  action?: ReactNode;
  children?: ReactNode;
};

export const FilterOptionRow = memo(function FilterOptionRow({
  id,
  label,
  count,
  state,
  swatch,
  isNested = false,
  isEmphasised = false,
  onToggle,
  action,
  children,
}: FilterOptionRowProps) {
  const isUnavailable = count === 0 && !state;
  return (
    <li className={cn("relative", isNested && "pl-15")}>
      {isNested && (
        <span
          aria-hidden="true"
          className="absolute top-0 left-6 h-1/2 w-6 rounded-bl-[calc(var(--du)*4)] border-b border-l border-gold-trim/45"
        />
      )}
      <div className="flex gap-3">
        <button
          type="button"
          role="checkbox"
          aria-checked={state}
          disabled={isUnavailable}
          onClick={() => onToggle(id)}
          className={cn(
            "flex min-h-[44px] min-w-0 flex-1 items-center gap-6 rounded-field px-5 text-left transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-primary disabled:pointer-events-none disabled:opacity-40 motion-reduce:transition-none",
            state ? "bg-collection-cream/75 text-store-plum-ink hover:bg-collection-cream" : "hover:bg-mist",
            isEmphasised && !state && "bg-mist/75",
          )}
        >
          <CheckboxMark state={state} />
          {swatch && swatch.length > 0 && (
            <span
              aria-hidden="true"
              className="size-16 shrink-0 rounded-full ring-1 ring-line"
              style={{
                background: `linear-gradient(135deg, ${swatch[0]} 50%, ${swatch[1] ?? swatch[0]} 50%)`,
              }}
            />
          )}
          <span
            className={cn(
              "min-w-0 flex-1 text-caption wrap-anywhere",
              isEmphasised && "font-semibold text-store-plum-ink",
              !isEmphasised && state && "font-medium",
            )}
          >
            {label}
          </span>
          <span className={cn("min-w-18 shrink-0 rounded-full px-3 py-1 text-center text-micro leading-none tabular-nums", state ? "bg-surface text-collection-label" : "bg-mist text-ink-muted", isEmphasised && !state && "bg-surface!")}>{count}</span>
        </button>
        {action}
      </div>
      {children}
    </li>
  );
});

import { cn } from "@/lib/cn";

type ChoiceChipsProps<T extends string> = {
  label: string;
  options: { id: T; label: string }[];
  value: T;
  onChange: (value: T) => void;
  compact?: boolean;
};

/** Single-choice pill group for forms (gender, address label). */
export function ChoiceChips<T extends string>({ label, options, value, onChange, compact = false }: ChoiceChipsProps<T>) {
  return (
    <fieldset>
      <legend className={cn("text-label", compact ? "font-semibold text-store-plum-ink" : "font-medium")}>{label}</legend>
      <div role="radiogroup" aria-label={label} className={cn("mt-6", compact ? "grid grid-cols-2 gap-5" : "flex flex-wrap gap-8")}>
        {options.map((option) => {
          const isSelected = option.id === value;
          return (
            <button
              key={option.id}
              type="button"
              role="radio"
              aria-checked={isSelected}
              onClick={() => onChange(option.id)}
              className={cn(
                "relative font-medium transition-colors duration-150 ease-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary motion-reduce:transition-none",
                compact
                  ? "min-h-[44px] rounded-field border px-5 py-3 text-chip leading-snug"
                  : "h-34 rounded-full px-16 text-label after:absolute after:inset-x-0 after:-inset-y-5",
                compact && (isSelected ? "border-gold-trim bg-store-plum font-semibold text-surface" : "border-line bg-surface text-store-plum-ink hover:bg-collection-cream"),
                !compact && (isSelected ? "bg-primary text-surface" : "bg-mist text-ink-muted"),
              )}
            >
              {option.label}
            </button>
          );
        })}
      </div>
    </fieldset>
  );
}

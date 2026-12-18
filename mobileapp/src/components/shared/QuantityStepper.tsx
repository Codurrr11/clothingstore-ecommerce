import { Minus, Plus } from "lucide-react";
import { cn } from "@/lib/cn";

type QuantityStepperProps = {
  value: number;
  max: number;
  /** Lowest allowed value; at 0 the minus button removes the item. */
  min?: number;
  label: string;
  className?: string;
  size?: "standard" | "small" | "compact";
  incrementTone?: "primary" | "maroon";
  isDisabled?: boolean;
  onChange: (value: number) => void;
};

const STEP_BUTTON =
  "relative flex items-center justify-center rounded-full transition-[transform,background-color] duration-150 ease-brand after:absolute focus-visible:outline-2 focus-visible:outline-primary active:scale-[.88] disabled:opacity-35 motion-reduce:transition-none";

export function QuantityStepper({ value, max, min = 0, label, className, size = "standard", incrementTone = "primary", isDisabled, onChange }: QuantityStepperProps) {
  const isStandard = size === "standard";
  const stepClass = cn(
    STEP_BUTTON,
    isStandard ? "size-28 after:-inset-8" : "after:-inset-x-6 after:top-1/2 after:h-[44px] after:-translate-y-1/2",
    size === "compact" && "size-[calc(var(--du)*15.6)]",
    size === "small" && "size-21",
  );
  const iconClass = { compact: "size-10", small: "size-11", standard: "size-13" }[size];

  return (
    <div role="group" aria-label={`Quantity for ${label}`} className={cn("flex items-center rounded-full bg-surface", isStandard ? "gap-4 p-2" : "w-[calc(var(--du)*72+3px)] justify-between p-1", className)}>
      <button
        type="button"
        onClick={() => onChange(value - 1)}
        disabled={isDisabled || value <= min}
        aria-label={min === 0 && value === 1 ? `Remove ${label}` : "Decrease quantity"}
        className={cn(stepClass, "text-ink hover:bg-mist")}
      >
        <Minus strokeWidth={2} aria-hidden="true" className={iconClass} />
      </button>
      <span aria-live="polite" className={cn("text-center font-semibold tabular-nums", isStandard ? "min-w-14 text-label" : "min-w-12 text-caption leading-none")}>
        {value}
      </span>
      <button
        type="button"
        onClick={() => onChange(value + 1)}
        disabled={isDisabled || value >= max}
        aria-label="Increase quantity"
        className={cn(stepClass, "text-surface", incrementTone === "maroon" ? "bg-maroon hover:bg-maroon" : "bg-primary hover:bg-primary")}
      >
        <Plus strokeWidth={2} aria-hidden="true" className={iconClass} />
      </button>
    </div>
  );
}

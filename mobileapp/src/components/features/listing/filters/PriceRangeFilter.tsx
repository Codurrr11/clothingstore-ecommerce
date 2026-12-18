import { PRICE_FILTER } from "@/lib/constants";
import { formatPrice } from "@/lib/format";

type PriceRangeFilterProps = {
  min: number;
  max: number;
  onChange: (min: number, max: number) => void;
};

const THUMB_CLASS =
  "pointer-events-none absolute inset-x-0 top-0 h-full w-full appearance-none bg-transparent focus-visible:z-10 focus-visible:outline-none [&::-moz-range-thumb]:pointer-events-auto [&::-moz-range-thumb]:size-22 [&::-moz-range-thumb]:cursor-grab [&::-moz-range-thumb]:rounded-full [&::-moz-range-thumb]:border-2 [&::-moz-range-thumb]:border-primary [&::-moz-range-thumb]:bg-surface [&::-webkit-slider-thumb]:pointer-events-auto [&::-webkit-slider-thumb]:size-22 [&::-webkit-slider-thumb]:cursor-grab [&::-webkit-slider-thumb]:appearance-none [&::-webkit-slider-thumb]:rounded-full [&::-webkit-slider-thumb]:border-2 [&::-webkit-slider-thumb]:border-primary [&::-webkit-slider-thumb]:bg-surface [&::-webkit-slider-thumb]:shadow-soft focus-visible:[&::-moz-range-thumb]:ring-4 focus-visible:[&::-moz-range-thumb]:ring-accent focus-visible:[&::-webkit-slider-thumb]:ring-4 focus-visible:[&::-webkit-slider-thumb]:ring-accent";

function toPercent(value: number): number {
  return (
    ((value - PRICE_FILTER.min) / (PRICE_FILTER.max - PRICE_FILTER.min)) * 100
  );
}

function formatBound(value: number): string {
  return value >= PRICE_FILTER.max
    ? `${formatPrice(value)}+`
    : formatPrice(value);
}

/** Two native range inputs on one track: keyboard and screen-reader friendly out of the box. */
export function PriceRangeFilter({
  min,
  max,
  onChange,
}: PriceRangeFilterProps) {
  return (
    <div className="px-4">
      <div className="flex items-center justify-between">
        <span className="rounded-full bg-mist px-9 py-4 text-caption font-semibold tabular-nums">
          {formatBound(min)}
        </span>
        <span aria-hidden="true" className="h-px w-20 bg-line" />
        <span className="rounded-full bg-mist px-9 py-4 text-caption font-semibold tabular-nums">
          {formatBound(max)}
        </span>
      </div>
      <div className="relative mt-7 h-28">
        <div aria-hidden="true" className="pointer-events-none absolute inset-x-11 top-1/2 h-4 -translate-y-1/2 rounded-full bg-line">
          <div
            className="absolute inset-y-0 rounded-full bg-primary"
            style={{
              left: `${toPercent(min)}%`,
              right: `${100 - toPercent(max)}%`,
            }}
          />
        </div>
        <input
          type="range"
          aria-label="Minimum price"
          aria-valuetext={formatBound(min)}
          min={PRICE_FILTER.min}
          max={PRICE_FILTER.max}
          step={PRICE_FILTER.step}
          value={min}
          onChange={({ target }) =>
            onChange(
              Math.min(Number(target.value), max - PRICE_FILTER.step),
              max,
            )
          }
          className={THUMB_CLASS}
        />
        <input
          type="range"
          aria-label="Maximum price"
          aria-valuetext={formatBound(max)}
          min={PRICE_FILTER.min}
          max={PRICE_FILTER.max}
          step={PRICE_FILTER.step}
          value={max}
          onChange={({ target }) =>
            onChange(
              min,
              Math.max(Number(target.value), min + PRICE_FILTER.step),
            )
          }
          className={THUMB_CLASS}
        />
      </div>
      <p className="mt-3 text-micro text-ink-muted">
        Drag to set your range
      </p>
    </div>
  );
}

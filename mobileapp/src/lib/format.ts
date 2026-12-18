const priceFormatter = new Intl.NumberFormat("en-IN", {
  style: "currency",
  currency: "INR",
  minimumFractionDigits: 0,
  maximumFractionDigits: 2,
});

export function formatPrice(amount: number): string {
  return priceFormatter.format(amount);
}

const dateFormatter = new Intl.DateTimeFormat("en-IN", { day: "numeric", month: "short", year: "numeric" });

/** "31 Mar 2027". */
export function formatDate(iso: string): string {
  return dateFormatter.format(new Date(iso));
}

export function formatRating(rating: number): string {
  return rating.toFixed(1);
}

const relativeFormatter = new Intl.RelativeTimeFormat("en-IN", { numeric: "auto" });

const RELATIVE_STEPS: { unit: Intl.RelativeTimeFormatUnit; ms: number }[] = [
  { unit: "day", ms: 24 * 60 * 60 * 1000 },
  { unit: "hour", ms: 60 * 60 * 1000 },
  { unit: "minute", ms: 60 * 1000 },
];

/** "2 hours ago", "yesterday", "just now". */
export function formatRelativeTime(iso: string, now: number): string {
  const elapsed = new Date(iso).getTime() - now;
  const step = RELATIVE_STEPS.find(({ ms }) => Math.abs(elapsed) >= ms);
  return step ? relativeFormatter.format(Math.round(elapsed / step.ms), step.unit) : "just now";
}

import { Search } from "lucide-react";
import type { ChangeEvent, FormEvent, ReactNode } from "react";
import { cn } from "@/lib/cn";

type SearchFieldProps = {
  value: string;
  onChange: (event: ChangeEvent<HTMLInputElement>) => void;
  onSubmit: (event: FormEvent<HTMLFormElement>) => void;
  submitLabel?: string;
  children?: ReactNode;
  className?: string;
};

export function SearchField({ value, onChange, onSubmit, submitLabel, children, className }: SearchFieldProps) {
  const icon = <Search strokeWidth={1.75} aria-hidden="true" className="size-17 shrink-0 text-ink" />;

  return (
    <form
      role="search"
      onSubmit={onSubmit}
      className={cn(
        "flex h-42 min-w-0 flex-1 items-center rounded-full border border-line bg-surface pr-4 pl-14 shadow-soft focus-within:outline-2 focus-within:outline-primary",
        className,
      )}
    >
      {submitLabel ? (
        <button type="submit" aria-label={submitLabel} className="relative shrink-0 rounded-full after:absolute after:-inset-x-7 after:-inset-y-10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
          {icon}
        </button>
      ) : icon}
      <input
        type="search"
        value={value}
        onChange={onChange}
        enterKeyHint="search"
        placeholder="Search sarees, fabrics, or styles"
        aria-label="Search sarees"
        className="no-search-clear ml-8 w-full min-w-0 bg-transparent text-[max(16px,var(--text-label))] text-ink outline-none placeholder:text-ink-muted"
      />
      {children}
    </form>
  );
}

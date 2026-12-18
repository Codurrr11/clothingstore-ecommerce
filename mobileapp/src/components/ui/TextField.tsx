import { type ComponentProps, type ReactNode, useId } from "react";
import { cn } from "@/lib/cn";

type TextFieldProps = ComponentProps<"input"> & {
  label: string;
  error?: string;
  trailing?: ReactNode;
  inputClassName?: string;
};

export const FIELD_CLASS =
  "w-full rounded-field bg-mist px-12 text-[max(16px,var(--text-label))] text-ink outline-none placeholder:text-ink-muted/70 focus-visible:ring-2 focus-visible:ring-primary aria-invalid:ring-2 aria-invalid:ring-danger";

export function TextField({ label, error, trailing, className, inputClassName, id, ...inputProps }: TextFieldProps) {
  const fallbackId = useId();
  const inputId = id ?? fallbackId;
  const errorId = `${inputId}-error`;

  return (
    <div className={className}>
      <label htmlFor={inputId} className="text-label font-medium">
        {label}
      </label>
      <div className="relative mt-6">
        <input
          id={inputId}
          aria-invalid={error ? true : undefined}
          aria-describedby={error ? errorId : undefined}
          className={cn(FIELD_CLASS, "h-42", trailing && "pr-44", inputClassName)}
          {...inputProps}
        />
        {trailing && <div className="absolute inset-y-0 right-4 flex items-center">{trailing}</div>}
      </div>
      {error && (
        <p id={errorId} className="mt-4 text-chip text-danger">
          {error}
        </p>
      )}
    </div>
  );
}

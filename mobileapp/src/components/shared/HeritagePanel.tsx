import type { ReactNode } from "react";
import { cn } from "@/lib/cn";

type HeritagePanelProps = {
  children: ReactNode;
  className?: string;
};

/** Plum panel with a fine gold frame and soft glow for the app's ceremonial moments. */
export function HeritagePanel({ children, className }: HeritagePanelProps) {
  return (
    <div
      className={cn(
        "relative overflow-hidden rounded-panel bg-store-plum px-24 text-center text-surface",
        className,
      )}
    >
      <span
        aria-hidden="true"
        className="pointer-events-none absolute inset-x-10 top-10 bottom-10 rounded-[calc(var(--du)*22)] border border-accent/25"
      />
      <span
        aria-hidden="true"
        className="pointer-events-none absolute -top-60 left-1/2 size-200 -translate-x-1/2 rounded-full bg-accent/10 blur-3xl"
      />
      <div className="relative">{children}</div>
    </div>
  );
}

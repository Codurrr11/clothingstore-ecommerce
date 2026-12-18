"use client";

import { Check, type LucideIcon } from "lucide-react";
import { useEffect, useRef } from "react";
import { cn } from "@/lib/cn";

export type CategoryTab = {
  id: string;
  label: string;
  isActive: boolean;
  onSelect: () => void;
  /** With an icon the tab includes an icon disc and optional count. */
  icon?: LucideIcon;
  count?: number;
};

type CategoryTabRowProps = {
  ariaLabel: string;
  tabs: CategoryTab[];
  className?: string;
  variant?: "default" | "catalog";
};

const BASE_TAB =
  "relative flex shrink-0 items-center rounded-full font-medium transition-[background-color,color,border-color,transform] duration-200 ease-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary active:scale-[.97] motion-reduce:transition-none";

export function CategoryTabRow({ ariaLabel, tabs, className, variant = "default" }: CategoryTabRowProps) {
  const rowRef = useRef<HTMLDivElement>(null);
  const activeId = tabs.find(({ isActive }) => isActive)?.id;
  const isCatalog = variant === "catalog";

  // Keeps the selected chip in view, including when a shared link opens on one far along the row.
  useEffect(() => {
    const row = rowRef.current;
    const activeTab = row?.querySelector('[aria-pressed="true"]');
    if (!row || !(activeTab instanceof HTMLElement)) {
      return;
    }
    const prefersStill = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    row.scrollTo({
      left: activeTab.offsetLeft - (row.clientWidth - activeTab.offsetWidth) / 2,
      behavior: prefersStill ? "auto" : "smooth",
    });
  }, [activeId]);

  return (
    <div
      ref={rowRef}
      role="group"
      aria-label={ariaLabel}
      className={cn("no-scrollbar relative flex overflow-x-auto", isCatalog ? "gap-5 overscroll-x-contain px-8 py-4" : "gap-6 px-14 py-2", className)}
    >
      {tabs.map(({ id, label, isActive, onSelect, icon: Icon, count }) =>
        Icon ? (
          <button
            key={id}
            type="button"
            aria-pressed={isActive}
            onClick={onSelect}
            className={cn(
              BASE_TAB,
              "h-[max(36px,calc(var(--du)*31))] gap-5 border pr-8 pl-4 text-chip after:absolute after:inset-x-0 after:top-1/2 after:h-[44px] after:-translate-y-1/2",
              isCatalog && "h-[max(36px,calc(var(--du)*27))] gap-4 font-semibold",
              isActive
                ? isCatalog ? "border-gold-trim bg-store-plum text-surface" : "border-primary bg-primary text-surface"
                : isCatalog ? "border-line bg-surface text-store-plum-ink hover:bg-collection-cream" : "border-line bg-surface text-ink",
            )}
          >
            <span
              className={cn(
                "flex size-[max(24px,calc(var(--du)*23))] items-center justify-center rounded-full transition-colors duration-200 ease-brand motion-reduce:transition-none",
                isCatalog && "size-[max(22px,calc(var(--du)*19))]",
                isCatalog ? "bg-collection-cream text-store-plum-ink" : isActive ? "bg-accent text-ink" : "bg-mist text-ink",
              )}
            >
              <Icon strokeWidth={1.75} aria-hidden="true" className="size-[max(13px,calc(var(--du)*12))]" />
            </span>
            {label}
            {count !== undefined && (
              <span
                className={cn(
                  "flex h-[max(16px,calc(var(--du)*15))] min-w-[max(16px,calc(var(--du)*15))] items-center justify-center rounded-full px-3 text-[clamp(10px,calc(var(--du)*8),12px)] font-semibold tabular-nums",
                  isActive ? "bg-surface/15 text-accent" : "bg-mist text-ink-muted",
                )}
              >
                {count}
              </span>
            )}
          </button>
        ) : (
          <button
            key={id}
            type="button"
            aria-pressed={isActive}
            onClick={onSelect}
            className={cn(
              BASE_TAB,
              isCatalog
                ? "h-[max(32px,calc(var(--du)*24))] gap-3 border px-8 text-chip after:absolute after:inset-x-0 after:top-1/2 after:h-[44px] after:-translate-y-1/2"
                : "h-26 px-12 text-chip after:absolute after:-inset-y-9 after:inset-x-0",
              isActive
                ? isCatalog ? "border-gold-trim/75 bg-collection-cream font-semibold text-store-plum-ink" : "bg-primary text-surface"
                : isCatalog ? "border-line bg-surface text-ink-muted hover:bg-mist" : "bg-mist text-ink-muted",
            )}
          >
            {isCatalog && isActive && <Check aria-hidden="true" className="size-10" />}
            {label}
          </button>
        ),
      )}
    </div>
  );
}

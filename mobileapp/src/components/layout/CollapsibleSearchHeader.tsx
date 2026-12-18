"use client";

import { type ReactNode, useEffect, useRef, useState } from "react";
import { cn } from "@/lib/cn";

const SCROLL_THRESHOLD = 10;

export function CollapsibleSearchHeader({ children, search, className }: {
  children: ReactNode;
  search: ReactNode;
  className: string;
}) {
  const searchRow = useRef<HTMLDivElement>(null);
  const [isHidden, setIsHidden] = useState(false);

  useEffect(() => {
    let checkpoint = Math.max(0, window.scrollY);

    function updateSearchVisibility() {
      const scrollTop = window.scrollY;
      const page = document.scrollingElement;
      if (page && scrollTop > page.scrollHeight - page.clientHeight) return;

      if (scrollTop <= SCROLL_THRESHOLD) {
        checkpoint = Math.max(0, scrollTop);
        setIsHidden(false);
        return;
      }

      const distance = scrollTop - checkpoint;
      if (Math.abs(distance) < SCROLL_THRESHOLD) return;
      checkpoint = scrollTop;
      setIsHidden(distance > 0 && !searchRow.current?.contains(document.activeElement));
    }

    window.addEventListener("scroll", updateSearchVisibility, { passive: true });
    return () => window.removeEventListener("scroll", updateSearchVisibility);
  }, []);

  return (
    <header className="sticky-app-header pointer-events-none drop-shadow-[0_6px_8px_#42174835]">
      <div className={cn(
        className,
        // Keep the page's layout height stable as the sticky header gets shorter visually.
        "transition-[clip-path] duration-180 ease-out motion-reduce:transition-none",
        isHidden
          ? "[clip-path:inset(0_0_calc(var(--du)*8+var(--catalog-search-height))_0_round_0_0_26px_26px)]"
          : "[clip-path:inset(0_round_0_0_26px_26px)]",
      )}>
        <div className="pointer-events-auto">{children}</div>
        <div ref={searchRow} inert={isHidden} className={cn("mt-8 flex", !isHidden && "pointer-events-auto")}>
          {search}
        </div>
      </div>
    </header>
  );
}

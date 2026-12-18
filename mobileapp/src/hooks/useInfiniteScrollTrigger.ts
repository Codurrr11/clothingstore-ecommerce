"use client";

import { useCallback, useEffect, useRef } from "react";

const PREFETCH_MARGIN = "100% 0px";

type UseInfiniteScrollTriggerParams = {
  isEnabled: boolean;
  onTrigger: () => void;
};

export function useInfiniteScrollTrigger({ isEnabled, onTrigger }: UseInfiniteScrollTriggerParams) {
  const latestOnTrigger = useRef(onTrigger);

  useEffect(() => {
    latestOnTrigger.current = onTrigger;
  }, [onTrigger]);

  return useCallback(
    (node: HTMLElement | null) => {
      if (!node || !isEnabled || typeof IntersectionObserver === "undefined") {
        return;
      }
      const observer = new IntersectionObserver(
        ([entry]) => {
          if (entry.isIntersecting) {
            latestOnTrigger.current();
          }
        },
        { rootMargin: PREFETCH_MARGIN },
      );
      observer.observe(node);
      return () => observer.disconnect();
    },
    [isEnabled],
  );
}

"use client";

import { useCallback, useRef, useState } from "react";

/** Tracks which slide of a horizontal scroll-snap track is showing and scrolls to any slide. */
export function useSnapCarousel(initialIndex = 0) {
  const trackRef = useRef<HTMLDivElement>(null);
  const [activeIndex, setActiveIndex] = useState(initialIndex);

  const handleScroll = useCallback(() => {
    const track = trackRef.current;
    if (track && track.clientWidth > 0) {
      setActiveIndex(Math.round(track.scrollLeft / track.clientWidth));
    }
  }, []);

  const scrollTo = useCallback((index: number, behavior: ScrollBehavior = "smooth") => {
    const track = trackRef.current;
    if (!track) {
      return;
    }
    const prefersStill = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    track.scrollTo({ left: index * track.clientWidth, behavior: prefersStill ? "auto" : behavior });
  }, []);

  return { trackRef, activeIndex, handleScroll, scrollTo };
}

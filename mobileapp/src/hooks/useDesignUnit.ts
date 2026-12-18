"use client";

import { useSyncExternalStore } from "react";
import { APP_MAX_WIDTH, DESIGN_FRAME_WIDTH } from "@/lib/constants";

const SERVER_VIEWPORT_WIDTH = 390;

function subscribe(onChange: () => void): () => void {
  window.addEventListener("resize", onChange);
  return () => window.removeEventListener("resize", onChange);
}

function toDesignUnit(viewportWidth: number): number {
  return Math.min(viewportWidth, APP_MAX_WIDTH) / DESIGN_FRAME_WIDTH;
}

/** The JS twin of the --du CSS variable, for layout maths that CSS cannot do. */
export function useDesignUnit(): number {
  return useSyncExternalStore(
    subscribe,
    () => toDesignUnit(window.innerWidth),
    () => toDesignUnit(SERVER_VIEWPORT_WIDTH),
  );
}

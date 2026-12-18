"use client";

import { useCartStore } from "@/store/cart";
import { usePersistHydrated } from "./usePersistHydrated";

export function useCartHydrated(): boolean {
  return usePersistHydrated(useCartStore);
}

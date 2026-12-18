import { create } from "zustand";
import { persist } from "zustand/middleware";

type CartState = {
  quantities: Record<string, number>;
  additions: number;
  addItem: (productId: string, maxQuantity: number, quantity?: number) => void;
  setQuantity: (productId: string, quantity: number) => void;
  removeItem: (productId: string) => void;
  clear: () => void;
};

function without(quantities: Record<string, number>, productId: string): Record<string, number> {
  return Object.fromEntries(Object.entries(quantities).filter(([id]) => id !== productId));
}

export const useCartStore = create<CartState>()(
  persist(
    (set) => ({
      quantities: {},
      additions: 0,
      addItem: (productId, maxQuantity, quantity = 1) =>
        set((state) => {
          const current = state.quantities[productId] ?? 0;
          const next = Math.min(current + quantity, maxQuantity);
          if (next <= current) return state;
          return { quantities: { ...state.quantities, [productId]: next }, additions: state.additions + 1 };
        }),
      setQuantity: (productId, quantity) =>
        set(({ quantities }) => ({
          quantities: quantity > 0 ? { ...quantities, [productId]: quantity } : without(quantities, productId),
        })),
      removeItem: (productId) => set(({ quantities }) => ({ quantities: without(quantities, productId) })),
      clear: () => set({ quantities: {} }),
    }),
    { name: "rk-cart", partialize: ({ quantities }) => ({ quantities }) },
  ),
);

export function selectCartCount({ quantities }: CartState): number {
  return Object.values(quantities).reduce((total, quantity) => total + quantity, 0);
}

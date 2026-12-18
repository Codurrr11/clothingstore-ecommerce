import { create } from "zustand";

type FilterPanelState = {
  isOpen: boolean;
  open: () => void;
  close: () => void;
};

/** Lets the edge tab and the search bar both open the one filter drawer. */
export const useFilterPanelStore = create<FilterPanelState>()((set) => ({
  isOpen: false,
  open: () => set({ isOpen: true }),
  close: () => set({ isOpen: false }),
}));

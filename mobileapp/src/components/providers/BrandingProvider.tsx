"use client";

import { createContext, type ReactNode, useContext } from "react";

const LogoContext = createContext("");

export function BrandingProvider({ logo, children }: { logo: string; children: ReactNode }) {
  return <LogoContext.Provider value={logo}>{children}</LogoContext.Provider>;
}

export function useStoreLogo() {
  return useContext(LogoContext);
}

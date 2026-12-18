import type { ReactNode } from "react";
import { BottomNav } from "@/components/layout/BottomNav";
import { QueryProvider } from "@/components/providers/QueryProvider";

type ShopLayoutProps = {
  children: ReactNode;
};

export default function ShopLayout({ children }: ShopLayoutProps) {
  return (
    <QueryProvider>
      <div className="design-scale pb-110 [--shop-nav-bottom:max(6px,env(safe-area-inset-bottom))] [--shop-nav-height:clamp(52px,calc(var(--du)*41),58px)]">
        {children}
        <BottomNav />
      </div>
    </QueryProvider>
  );
}

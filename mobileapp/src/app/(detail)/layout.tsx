import type { ReactNode } from "react";
import { QueryProvider } from "@/components/providers/QueryProvider";

type DetailLayoutProps = {
  children: ReactNode;
};

/** Full-screen flows (product, checkout, tracking, assistant) that replace the bottom nav with their own actions. */
export default function DetailLayout({ children }: DetailLayoutProps) {
  return (
    <QueryProvider>
      <div className="design-scale">{children}</div>
    </QueryProvider>
  );
}

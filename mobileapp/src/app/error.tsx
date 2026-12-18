"use client";

import { AppErrorPage } from "@/components/shared/AppErrorPage";

export default function AppError({ reset }: { reset: () => void }) {
  return <AppErrorPage code={500} title="Something went wrong" message="Try loading this page again." retry={reset} />;
}

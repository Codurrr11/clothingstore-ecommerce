import { Sparkles } from "lucide-react";
import Link from "next/link";
import { ROUTES } from "@/lib/constants";

export function TrySearchButton() {
  return (
    <Link
      href={ROUTES.assistant}
      className="fixed right-[max(calc(var(--du)*16),calc(50vw-var(--app-max-w)/2+var(--du)*16))] bottom-[calc(var(--shop-nav-bottom)+var(--shop-nav-height)+8px)] z-30 flex h-30 animate-rise items-center gap-4 rounded-full border border-surface/40 bg-indigo/85 px-9 text-chip font-medium text-surface shadow-float backdrop-blur-md transition-transform duration-150 ease-brand after:absolute after:inset-x-0 after:-inset-y-7 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary active:scale-[.97] motion-reduce:animate-none motion-reduce:transition-none"
    >
      <Sparkles strokeWidth={1.75} aria-hidden="true" className="size-12 text-accent" />
      Try AI Search
    </Link>
  );
}

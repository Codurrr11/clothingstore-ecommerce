"use client";

import { ChevronLeft } from "lucide-react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { CartCountBadge } from "@/components/shared/CartCountBadge";
import { CartIcon } from "@/components/shared/CartIcon";
import { cn } from "@/lib/cn";
import { ROUTES } from "@/lib/constants";

type DetailHeaderProps = {
  title: string;
  fallbackHref?: string;
  hasCartLink?: boolean;
  isPageTitle?: boolean;
  compact?: boolean;
};

const ROUND_BUTTON =
  "relative grid shrink-0 place-items-center rounded-full bg-white text-store-plum-ink after:absolute after:top-1/2 after:left-1/2 after:size-[44px] after:-translate-x-1/2 after:-translate-y-1/2 focus-visible:outline-2 focus-visible:outline-surface";

export function DetailHeader({ title, fallbackHref = ROUTES.home, hasCartLink = true, isPageTitle = true, compact = false }: DetailHeaderProps) {
  const router = useRouter();
  const Title = isPageTitle ? "h1" : "p";
  const buttonSize = compact ? "size-25" : "size-28";
  const buttonClass = cn(ROUND_BUTTON, buttonSize);

  function handleBack() {
    if (window.history.length > 1) {
      router.back();
    } else {
      router.push(fallbackHref);
    }
  }

  return (
    <header className="sticky-app-header bg-store-plum pt-[env(safe-area-inset-top)] text-surface">
      <div className={cn("flex items-center justify-between gap-8 px-14", compact ? "min-h-[max(44px,calc(var(--du)*37))]" : "min-h-[max(44px,calc(var(--du)*42))]")}>
        <button type="button" onClick={handleBack} aria-label="Go back" className={buttonClass}>
          <ChevronLeft strokeWidth={1.75} aria-hidden="true" className={compact ? "size-14" : "size-16"} />
        </button>
        <Title className={cn("py-4 text-center font-display", compact ? "text-button leading-tight" : "text-title")}>{title}</Title>
        {hasCartLink ? (
          <Link href={ROUTES.cart} aria-label="Cart" className={buttonClass}>
            <CartIcon className={compact ? "size-14" : "size-15"} />
            <CartCountBadge className="-top-2 -right-3 bg-maroon text-surface ring-white" />
          </Link>
        ) : (
          <span aria-hidden="true" className={cn("shrink-0", buttonSize)} />
        )}
      </div>
    </header>
  );
}

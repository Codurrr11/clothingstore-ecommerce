"use client";

import { ChevronLeft } from "lucide-react";
import { useRouter } from "next/navigation";
import type { ReactNode } from "react";
import { BrandLogo } from "@/components/shared/BrandLogo";
import { ROUTES } from "@/lib/constants";

type AuthShellProps = {
  title: string;
  subtitle: string;
  children: ReactNode;
  footer: ReactNode;
};

export function AuthShell({ title, subtitle, children, footer }: AuthShellProps) {
  const router = useRouter();

  return (
    <main className="min-h-dvh bg-auth-gradient pb-[calc(24px+env(safe-area-inset-bottom))]">
      <header className="relative overflow-hidden rounded-b-[34px] bg-store-plum px-[22px] pt-[calc(22px+env(safe-area-inset-top))] pb-[44px] text-center text-auth-header-ink">
        <button
          type="button"
          aria-label="Go back"
          onClick={() => window.history.length > 1 ? router.back() : router.push(ROUTES.home)}
          className="absolute top-[calc(12px+env(safe-area-inset-top))] left-[12px] grid size-[44px] place-items-center rounded-full border border-auth-back-line/45 bg-auth-back-fill/35 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-auth-header-focus"
        >
          <ChevronLeft size={21} aria-hidden="true" />
        </button>
        <div className="mx-auto max-w-[325px] animate-rise motion-reduce:animate-none">
          <BrandLogo isPriority sizes="148px" className="mx-auto h-[48px] max-w-[148px]" />
          <h1 className="mt-[14px] font-display text-[clamp(26px,7vw,34px)] leading-tight font-semibold">{title}</h1>
          <p className="mx-auto mt-[7px] max-w-[290px] text-[14px] leading-[1.45] text-auth-subtitle">{subtitle}</p>
        </div>
      </header>
      <section aria-label={title} className="relative mx-[16px] -mt-[24px] animate-rise rounded-[26px] border border-auth-panel-line bg-auth-panel p-[clamp(17px,5vw,26px)] shadow-auth-panel [animation-delay:70ms] motion-reduce:animate-none">
        {children}
      </section>
      <div className="px-[22px] pt-[21px]">{footer}</div>
    </main>
  );
}

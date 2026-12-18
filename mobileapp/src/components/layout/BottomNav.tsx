"use client";

import { createLucideIcon, House, LayoutGrid, type LucideIcon, UserRound } from "lucide-react";
import Link from "next/link";
import { usePathname } from "next/navigation";
import { cn } from "@/lib/cn";
import { ROUTES } from "@/lib/constants";

type NavItem = {
  href: string;
  label: string;
  icon: LucideIcon;
  routePrefix?: string;
};

const TryOn = createLucideIcon("TryOn", [
  ["path", { d: "M10.2 4.2a1.5 1.5 0 1 1 2.5 1.1l-1.2 1v1", key: "hook" }],
  ["path", { d: "m11.5 7.3-4.4 2.1 2 4.1-4.8 7a19 19 0 0 0 14.4 0l-4.8-7 2-4.1-4.4-2.1ZM9.1 13.5h4.8", key: "dress" }],
  ["path", { d: "M20 10v4m-2-2h4", key: "sparkle" }],
]);

const NAV_ITEMS: readonly NavItem[] = [
  { href: ROUTES.home, label: "Home", icon: House },
  { href: ROUTES.categories, label: "Categories", icon: LayoutGrid, routePrefix: "/c/" },
  { href: ROUTES.tryOnGallery, label: "Try On", icon: TryOn },
  { href: ROUTES.account, label: "Account", icon: UserRound },
];

function isItemActive(pathname: string, { href, routePrefix }: NavItem): boolean {
  return pathname === href || Boolean(routePrefix && pathname.startsWith(routePrefix));
}

export function BottomNav() {
  const pathname = usePathname();

  return (
    <nav
      aria-label="Main"
      className="pointer-events-none fixed bottom-[var(--shop-nav-bottom)] left-1/2 z-40 w-full max-w-(--app-max-w) -translate-x-1/2 px-[clamp(12px,4vw,20px)]"
    >
      <ul className="pointer-events-auto relative flex h-[var(--shop-nav-height)] items-stretch rounded-full border-[2px] border-transparent px-5 py-[2px] shadow-[0_7px_20px_#30103338] [background:linear-gradient(180deg,#fffdfb,#faf5fb)_padding-box,linear-gradient(145deg,#efd59c_0%,#fff7e6_41%,#6c256d_70%,#dda740_96%)_border-box] before:pointer-events-none before:absolute before:top-[3px] before:left-[4px] before:h-[45%] before:w-[20%] before:rounded-tl-full before:border-t-[3px] before:border-[#e9bc62]">
        {NAV_ITEMS.map((item, index) => {
          const { href, label, icon: Icon } = item;
          const isActive = isItemActive(pathname, item);
          const isActiveHome = isActive && href === ROUTES.home;
          const iconClassName = cn(
            "size-[clamp(19px,calc(var(--du)*16),22px)] motion-safe:transition-[scale] motion-safe:duration-150 motion-safe:group-active:scale-90",
            isActive && "motion-safe:animate-nav-icon",
          );
          return (
            <li key={href} className={cn(
              "relative flex min-w-0 flex-1",
              isActiveHome && "flex-[1.32]",
              index >= 2 && "before:pointer-events-none before:absolute before:inset-y-[14%] before:left-0 before:w-px before:bg-[#e2d5e1]",
            )}>
              <Link
                href={href}
                aria-current={isActive ? "page" : undefined}
                className={cn(
                  "group relative mx-px flex min-w-0 flex-1 items-center justify-center rounded-full border border-transparent leading-none font-semibold transition-[background-color,color,transform] duration-200 ease-brand focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-[#491956] active:scale-[.96] motion-reduce:transition-none",
                  isActiveHome ? "gap-4" : "flex-col gap-[2px]",
                  isActive
                    ? "text-[#fff8ff] shadow-[0_3px_7px_#42124a32] [background:linear-gradient(165deg,#491956,#2e0b43)_padding-box,linear-gradient(145deg,#e9b959,#794078_55%,#d5a94f)_border-box]"
                    : "text-[#3d124e] hover:bg-[#f3e6f0]",
                )}
              >
                <Icon aria-hidden="true" strokeWidth={1.8} className={cn("shrink-0", iconClassName)} />
                <span className="text-[clamp(9px,calc(var(--du)*7.75),11px)] whitespace-nowrap">
                  {label}
                </span>
              </Link>
            </li>
          );
        })}
      </ul>
    </nav>
  );
}

import Link from "next/link";
import type { ReactNode } from "react";
import { cn } from "@/lib/cn";

const BUTTON_CLASS =
  "inline-flex items-center justify-center rounded-full whitespace-nowrap font-semibold transition-transform duration-150 ease-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary active:scale-[.97] disabled:opacity-60 motion-reduce:transition-none";

const SIZE_CLASS = {
  standard: "h-46 px-28 text-button",
  compact: "relative h-23 gap-3 px-3 text-chip after:absolute after:inset-x-0 after:top-1/2 after:h-[44px] after:-translate-y-1/2",
} as const;

const VARIANT_CLASS = {
  maroon: "bg-maroon text-surface",
  dark: "bg-grain-ink text-surface",
  royal: "bg-grain-ink text-accent shadow-soft",
  light: "bg-surface text-ink shadow-soft",
} as const;

type ButtonProps = {
  children: ReactNode;
  variant?: keyof typeof VARIANT_CLASS;
  size?: keyof typeof SIZE_CLASS;
  className?: string;
} & (
  | { href: string; onClick?: never; isDisabled?: never; type?: never }
  | { href?: never; onClick: () => void; isDisabled?: boolean; type?: "button" }
  | { href?: never; onClick?: never; isDisabled?: boolean; type: "submit" }
);

export function Button({ children, variant = "maroon", size = "standard", className, href, onClick, isDisabled, type }: ButtonProps) {
  const classes = cn(BUTTON_CLASS, SIZE_CLASS[size], VARIANT_CLASS[variant], className);
  if (href) {
    return (
      <Link href={href} className={classes}>
        {children}
      </Link>
    );
  }
  return (
    <button type={type === "submit" ? "submit" : "button"} onClick={onClick} disabled={isDisabled} className={classes}>
      {children}
    </button>
  );
}

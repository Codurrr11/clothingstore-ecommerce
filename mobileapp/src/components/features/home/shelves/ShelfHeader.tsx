import { ArrowUpRight } from "lucide-react";
import Link from "next/link";

type ShelfHeaderProps = {
  headingId: string;
  title: string;
  subtitle: string;
  href: string;
};

export function ShelfHeader({ headingId, title, subtitle, href }: ShelfHeaderProps) {
  return (
    <div className="flex items-end justify-between gap-12 px-14">
      <div className="min-w-0">
        <h2 id={headingId} className="font-display text-display-sm">
          {title}
        </h2>
        <p className="mt-2 truncate text-caption text-ink-muted">{subtitle}</p>
      </div>
      <Link
        href={href}
        aria-label={`View all ${title}`}
        className="group relative flex h-28 shrink-0 items-center gap-5 rounded-full bg-primary py-3 pr-3 pl-11 text-chip font-semibold text-surface transition-transform duration-150 ease-brand after:absolute after:-inset-y-8 after:inset-x-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary active:scale-[.95] motion-reduce:transition-none"
      >
        View all
        <span className="flex size-22 items-center justify-center rounded-full bg-accent text-ink transition-transform duration-200 ease-brand group-hover:rotate-45 motion-reduce:transition-none">
          <ArrowUpRight strokeWidth={2.25} aria-hidden="true" className="size-12" />
        </span>
      </Link>
    </div>
  );
}

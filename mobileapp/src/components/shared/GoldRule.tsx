import { cn } from "@/lib/cn";

type GoldRuleProps = {
  className?: string;
};

/** A hairline with a small gold lozenge at its centre, like the border of a woven pallu. */
export function GoldRule({ className }: GoldRuleProps) {
  return (
    <div aria-hidden="true" className={cn("flex items-center gap-8", className)}>
      <span className="h-px flex-1 bg-linear-to-r from-transparent to-gold/60" />
      <span className="size-6 rotate-45 border border-accent" />
      <span className="h-px flex-1 bg-linear-to-l from-transparent to-gold/60" />
    </div>
  );
}

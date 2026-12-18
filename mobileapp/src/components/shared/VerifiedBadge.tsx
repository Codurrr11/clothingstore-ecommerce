import { BadgeCheck } from "lucide-react";
import { cn } from "@/lib/cn";

type VerifiedBadgeProps = {
  tone?: "success" | "verified";
  className?: string;
};

export function VerifiedBadge({ tone = "success", className }: VerifiedBadgeProps) {
  return (
    <BadgeCheck
      strokeWidth={2}
      role="img"
      aria-label="Verified"
      className={cn(
        "shrink-0 text-surface",
        tone === "success" ? "fill-success" : "fill-verified",
        className,
      )}
    />
  );
}

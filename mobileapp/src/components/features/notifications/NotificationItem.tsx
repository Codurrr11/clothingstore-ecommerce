import {
  Bike,
  CircleCheck,
  type LucideIcon,
  PackageCheck,
  PackageOpen,
  Tag,
  Truck,
  UserRound,
} from "lucide-react";
import Link from "next/link";
import { memo } from "react";
import { cn } from "@/lib/cn";
import { formatRelativeTime } from "@/lib/format";
import type { AppNotification, OrderStage } from "@/types/catalog";

const STAGE_ICONS: Record<OrderStage, LucideIcon> = {
  confirmed: CircleCheck,
  processing: PackageOpen,
  shipped: Truck,
  "out-for-delivery": Bike,
  delivered: PackageCheck,
};

function getVisual({ kind, stage }: AppNotification): { icon: LucideIcon; tone: string } {
  if (kind === "offer") {
    return { icon: Tag, tone: "bg-coral/15 text-coral" };
  }
  if (kind === "account") {
    return { icon: UserRound, tone: "bg-verified/12 text-verified" };
  }
  if (stage === "delivered") {
    return { icon: STAGE_ICONS.delivered, tone: "bg-success/15 text-success" };
  }
  if (stage === "out-for-delivery") {
    return { icon: STAGE_ICONS[stage], tone: "bg-accent text-ink" };
  }
  return { icon: stage ? STAGE_ICONS[stage] : CircleCheck, tone: "border border-line bg-surface text-ink" };
}

type NotificationItemProps = {
  notification: AppNotification;
  now: number;
  compact?: boolean;
  onOpen: (id: string) => void;
};

export const NotificationItem = memo(function NotificationItem({ notification, now, onOpen, compact = false }: NotificationItemProps) {
  const { id, title, body, createdAt, href, isRead } = notification;
  const { icon: Icon, tone } = getVisual(notification);

  return (
    <li className="animate-rise motion-reduce:animate-none">
      <Link
        href={href}
        onClick={() => onOpen(id)}
        className={cn(
          "relative flex gap-12 rounded-card p-12 transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary active:scale-[.99]",
          isRead ? "bg-surface" : "bg-mist",
          compact && "gap-8! border border-line p-8! text-store-plum-ink",
        )}
      >
        <span className={cn("flex shrink-0 items-center justify-center rounded-field", compact ? "size-28" : "size-40", tone)}>
          <Icon strokeWidth={1.75} aria-hidden="true" className={compact ? "size-15" : "size-19"} />
        </span>
        <span className="min-w-0 flex-1">
          <span className={compact ? "flex min-w-0 flex-col" : "flex items-start justify-between gap-8"}>
            <span className={cn(compact ? "text-caption wrap-anywhere" : "text-label", isRead ? "font-medium" : "font-semibold")}>{title}</span>
            <time dateTime={createdAt} className="shrink-0 pt-1 text-micro text-ink-muted">
              {formatRelativeTime(createdAt, now)}
            </time>
          </span>
          <span className="mt-3 line-clamp-2 block text-caption leading-snug text-ink-muted">{body}</span>
        </span>
        {!isRead && (
          <span className={cn("absolute rounded-full bg-coral ring-2 ring-mist", compact ? "top-7 left-6 size-5" : "top-12 left-8 size-8")}>
            <span className="sr-only">Unread</span>
          </span>
        )}
      </Link>
    </li>
  );
});

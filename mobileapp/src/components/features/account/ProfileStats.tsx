import { ClipboardList, ShoppingBasket } from "lucide-react";
import type { UserStats } from "@/types/catalog";

type ProfileStatsProps = {
  stats: UserStats;
};

export function ProfileStats({ stats }: ProfileStatsProps) {
  const tiles = [
    { label: "Total orders", value: stats.totalOrders, icon: ShoppingBasket },
    { label: "In progress", value: stats.inProgress, icon: ClipboardList },
  ];

  return (
    <dl className="grid grid-cols-2 gap-8">
      {tiles.map(({ label, value, icon: Icon }) => (
        <div key={label} className="flex min-w-0 items-center gap-7 rounded-card border border-line bg-surface p-9">
          <span className="grid size-26 shrink-0 place-items-center rounded-full bg-grain-cream text-maroon">
            <Icon strokeWidth={1.75} aria-hidden="true" className="size-16" />
          </span>
          <div className="min-w-0">
            <dt className="text-caption text-ink-muted">{label}</dt>
            <dd className="font-display text-title font-semibold text-maroon tabular-nums">{value}</dd>
          </div>
        </div>
      ))}
    </dl>
  );
}

import { Bike, CircleCheck, type LucideIcon, PackageCheck, PackageOpen, Truck } from "lucide-react";
import { cn } from "@/lib/cn";
import { ORDER_STAGES } from "@/lib/constants";
import type { OrderStage } from "@/types/catalog";

const STAGE_ICONS: Record<OrderStage, LucideIcon> = {
  confirmed: CircleCheck,
  processing: PackageOpen,
  shipped: Truck,
  "out-for-delivery": Bike,
  delivered: PackageCheck,
};

const EDGE_OFFSET = `${50 / ORDER_STAGES.length}%`;

type OrderStageTrackerProps = {
  stage: OrderStage;
};

export function OrderStageTracker({ stage }: OrderStageTrackerProps) {
  const currentIndex = ORDER_STAGES.findIndex(({ id }) => id === stage);
  const progress = (currentIndex / (ORDER_STAGES.length - 1)) * 100;

  return (
    <div className="relative mt-10">
      <div aria-hidden="true" className="absolute top-15 h-3 rounded-full bg-mist" style={{ left: EDGE_OFFSET, right: EDGE_OFFSET }}>
        <div className="h-full rounded-full bg-accent" style={{ width: `${progress}%` }} />
      </div>
      <ol
        aria-label="Delivery milestones"
        className="relative grid"
        style={{ gridTemplateColumns: `repeat(${ORDER_STAGES.length}, minmax(0, 1fr))` }}
      >
        {ORDER_STAGES.map(({ id, label }, index) => {
          const Icon = STAGE_ICONS[id];
          const isDone = index < currentIndex;
          const isCurrent = index === currentIndex;

          return (
            <li key={id} className="flex flex-col items-center text-center" aria-current={isCurrent ? "step" : undefined}>
              <span className={cn(
                "grid size-32 place-items-center rounded-full",
                isDone && "bg-accent text-ink",
                isCurrent && "bg-primary text-accent ring-4 ring-accent/45",
                !isDone && !isCurrent && "bg-mist text-ink-muted",
              )}>
                <Icon strokeWidth={1.75} aria-hidden="true" className="size-16" />
              </span>
              <span className={cn("mt-6 px-2 text-micro leading-tight", isCurrent ? "font-semibold" : isDone ? "font-medium" : "text-ink-muted")}>
                {label}
              </span>
            </li>
          );
        })}
      </ol>
    </div>
  );
}

import { cn } from "@/lib/cn";
import { getStageLabel } from "@/lib/order-tracking";
import type { OrderStage } from "@/types/catalog";

const STAGE_TONES: Record<OrderStage, string> = {
  confirmed: "bg-mist text-ink",
  processing: "bg-warning/15 text-ink",
  shipped: "bg-verified/12 text-verified",
  "out-for-delivery": "bg-accent text-ink",
  delivered: "bg-success/15 text-success",
};

type OrderStatusBadgeProps = {
  stage: OrderStage;
  label?: string;
};

export function OrderStatusBadge({ stage, label }: OrderStatusBadgeProps) {
  return (
    <span className={cn("inline-flex shrink-0 items-center gap-4 rounded-full px-10 py-4 text-micro font-semibold", STAGE_TONES[stage])}>
      {stage === "out-for-delivery" && (
        <span aria-hidden="true" className="size-6 animate-pulse rounded-full bg-ink motion-reduce:animate-none" />
      )}
      {label ?? getStageLabel(stage)}
    </span>
  );
}

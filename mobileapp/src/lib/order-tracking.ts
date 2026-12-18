import { ESTIMATED_DELIVERY_DAYS, ORDER_STAGES } from "@/lib/constants";
import type { Order, OrderStage } from "@/types/catalog";

const DAY_MS = 24 * 60 * 60 * 1000;

const dateFormatter = new Intl.DateTimeFormat("en-IN", { day: "numeric", month: "short", year: "numeric" });

export function formatOrderDate(date: Date): string {
  return dateFormatter.format(date);
}

export function getEstimatedDelivery(order: Order): Date {
  return new Date(new Date(order.placedAt).getTime() + ESTIMATED_DELIVERY_DAYS * DAY_MS);
}

export function getStageLabel(stage: OrderStage): string {
  return ORDER_STAGES.find(({ id }) => id === stage)?.label ?? stage;
}

export function isOrderActive(order: Order): boolean {
  return !order.closed && order.status !== "delivered";
}

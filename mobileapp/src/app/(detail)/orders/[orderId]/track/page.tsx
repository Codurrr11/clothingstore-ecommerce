import type { Metadata } from "next";
import { TrackingScreen } from "@/components/features/order/TrackingScreen";

export const metadata: Metadata = {
  title: "Tracking order | Clothing Store",
};

type TrackPageProps = {
  params: Promise<{ orderId: string }>;
};

export default async function TrackPage({ params }: TrackPageProps) {
  const { orderId } = await params;
  return <TrackingScreen orderId={orderId} />;
}

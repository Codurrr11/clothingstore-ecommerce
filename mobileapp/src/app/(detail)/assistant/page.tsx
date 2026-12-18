import type { Metadata } from "next";
import { AssistantScreen } from "@/components/features/assistant/AssistantScreen";

export const metadata: Metadata = {
  title: "RK Assistant | Clothing Store",
};

export default function AssistantPage() {
  return <AssistantScreen />;
}

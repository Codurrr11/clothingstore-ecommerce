import { CloudOff } from "lucide-react";
import { Button } from "@/components/ui/Button";
import { EmptyState } from "./EmptyState";

type ErrorStateProps = {
  onRetry: () => void;
};

export function ErrorState({ onRetry }: ErrorStateProps) {
  return (
    <EmptyState
      icon={CloudOff}
      title="Something went wrong"
      message="We could not load this right now. Please check your connection and try again."
    >
      <Button onClick={onRetry}>Try again</Button>
    </EmptyState>
  );
}

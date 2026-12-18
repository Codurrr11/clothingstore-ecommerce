import type { LucideIcon } from "lucide-react";
import type { ReactNode } from "react";

type EmptyStateProps = {
  icon: LucideIcon;
  title: string;
  message: string;
  children?: ReactNode;
};

export function EmptyState({ icon: Icon, title, message, children }: EmptyStateProps) {
  return (
    <div className="flex w-full flex-col items-center px-32 py-48 text-center">
      <span className="flex size-72 items-center justify-center rounded-full bg-mist text-primary">
        <Icon strokeWidth={1.75} aria-hidden="true" className="size-32" />
      </span>
      <h2 className="mt-16 font-display text-display-sm">{title}</h2>
      <p className="mt-6 mb-20 text-label text-ink-muted">{message}</p>
      {children}
    </div>
  );
}

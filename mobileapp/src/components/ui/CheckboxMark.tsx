import { Check, Minus } from "lucide-react";
import { cn } from "@/lib/cn";

export type CheckState = boolean | "mixed";

type CheckboxMarkProps = {
  state: CheckState;
};

/** The visual box only; the parent element carries the checkbox role and label. */
export function CheckboxMark({ state }: CheckboxMarkProps) {
  const isOn = state !== false;
  return (
    <span
      aria-hidden="true"
      className={cn(
        "flex size-18 shrink-0 items-center justify-center rounded-[calc(var(--du)*5)] border-[1.5px] transition-colors duration-150 ease-brand motion-reduce:transition-none",
        isOn ? "border-primary bg-primary text-surface" : "border-line bg-surface",
      )}
    >
      {state === "mixed" ? (
        <Minus strokeWidth={3} className="size-11" />
      ) : (
        isOn && <Check strokeWidth={3} className="size-11 animate-pop motion-reduce:animate-none" />
      )}
    </span>
  );
}

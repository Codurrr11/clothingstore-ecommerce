import { Check, Sparkle } from "lucide-react";

const SPARKLES: { className: string; delay: string }[] = [
  { className: "top-2 left-14 size-14", delay: "[animation-delay:0ms]" },
  { className: "top-10 right-6 size-10", delay: "[animation-delay:600ms]" },
  { className: "top-1/2 -right-8 size-16", delay: "[animation-delay:1200ms]" },
  { className: "bottom-4 right-18 size-9", delay: "[animation-delay:300ms]" },
  { className: "bottom-10 -left-4 size-12", delay: "[animation-delay:900ms]" },
  { className: "top-1/2 -left-10 size-8", delay: "[animation-delay:1500ms]" },
];

/** A gold medallion with an indigo tick, a slowly turning dotted halo and twinkling sparkles. */
export function SuccessSeal() {
  return (
    <div aria-hidden="true" className="relative mx-auto size-128 animate-pop motion-reduce:animate-none">
      <span className="absolute inset-8 rounded-full bg-accent/30 blur-2xl" />
      <span className="absolute inset-4 animate-orbit rounded-full border border-dashed border-accent/55 motion-reduce:animate-none" />
      <span className="absolute inset-20 flex items-center justify-center rounded-full bg-linear-to-br from-accent via-gold to-accent shadow-float ring-4 ring-accent/20">
        <span className="absolute inset-5 rounded-full border border-surface/45" />
        <Check strokeWidth={2.5} className="size-36 text-indigo-deep" />
      </span>
      {SPARKLES.map(({ className, delay }) => (
        <Sparkle
          key={className}
          strokeWidth={1.5}
          className={`absolute animate-twinkle fill-accent text-accent motion-reduce:animate-none ${className} ${delay}`}
        />
      ))}
    </div>
  );
}

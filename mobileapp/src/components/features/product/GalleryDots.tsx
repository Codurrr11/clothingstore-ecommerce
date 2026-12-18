import { cn } from "@/lib/cn";

type GalleryDotsProps = {
  count: number;
  activeIndex: number;
  onSelect: (index: number) => void;
  className?: string;
};

export function GalleryDots({ count, activeIndex, onSelect, className }: GalleryDotsProps) {
  return (
    <div className={cn("flex items-center gap-2 rounded-full bg-ink/30 px-6 py-2 backdrop-blur-md", className)}>
      {Array.from({ length: count }, (_, index) => {
        const isActive = index === activeIndex;
        return (
          <button
            key={index}
            type="button"
            onClick={() => onSelect(index)}
            aria-label={`Show photo ${index + 1} of ${count}`}
            aria-current={isActive ? "true" : undefined}
            className="flex h-20 items-center px-2 focus-visible:outline-2 focus-visible:outline-surface"
          >
            <span
              className={cn(
                "block h-5 rounded-full transition-all duration-200 ease-brand motion-reduce:transition-none",
                isActive ? "w-16 bg-surface" : "w-5 bg-surface/55",
              )}
            />
          </button>
        );
      })}
    </div>
  );
}

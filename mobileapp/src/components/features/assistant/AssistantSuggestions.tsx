import { cn } from "@/lib/cn";
import { ASSISTANT_SUGGESTIONS, FEATURED_SUGGESTION } from "@/lib/constants";

type AssistantSuggestionsProps = {
  isDisabled: boolean;
  onPick: (suggestion: string) => void;
};

export function AssistantSuggestions({ isDisabled, onPick }: AssistantSuggestionsProps) {
  return (
    <ul className="flex flex-col items-center gap-10">
      {ASSISTANT_SUGGESTIONS.map((suggestion, index) => {
        const isFeatured = suggestion === FEATURED_SUGGESTION;
        return (
          <li
            key={suggestion}
            className="animate-rise motion-reduce:animate-none"
            style={{ animationDelay: `${index * 50}ms` }}
          >
            <button
              type="button"
              disabled={isDisabled}
              onClick={() => onPick(suggestion)}
              className={cn(
                "flex items-center gap-8 rounded-full transition-[transform,background-color] duration-150 ease-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary active:scale-[.97] disabled:opacity-60 motion-reduce:transition-none",
                isFeatured
                  ? "h-40 bg-accent px-16 text-label font-medium text-ink"
                  : "h-34 bg-mist px-14 text-chip text-ink-muted hover:bg-line/60",
              )}
            >
              <span aria-hidden="true" className={cn("size-5 rounded-full", isFeatured ? "bg-ink" : "bg-ink-muted/60")} />
              {suggestion}
            </button>
          </li>
        );
      })}
    </ul>
  );
}

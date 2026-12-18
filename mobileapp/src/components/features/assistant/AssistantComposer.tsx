"use client";

import { Send, Sparkles } from "lucide-react";
import { type FormEvent, useState } from "react";

type AssistantComposerProps = {
  isBusy: boolean;
  onSend: (message: string) => void;
};

export function AssistantComposer({ isBusy, onSend }: AssistantComposerProps) {
  const [draft, setDraft] = useState("");
  const canSend = draft.trim().length > 0 && !isBusy;

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (!canSend) {
      return;
    }
    onSend(draft.trim());
    setDraft("");
  }

  return (
    <div className="fixed inset-x-0 bottom-0 z-40 mx-auto max-w-(--app-max-w) bg-linear-to-t from-surface via-surface/95 to-transparent px-14 pt-20 pb-[calc(var(--du)*14+env(safe-area-inset-bottom))]">
      <form
        onSubmit={handleSubmit}
        className="flex h-52 items-center gap-8 rounded-full border border-line bg-surface pr-6 pl-16 shadow-float focus-within:outline-2 focus-within:outline-primary"
      >
        <Sparkles strokeWidth={1.75} aria-hidden="true" className="size-18 shrink-0 text-indigo" />
        <input
          value={draft}
          onChange={({ target }) => setDraft(target.value)}
          enterKeyHint="send"
          placeholder="Ask about sarees, orders or delivery"
          aria-label="Message the RK assistant"
          className="min-w-0 flex-1 bg-transparent text-[max(16px,var(--text-label))] outline-none placeholder:text-ink-muted"
        />
        <button
          type="submit"
          disabled={!canSend}
          aria-label="Send message"
          className="flex size-40 shrink-0 items-center justify-center rounded-full bg-primary text-surface transition-[transform,opacity] duration-150 ease-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary active:scale-[.9] disabled:opacity-40 motion-reduce:transition-none"
        >
          <Send strokeWidth={1.75} aria-hidden="true" className="size-17" />
        </button>
      </form>
    </div>
  );
}

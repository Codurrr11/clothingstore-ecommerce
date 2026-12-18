"use client";

import { X } from "lucide-react";
import { type MouseEvent, type ReactNode, useEffect, useId, useRef } from "react";

type BottomSheetProps = {
  title: string;
  onClose: () => void;
  children: ReactNode;
};

/** Native modal dialog styled as a bottom sheet: traps focus, closes on Escape and backdrop tap. */
export function BottomSheet({ title, onClose, children }: BottomSheetProps) {
  const dialogRef = useRef<HTMLDialogElement>(null);
  const titleId = useId();

  useEffect(() => {
    dialogRef.current?.showModal();
  }, []);

  function handleBackdropClick({ target }: MouseEvent<HTMLDialogElement>) {
    if (target === dialogRef.current) {
      onClose();
    }
  }

  return (
    <dialog
      ref={dialogRef}
      aria-labelledby={titleId}
      onClose={onClose}
      onClick={handleBackdropClick}
      className="design-scale m-0 mx-auto mt-auto max-h-[90dvh] w-full max-w-(--app-max-w) animate-sheet-up overflow-y-auto rounded-t-panel bg-surface text-ink backdrop:bg-ink/50 motion-reduce:animate-none"
    >
      <div className="px-16 pt-10 pb-[calc(var(--du)*20+env(safe-area-inset-bottom))]">
        <span aria-hidden="true" className="mx-auto block h-4 w-40 rounded-full bg-line" />
        <div className="mt-10 flex items-center justify-between">
          <h2 id={titleId} className="font-display text-display-sm">
            {title}
          </h2>
          <button
            type="button"
            onClick={onClose}
            aria-label="Close"
            className="flex size-40 items-center justify-center rounded-full bg-mist focus-visible:outline-2 focus-visible:outline-primary"
          >
            <X strokeWidth={1.75} aria-hidden="true" className="size-18" />
          </button>
        </div>
        <div className="mt-14">{children}</div>
      </div>
    </dialog>
  );
}

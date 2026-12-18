type InstagramMarkProps = {
  className?: string;
};

/** Instagram's camera glyph. Lucide ships no brand logos, so this is drawn inline in currentColor. */
export function InstagramMark({ className }: InstagramMarkProps) {
  return (
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.4" aria-hidden="true" className={className}>
      <rect x="3" y="3" width="18" height="18" rx="5.5" />
      <circle cx="12" cy="12" r="4.2" />
      <circle cx="17.4" cy="6.6" r="1.1" fill="currentColor" stroke="none" />
    </svg>
  );
}

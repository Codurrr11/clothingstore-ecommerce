import Link from "next/link";

export function AppErrorPage({ code, title, message, retry }: { code: number; title: string; message: string; retry?: () => void }) {
  return (
    <main className="grid min-h-dvh place-items-center bg-mist p-5 text-center">
      <section className="w-full max-w-sm overflow-hidden rounded-3xl border border-gold-trim/50 bg-surface shadow-soft">
        <div className="bg-store-plum p-7 text-4xl font-semibold text-collection-line">{code}</div>
        <div className="space-y-4 p-6">
          <h1 className="font-display text-2xl text-store-plum-ink">{title}</h1>
          <p className="text-sm text-ink-muted">{message}</p>
          <div className="flex flex-wrap justify-center gap-3">
            {retry && <button type="button" onClick={retry} className="rounded-full bg-store-plum px-5 py-3 text-surface">Try again</button>}
            <Link href="/" className="rounded-full border border-gold-trim/60 px-5 py-3 text-store-plum-ink">Back to app</Link>
          </div>
        </div>
      </section>
    </main>
  );
}

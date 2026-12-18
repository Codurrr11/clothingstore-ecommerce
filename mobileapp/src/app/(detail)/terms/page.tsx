import type { Metadata } from "next";
import { ChevronDown, FileText, ShieldCheck } from "lucide-react";
import { DetailHeader } from "@/components/layout/DetailHeader";
import { ROUTES } from "@/lib/constants";
import { getStoreContent } from "@/services/store-content";

export const metadata: Metadata = { title: "Store policies | Clothing Store" };

function PolicyContent({ body }: { body: string }) {
  const blocks = body.trim().split(/\n\s*\n+/).filter(Boolean);

  return (
    <div className="max-w-[68ch] space-y-12">
      {blocks.map((block, index) => {
        const lines = block.split(/\r?\n/).map((line) => line.trim()).filter(Boolean);
        const isBulletedList = lines.length > 0 && lines.every((line) => /^[•*-]\s+/.test(line));
        const isNumberedList = lines.length > 0 && lines.every((line) => /^\d+[.)]\s+/.test(line));
        const isSubheading = lines.length === 1 && /:$/.test(lines[0]);

        if (isBulletedList) {
          return (
            <ul key={index} className="list-disc space-y-6 pl-18 text-body leading-relaxed text-ink-muted marker:text-gold">
              {lines.map((line, lineIndex) => <li key={lineIndex}>{line.replace(/^[•*-]\s+/, "")}</li>)}
            </ul>
          );
        }

        if (isNumberedList) {
          return (
            <ol key={index} className="list-decimal space-y-6 pl-18 text-body leading-relaxed text-ink-muted marker:font-semibold marker:text-maroon">
              {lines.map((line, lineIndex) => <li key={lineIndex}>{line.replace(/^\d+[.)]\s+/, "")}</li>)}
            </ol>
          );
        }

        if (isSubheading) {
          return <h3 key={index} className="pt-3 text-label font-semibold text-store-plum-ink">{lines[0].replace(/:$/, "")}</h3>;
        }

        return (
          <p key={index} className="text-justify text-[clamp(13px,calc(var(--du)*10),15px)] leading-[1.8] text-ink-muted [text-justify:inter-word] [text-align-last:left] [hyphens:auto] [word-spacing:-0.02em]">
            {lines.join(" ")}
          </p>
        );
      })}
    </div>
  );
}

export default async function TermsPage() {
  const { policies } = await getStoreContent();

  return (
    <main className="min-h-dvh pb-30">
      <DetailHeader title="Store policies" fallbackHref={ROUTES.account} compact />
      <div className="space-y-18 px-14 pt-16">
        <section className="relative overflow-hidden rounded-panel bg-store-plum px-16 py-18 text-surface shadow-soft">
          <div aria-hidden="true" className="pointer-events-none absolute -top-40 -right-30 size-170 rounded-full border border-gold-trim/30" />
          <div className="relative flex items-start gap-11">
            <span className="grid size-36 shrink-0 place-items-center rounded-full border border-gold-trim/50 bg-white/10 text-[#f2d68e]">
              <ShieldCheck aria-hidden="true" className="size-18" />
            </span>
            <div>
              <p className="text-chip font-semibold uppercase tracking-[0.14em] text-[#f2d68e]">CLEAR & TRANSPARENT</p>
              <h1 className="mt-5 font-display text-display-md leading-tight">Store policies</h1>
              <p className="mt-6 max-w-[300px] text-body leading-relaxed text-white/75">
                Find details about shopping, payments, delivery, returns and your account.
              </p>
            </div>
          </div>
        </section>

        {policies.length === 0 ? (
          <div className="rounded-card border border-line bg-surface px-16 py-20 text-center shadow-soft">
            <span className="mx-auto grid size-42 place-items-center rounded-full bg-mist text-store-plum-ink">
              <FileText aria-hidden="true" className="size-20" />
            </span>
            <p className="mt-10 text-body text-ink-muted">No store policies are currently published.</p>
          </div>
        ) : (
          <section aria-label="Store policies" className="space-y-9">
            {policies.map(({ slug, title, body }, index) => (
              <details
                key={slug}
                id={slug}
                open={index === 0}
                className="group overflow-hidden rounded-card border border-line bg-surface shadow-soft open:border-gold-trim/55"
              >
                <summary className="flex cursor-pointer list-none items-center gap-10 px-14 py-13 marker:hidden [&::-webkit-details-marker]:hidden">
                  <span className="grid size-32 shrink-0 place-items-center rounded-full bg-mist text-chip font-semibold text-store-plum-ink">
                    {String(index + 1).padStart(2, "0")}
                  </span>
                  <span className="min-w-0 flex-1 text-label font-semibold text-ink">{title}</span>
                  <span aria-hidden="true" className="grid size-25 shrink-0 place-items-center rounded-full border border-line bg-mist/65 text-store-plum-ink transition-transform group-open:rotate-180">
                    <ChevronDown strokeWidth={1.8} className="size-14" />
                  </span>
                </summary>
                <div className="border-t border-line bg-[#fffefa] px-14 py-14">
                  <PolicyContent body={body} />
                </div>
              </details>
            ))}
          </section>
        )}
      </div>
    </main>
  );
}

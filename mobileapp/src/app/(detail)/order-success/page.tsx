import { ArrowRight, BellRing, PackageCheck, Truck } from "lucide-react";
import type { Metadata } from "next";
import Link from "next/link";
import { SuccessSeal } from "@/components/features/order/SuccessSeal";
import { DetailHeader } from "@/components/layout/DetailHeader";
import { GoldRule } from "@/components/shared/GoldRule";
import { HeritagePanel } from "@/components/shared/HeritagePanel";
import { ROUTES } from "@/lib/constants";

export const metadata: Metadata = {
  title: "Order placed | Clothing Store",
};

const NEXT_STEPS = [
  { icon: PackageCheck, title: "Hand-checked and packed", text: "Every saree is inspected and folded with care." },
  { icon: BellRing, title: "Updates on the way", text: "We will message you as your order moves." },
  { icon: Truck, title: "Delivered to your door", text: "Usually within 3–5 working days." },
];

type OrderSuccessPageProps = {
  searchParams: Promise<{ order?: string }>;
};

export default async function OrderSuccessPage({ searchParams }: OrderSuccessPageProps) {
  const { order } = await searchParams;

  return (
    <main className="flex min-h-dvh flex-col pb-[calc(var(--du)*18+env(safe-area-inset-bottom))]">
      <DetailHeader title="Order confirmed" compact />

      <div className="space-y-13 px-14 pt-14">
        <HeritagePanel className="rounded-panel border border-gold-trim/50 px-16 pt-17 pb-20 shadow-soft">
          <span className="inline-flex items-center gap-6 rounded-full border border-gold-trim/50 bg-white/10 px-10 py-5 text-chip font-semibold uppercase tracking-[0.12em] text-[#f2d68e]">
            <PackageCheck aria-hidden="true" className="size-14" />
            ORDER PLACED SUCCESSFULLY
          </span>
          <SuccessSeal />
          <GoldRule className="mx-auto mt-1 w-90" />
          <h1 className="mt-9 font-display text-display-md leading-tight">Thank you for your order</h1>
          <p className="mx-auto mt-6 max-w-260 text-body leading-relaxed text-surface/80">
            Your saree is reserved and will soon be on its way to you.
          </p>
        </HeritagePanel>

        {order && (
          <section aria-label="Order number" className="flex items-center gap-11 rounded-card border border-gold-trim/45 bg-grain-cream p-13 shadow-soft">
            <span className="grid size-38 shrink-0 place-items-center rounded-full bg-surface text-store-plum-ink shadow-soft">
              <PackageCheck aria-hidden="true" className="size-19" />
            </span>
            <div className="min-w-0 flex-1">
              <p className="text-caption font-medium uppercase tracking-[0.1em] text-ink-muted">Your order number</p>
              <p className="mt-2 truncate font-display text-title font-semibold text-maroon">#{order}</p>
            </div>
          </section>
        )}

        <section aria-labelledby="next-steps-title" className="rounded-panel border border-line bg-surface p-14 shadow-soft">
          <div className="mb-11 flex items-end justify-between gap-8">
            <div>
              <p className="text-chip font-semibold uppercase tracking-[0.13em] text-maroon">WHAT HAPPENS NEXT</p>
              <h2 id="next-steps-title" className="mt-3 font-display text-display-sm text-ink">Your order journey</h2>
            </div>
            <span className="mb-1 rounded-full bg-mist px-9 py-5 text-caption font-medium text-ink-muted">3 steps</span>
          </div>
          <ol className="divide-y divide-line">
            {NEXT_STEPS.map(({ icon: Icon, title, text }, index) => (
              <li key={title} className="flex items-center gap-10 py-10 first:pt-0 last:pb-0">
                <span className="grid size-34 shrink-0 place-items-center rounded-full border border-gold-trim/40 bg-cream/65 text-store-plum-ink">
                  <Icon strokeWidth={1.8} aria-hidden="true" className="size-17" />
                </span>
                <div className="min-w-0 flex-1">
                  <p className="text-label font-semibold text-ink">{title}</p>
                  <p className="mt-2 text-caption leading-relaxed text-ink-muted">{text}</p>
                </div>
                <span className="text-caption font-semibold text-gold">0{index + 1}</span>
              </li>
            ))}
          </ol>
        </section>

        <div className="flex flex-col gap-9 pb-12">
          {order && (
            <Link href={ROUTES.track(order)} className="flex min-h-44 items-center justify-center gap-8 rounded-full border border-gold-trim/70 bg-store-plum px-14 text-label font-semibold text-surface shadow-soft transition-transform hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-store-plum active:scale-[.98]">
              Track my order
              <ArrowRight aria-hidden="true" className="size-16 text-[#f2d68e]" />
            </Link>
          )}
          <Link href={ROUTES.home} className="flex min-h-42 items-center justify-center rounded-full border border-line bg-surface px-14 text-label font-semibold text-store-plum-ink transition-colors hover:border-gold-trim/65 hover:bg-cream/55 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-store-plum">
            Continue shopping
          </Link>
        </div>
      </div>
    </main>
  );
}

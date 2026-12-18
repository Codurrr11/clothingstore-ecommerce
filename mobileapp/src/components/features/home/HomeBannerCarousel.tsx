"use client";

import { ChevronLeft, ChevronRight } from "lucide-react";
import Image from "@/components/shared/AppImage";
import Link from "next/link";
import { useId, useRef, useState } from "react";
import { cn } from "@/lib/cn";
import { ALL_CATEGORY_SLUG, ROUTES } from "@/lib/constants";

const ARROW_CLASS = "pointer-events-auto group grid size-[44px] shrink-0 place-items-center rounded-full text-[#42154d] focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-white";
const ARROW_ICON_CLASS = "grid size-[26px] place-items-center rounded-full bg-[#fff8f5]/95 shadow-sm transition-colors group-hover:bg-white";

export function HomeBannerCarousel({ banners }: { banners: string[] }) {
  const trackId = useId();
  const track = useRef<HTMLDivElement>(null);
  const [active, setActive] = useState(0);
  const current = Math.min(active, banners.length - 1);
  const hasControls = banners.length > 1;

  function goTo(index: number) {
    const viewport = track.current;
    if (!viewport) return;
    const next = (index + banners.length) % banners.length;
    const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    const wraps = next !== index;
    viewport.scrollTo({ left: next * viewport.clientWidth, behavior: reducedMotion || wraps ? "instant" : "smooth" });
  }

  if (!banners.length) return null;

  return (
    <section aria-label="Store banners" aria-roledescription="carousel" className="relative mx-12 mt-12 overflow-hidden rounded-[22px] border border-[#fff7e6] bg-[#432234] shadow-[0_6px_20px_-9px_#69334b80]">
      <div
        id={trackId}
        ref={track}
        className="no-scrollbar flex snap-x snap-mandatory overflow-x-auto overscroll-x-contain focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-primary"
        tabIndex={hasControls ? 0 : undefined}
        onScroll={({ currentTarget }) => setActive(Math.round(currentTarget.scrollLeft / currentTarget.clientWidth))}
        onKeyDown={(event) => {
          if (event.key !== "ArrowLeft" && event.key !== "ArrowRight") return;
          event.preventDefault();
          goTo(current + (event.key === "ArrowLeft" ? -1 : 1));
        }}
      >
        {banners.map((banner, index) => (
          <div key={`${banner}-${index}`} role="group" aria-roledescription="slide" aria-label={`${index + 1} of ${banners.length}`} className="relative aspect-[1.62] w-full shrink-0 snap-start bg-[#432234]">
            <Image
              src={banner}
              alt="Clothing Store campaign"
              fill
              unoptimized
              loading={index === 0 ? "eager" : "lazy"}
              draggable={false}
              className={cn("object-cover", index === 0 && "object-[64%_center]")}
            />
            {index === 0 && (
              <>
                <div aria-hidden="true" className="pointer-events-none absolute inset-0 bg-[linear-gradient(90deg,#462135_0%,#482236e8_19%,#522c3b9c_35%,transparent_57%)]" />
                <div className="absolute top-[11%] left-[4%] flex w-[46%] flex-col items-center text-center text-[#fff4de]">
                  <h1 className="font-display text-[clamp(17px,calc(var(--du)*19),29px)] leading-[.98] font-medium italic">
                    <span className="block">Elegant</span>
                    <span className="block text-[1.55em]">Sarees</span>
                    <span className="block">for Every</span>
                    <span className="block">Occasion</span>
                  </h1>
                  <span aria-hidden="true" className="mt-5 block h-5 w-[55%] -rotate-4 rounded-[50%] border-t-[2px] border-[#efcb74]" />
                  <p className="mt-6 text-[clamp(8px,calc(var(--du)*7),10px)] leading-tight">Traditional · Festive · Wedding · Daily Wear</p>
                  <Link href={ROUTES.category(ALL_CATEGORY_SLUG)} tabIndex={current === 0 ? 0 : -1} className="mt-9 inline-flex min-h-[27px] items-center justify-center gap-4 rounded-full bg-linear-to-b from-[#f6db8f] to-[#dcaa4c] px-12 text-[clamp(10px,calc(var(--du)*9),13px)] font-semibold text-[#381629] shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                    Shop Now <ChevronRight aria-hidden="true" size={13} />
                  </Link>
                </div>
              </>
            )}
          </div>
        ))}
      </div>
      {hasControls && (
        <>
          <div className="pointer-events-none absolute inset-x-1 bottom-[7%] flex justify-between">
            <button type="button" aria-label="Previous banner" aria-controls={trackId} onClick={() => goTo(current - 1)} className={ARROW_CLASS}>
              <span aria-hidden="true" className={ARROW_ICON_CLASS}><ChevronLeft size={17} /></span>
            </button>
            <button type="button" aria-label="Next banner" aria-controls={trackId} onClick={() => goTo(current + 1)} className={ARROW_CLASS}>
              <span aria-hidden="true" className={ARROW_ICON_CLASS}><ChevronRight size={17} /></span>
            </button>
          </div>
          <div role="group" aria-label="Choose a banner" className="no-scrollbar absolute bottom-0 left-1/2 flex h-[23px] max-w-[70%] -translate-x-1/2 items-center overflow-x-auto rounded-t-full bg-[#fff7ec]/90 px-8">
            {banners.map((banner, index) => (
              <button
                key={`${banner}-${index}`}
                type="button"
                aria-label={`Show banner ${index + 1} of ${banners.length}`}
                aria-controls={trackId}
                aria-current={index === current ? "true" : undefined}
                onClick={() => goTo(index)}
                className="grid h-full min-w-[24px] shrink-0 place-items-center rounded-full px-4 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-[#42154d]"
              >
                <span aria-hidden="true" className={cn("block h-[6px] rounded-full transition-[width,background-color] motion-reduce:transition-none", index === current ? "w-[27px] bg-[#68145a]" : "w-[6px] bg-[#b891b2]")} />
              </button>
            ))}
          </div>
        </>
      )}
    </section>
  );
}

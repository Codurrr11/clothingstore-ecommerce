"use client";

import { ChevronLeft, ChevronRight, X } from "lucide-react";
import Image from "@/components/shared/AppImage";
import { type KeyboardEvent, useEffect, useRef } from "react";
import { useSnapCarousel } from "@/hooks/useSnapCarousel";
import type { ProductImage } from "@/types/catalog";
import { GalleryDots } from "./GalleryDots";

type ImageLightboxProps = {
  images: ProductImage[];
  title: string;
  startIndex: number;
  onClose: (lastIndex: number) => void;
};

const ROUND_BUTTON =
  "flex size-40 items-center justify-center rounded-full bg-surface/15 text-surface backdrop-blur-md transition-transform duration-150 ease-brand focus-visible:outline-2 focus-visible:outline-surface active:scale-[.92] disabled:opacity-30 motion-reduce:transition-none";

/** Full-screen viewer: swipe between photos, pinch to zoom, arrows and Escape on keyboard. */
export function ImageLightbox({ images, title, startIndex, onClose }: ImageLightboxProps) {
  const dialogRef = useRef<HTMLDialogElement>(null);
  const { trackRef, activeIndex, handleScroll, scrollTo } = useSnapCarousel(startIndex);

  useEffect(() => {
    dialogRef.current?.showModal();
    scrollTo(startIndex, "auto");
  }, [scrollTo, startIndex]);

  function handleKeyDown({ key }: KeyboardEvent<HTMLDialogElement>) {
    if (key === "ArrowRight") {
      scrollTo(Math.min(activeIndex + 1, images.length - 1));
    }
    if (key === "ArrowLeft") {
      scrollTo(Math.max(activeIndex - 1, 0));
    }
  }

  return (
    <dialog
      ref={dialogRef}
      aria-label={`${title} photos`}
      onClose={() => onClose(activeIndex)}
      onKeyDown={handleKeyDown}
      className="design-scale fixed inset-0 m-0 h-dvh max-h-none w-full max-w-none bg-ink text-surface backdrop:bg-ink"
    >
      <div
        ref={trackRef}
        onScroll={handleScroll}
        className="no-scrollbar flex h-full snap-x snap-mandatory overflow-x-auto overscroll-contain"
      >
        {images.map((image, index) => (
          <div key={image.src + index} className="relative h-full w-full shrink-0 snap-center touch-pan-x touch-pinch-zoom">
            <Image
              src={image.src}
              alt={`${title}, photo ${index + 1} of ${images.length}`}
              fill
              sizes="100vw"
              placeholder={image.blurDataUrl ? "blur" : "empty"}
              blurDataURL={image.blurDataUrl}
              className="object-contain"
            />
          </div>
        ))}
      </div>

      <div className="absolute inset-x-0 top-0 flex items-center justify-between px-14 pt-[calc(var(--du)*12+env(safe-area-inset-top))]">
        <span className="rounded-full bg-surface/15 px-12 py-6 text-label font-semibold tabular-nums backdrop-blur-md">
          {activeIndex + 1} / {images.length}
        </span>
        <button type="button" onClick={() => dialogRef.current?.close()} aria-label="Close photos" className={ROUND_BUTTON}>
          <X strokeWidth={1.75} aria-hidden="true" className="size-20" />
        </button>
      </div>

      <div className="absolute inset-x-0 bottom-0 flex items-center justify-between px-14 pb-[calc(var(--du)*20+env(safe-area-inset-bottom))]">
        <button
          type="button"
          onClick={() => scrollTo(activeIndex - 1)}
          disabled={activeIndex === 0}
          aria-label="Previous photo"
          className={ROUND_BUTTON}
        >
          <ChevronLeft strokeWidth={1.75} aria-hidden="true" className="size-20" />
        </button>
        <GalleryDots count={images.length} activeIndex={activeIndex} onSelect={scrollTo} />
        <button
          type="button"
          onClick={() => scrollTo(activeIndex + 1)}
          disabled={activeIndex === images.length - 1}
          aria-label="Next photo"
          className={ROUND_BUTTON}
        >
          <ChevronRight strokeWidth={1.75} aria-hidden="true" className="size-20" />
        </button>
      </div>
    </dialog>
  );
}

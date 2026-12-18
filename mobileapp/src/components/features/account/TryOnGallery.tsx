"use client";

import { appPath } from "@/lib/app-path";
import { ArrowUpRight, Download, Maximize2, X, ZoomIn, ZoomOut } from "lucide-react";
import Image from "@/components/shared/AppImage";
import Link from "next/link";
import { useEffect, useId, useRef, useState } from "react";
import { cn } from "@/lib/cn";

type TryOnPhoto = { id: number; product_title: string; productHref?: string };

const PREVIEW_ACTION = "flex min-h-[44px] flex-1 basis-[100px] items-center justify-center gap-4 whitespace-nowrap rounded-full border px-5 text-chip font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-collection-focus motion-reduce:transition-none";
const PRIMARY_ACTION = "border-gold-trim/70 bg-store-plum text-surface hover:brightness-110";
const DEFAULT_PREVIEW_RATIO = 2 / 3;
const PHOTO_CONTROL = "absolute top-5 grid size-[44px] place-items-center rounded-full bg-ink/85 text-surface shadow-soft hover:bg-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-surface";

export function TryOnGallery({ items }: { items: TryOnPhoto[] }) {
  const [selected, setSelected] = useState<TryOnPhoto | null>(null);
  const [hasImageError, setHasImageError] = useState(false);
  const [previewRatio, setPreviewRatio] = useState(DEFAULT_PREVIEW_RATIO);
  const [isZoomed, setIsZoomed] = useState(false);
  const dialogRef = useRef<HTMLDialogElement>(null);
  const photoViewportRef = useRef<HTMLDivElement>(null);
  const titleId = useId();

  useEffect(() => {
    if (selected && dialogRef.current && !dialogRef.current.open) {
      dialogRef.current.showModal();
    }
  }, [selected]);

  useEffect(() => {
    const viewport = photoViewportRef.current;
    if (isZoomed && viewport) {
      viewport.scrollTo((viewport.scrollWidth - viewport.clientWidth) / 2, (viewport.scrollHeight - viewport.clientHeight) / 2);
    }
  }, [isZoomed]);

  const selectedImage = selected ? appPath(`/api/store/try-on-image?id=${selected.id}`) : null;
  const photoWidth = `calc(min(54dvh, 500px) * ${previewRatio})`;

  return (
    <>
      <ul className="grid grid-cols-2 gap-10">
        {items.map((item) => (
          <li key={item.id} className="min-w-0 overflow-hidden rounded-card border border-line bg-surface">
            <button
              type="button"
              aria-haspopup="dialog"
              onClick={() => {
                setHasImageError(false);
                setPreviewRatio(DEFAULT_PREVIEW_RATIO);
                setIsZoomed(false);
                setSelected(item);
              }}
              className="block size-full text-left focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-collection-focus"
            >
              <span className="relative block aspect-[3/4] bg-mist">
                <Image src={`/api/store/try-on-image?id=${item.id}`} alt="" fill unoptimized className="object-cover" />
                <span className="absolute top-6 right-6 grid size-24 place-items-center rounded-full bg-surface text-store-plum-ink shadow-soft">
                  <Maximize2 aria-hidden="true" className="size-12" />
                </span>
              </span>
              <span className="block p-7 text-caption wrap-anywhere">{item.product_title}</span>
            </button>
          </li>
        ))}
      </ul>

      <dialog
        ref={dialogRef}
        aria-labelledby={titleId}
        onClose={() => setSelected(null)}
        onClick={(event) => {
          if (event.target === event.currentTarget) event.currentTarget.close();
        }}
        className="design-scale fixed inset-0 m-auto max-h-[calc(100dvh-2rem)] max-w-[min(calc(100%-2rem),var(--app-max-w))] overflow-y-auto overscroll-contain rounded-card bg-surface text-ink shadow-float backdrop:bg-ink/75 backdrop:backdrop-blur-[3px]"
        style={{ width: `max(240px, ${photoWidth})` }}
      >
        {selected && selectedImage && (
          <div>
            <h2 id={titleId} className="sr-only">Try-On Preview</h2>
            <div className="relative bg-mist">
              {hasImageError ? (
                <p role="status" className="px-12 pt-45 pb-14 text-center text-caption text-ink-muted">This photo couldn’t load. Close the preview and tap the photo to try again.</p>
              ) : (
                <div className="relative w-full" style={{ aspectRatio: previewRatio }}>
                  <div
                    ref={photoViewportRef}
                    role="region"
                    aria-label={isZoomed ? "Zoomed photo, scroll to pan" : "Try-on photo"}
                    tabIndex={isZoomed ? 0 : undefined}
                    className={cn("absolute inset-0", isZoomed ? "overflow-auto overscroll-contain focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-surface" : "overflow-hidden")}
                  >
                    <div className={cn("relative", isZoomed ? "size-[200%]" : "size-full")}>
                      <Image
                        src={selectedImage}
                        alt={selected.product_title}
                        fill
                        unoptimized
                        loading="eager"
                        onLoad={({ currentTarget: { naturalWidth, naturalHeight } }) => {
                          if (naturalWidth > 0 && naturalHeight > 0) setPreviewRatio(naturalWidth / naturalHeight);
                        }}
                        onError={() => setHasImageError(true)}
                        className="object-contain"
                      />
                    </div>
                  </div>
                </div>
              )}
              <button type="button" aria-label="Close preview" onClick={() => dialogRef.current?.close()} className={cn(PHOTO_CONTROL, "right-5")}>
                <X aria-hidden="true" className="size-15" />
              </button>
              {!hasImageError && (
                <button type="button" aria-label={isZoomed ? "Zoom out" : "Zoom in"} onClick={() => setIsZoomed((current) => !current)} className={cn(PHOTO_CONTROL, "left-5")}>
                  {isZoomed ? <ZoomOut aria-hidden="true" className="size-15" /> : <ZoomIn aria-hidden="true" className="size-15" />}
                </button>
              )}
            </div>
            <div className="space-y-7 border-t border-gold-trim/45 px-10 pt-8 pb-10">
              <p className="text-label leading-snug font-semibold wrap-anywhere text-store-plum-ink">{selected.product_title}</p>
              <div className="flex flex-wrap gap-5">
                <a href={`${selectedImage}&download=1`} className={cn(PREVIEW_ACTION, selected.productHref ? "border-gold-trim/55 bg-collection-cream/55 text-store-plum-ink hover:bg-collection-cream" : PRIMARY_ACTION)}>
                  <Download aria-hidden="true" className="size-14 shrink-0" />
                  Download
                </a>
                {selected.productHref && (
                  <Link href={selected.productHref} onNavigate={() => dialogRef.current?.close()} className={cn(PREVIEW_ACTION, PRIMARY_ACTION)}>
                    View product
                    <ArrowUpRight aria-hidden="true" className="size-14 shrink-0" />
                  </Link>
                )}
              </div>
            </div>
          </div>
        )}
      </dialog>
    </>
  );
}

"use client";

import { Expand } from "lucide-react";
import dynamic from "next/dynamic";
import Image from "@/components/shared/AppImage";
import { useState } from "react";
import { DetailHeader } from "@/components/layout/DetailHeader";
import { WishlistButton } from "@/components/shared/WishlistButton";
import { useSnapCarousel } from "@/hooks/useSnapCarousel";
import type { ProductImage } from "@/types/catalog";
import { GalleryDots } from "./GalleryDots";
import { ProductTryOnGalleryButton } from "./ProductTryOn";

const ImageLightbox = dynamic(() => import("./ImageLightbox").then((module) => module.ImageLightbox), {
  ssr: false,
});

type ProductHeroProps = {
  productId: string;
  images: ProductImage[];
  title: string;
};

export function ProductHero({ productId, images, title }: ProductHeroProps) {
  const { trackRef, activeIndex, handleScroll, scrollTo } = useSnapCarousel();
  const [isViewerOpen, setIsViewerOpen] = useState(false);
  const hasMany = images.length > 1;

  function handleViewerClose(lastIndex: number) {
    setIsViewerOpen(false);
    scrollTo(lastIndex, "auto");
  }

  return (
    <>
      <DetailHeader title="Product details" isPageTitle={false} compact />
      <div
        role="region"
        aria-roledescription="carousel"
        aria-label={`${title} photos`}
        className="relative h-340 overflow-hidden rounded-b-panel bg-mist"
      >
        <div
          ref={trackRef}
          onScroll={handleScroll}
          className="no-scrollbar flex h-full snap-x snap-mandatory overflow-x-auto overscroll-x-contain"
        >
          {images.map((image, index) => (
            <button
              key={image.src + index}
              type="button"
              onClick={() => setIsViewerOpen(true)}
              aria-label={`Open photo ${index + 1} of ${images.length} full screen`}
              className="relative h-full w-full shrink-0 snap-center snap-always focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-surface"
            >
              <Image
                src={image.src}
                alt={`${title}, photo ${index + 1}`}
                fill
                preload={index === 0}
                placeholder={image.blurDataUrl ? "blur" : "empty"}
                blurDataURL={image.blurDataUrl}
                sizes="(min-width: 480px) 480px, 100vw"
                className="object-cover object-top"
              />
            </button>
          ))}
        </div>
        <WishlistButton productId={productId} productTitle={title} className="absolute top-12 right-12 size-34 border border-line text-maroon after:-inset-4 [&_svg]:size-16" />
        <div className="pointer-events-none absolute inset-x-0 bottom-0 h-70 bg-linear-to-t from-ink/30 to-transparent" />
        <div className="pointer-events-none absolute inset-x-14 bottom-14 grid grid-cols-[1fr_auto_1fr] items-center">
          <ProductTryOnGalleryButton />
          {hasMany && (
            <div className="pointer-events-auto">
              <GalleryDots count={images.length} activeIndex={activeIndex} onSelect={scrollTo} />
            </div>
          )}
          <button
            type="button"
            onClick={() => setIsViewerOpen(true)}
            aria-label="View photos full screen"
            className="pointer-events-auto relative col-start-3 grid size-34 place-items-center justify-self-end rounded-full border border-surface/40 bg-ink/25 text-surface backdrop-blur-md transition-transform duration-150 ease-brand after:absolute after:-inset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-surface active:scale-[.92] motion-reduce:transition-none"
          >
            <Expand strokeWidth={1.75} aria-hidden="true" className="size-16" />
          </button>
        </div>
      </div>
      {isViewerOpen && (
        <ImageLightbox images={images} title={title} startIndex={activeIndex} onClose={handleViewerClose} />
      )}
    </>
  );
}

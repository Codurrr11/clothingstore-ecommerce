"use client";

import Image from "@/components/shared/AppImage";
import logo from "@/assets/logo/rk-logo.webp";
import { useStoreLogo } from "@/components/providers/BrandingProvider";
import { cn } from "@/lib/cn";

type BrandLogoProps = {
  className?: string;
  sizes: string;
  isPriority?: boolean;
};

/** Height is set by the caller via className; width follows the logo's aspect ratio. */
export function BrandLogo({ className, sizes, isPriority = false }: BrandLogoProps) {
  const storeLogo = useStoreLogo();
  return (
    <Image
      src={storeLogo || logo}
      width={logo.width}
      height={logo.height}
      unoptimized={Boolean(storeLogo)}
      alt="Clothing Store — Pure Silks, Fancy Sarees"
      sizes={sizes}
      preload={isPriority}
      className={cn("w-auto max-w-full object-contain select-none", className)}
      draggable={false}
    />
  );
}

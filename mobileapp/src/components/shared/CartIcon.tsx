"use client";

import { type LucideIcon, ShoppingCart } from "lucide-react";
import { useEffect, useRef } from "react";
import { useCartStore } from "@/store/cart";

export function CartIcon({ icon: Icon = ShoppingCart, className, strokeWidth = 1.75 }: { icon?: LucideIcon; className?: string; strokeWidth?: number }) {
  const icon = useRef<SVGSVGElement>(null);

  useEffect(() => {
    let animation: Animation | undefined;
    const unsubscribe = useCartStore.subscribe((cart, previous) => {
      if (cart.additions === previous.additions || window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
      animation?.cancel();
      animation = icon.current?.animate?.(
        [{ transform: "translateY(0) scale(1)" }, { transform: "translateY(-4px) scale(1.22)", offset: 0.45 }, { transform: "translateY(0) scale(1)" }],
        { duration: 350, easing: "ease-out" },
      );
    });
    return () => {
      unsubscribe();
      animation?.cancel();
    };
  }, []);

  return <Icon ref={icon} aria-hidden="true" strokeWidth={strokeWidth} className={className} />;
}

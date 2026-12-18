import Image from "@/components/shared/AppImage";
import patolaSaree from "@/assets/products/patola-saree-back.webp";
import { BrandLogo } from "@/components/shared/BrandLogo";
import { Button } from "@/components/ui/Button";
import { ROUTES } from "@/lib/constants";

const TAG_CLASS = "absolute font-display text-chip tracking-wider text-surface uppercase";

export function OnboardingScreen() {
  return (
    <main className="design-scale relative flex min-h-dvh flex-col overflow-hidden bg-onboarding pt-[calc(var(--du)*24+env(safe-area-inset-top))]">
      <div className="relative z-10 px-22">
        <BrandLogo
          isPriority
          sizes="(min-width: 480px) 160px, 34vw"
          className="h-56 animate-rise motion-reduce:animate-none"
        />
        <h1 className="mt-20 animate-rise font-display text-display-xl text-surface motion-reduce:animate-none">
          Discover best
          <br />
          saree deals
          <br />
          made for you
        </h1>
        <p className="mt-12 animate-rise text-label text-surface/90 [animation-delay:120ms] motion-reduce:animate-none">
          A smarter way to shop sarees: handpicked, trusted, and made for your style.
        </p>
        <div role="img" aria-label="Step 1 of 3" className="mt-20 flex items-center gap-4">
          <span className="h-4 w-18 rounded-full bg-surface" />
          <span className="h-4 w-8 rounded-full bg-surface/50" />
          <span className="h-4 w-8 rounded-full bg-surface/50" />
        </div>
      </div>

      <div className="relative mt-8 min-h-260 flex-1">
        <Image
          src={patolaSaree}
          alt="Model in a red and black patola saree"
          fill
          preload
          sizes="(min-width: 480px) 480px, 100vw"
          className="animate-rise object-contain object-bottom [animation-delay:200ms] motion-reduce:animate-none"
        />
        <span className={`${TAG_CLASS} top-40 right-28 rotate-[-8deg]`}>Trending</span>
        <span className={`${TAG_CLASS} top-1/2 right-14 rotate-[38deg]`}>Let&apos;s explore</span>
        <span className={`${TAG_CLASS} bottom-1/3 left-18 rotate-[-32deg]`}>Find your drape</span>
      </div>

      <div className="absolute inset-x-0 bottom-0 z-10 bg-linear-to-t from-indigo-deep via-indigo-deep/80 to-transparent px-20 pt-40 pb-[calc(var(--du)*22+env(safe-area-inset-bottom))]">
        <Button href={ROUTES.home} className="w-full">
          Get started
        </Button>
      </div>
    </main>
  );
}

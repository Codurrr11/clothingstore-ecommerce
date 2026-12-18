import Image from "@/components/shared/AppImage";
import Link from "next/link";
import { BrandLogo } from "@/components/shared/BrandLogo";
import { CartCountBadge } from "@/components/shared/CartCountBadge";
import { CartIcon } from "@/components/shared/CartIcon";
import { CatalogSearch } from "@/components/shared/CatalogSearch";
import { NotificationBell } from "@/components/shared/NotificationBell";
import { WishlistLink } from "@/components/shared/WishlistLink";
import { Skeleton } from "@/components/ui/Skeleton";
import { ROUTES } from "@/lib/constants";
import { getCurrentUser } from "@/services/user";
import { CollapsibleSearchHeader } from "./CollapsibleSearchHeader";

const HEADER_CLASS = "rounded-b-[26px] bg-store-plum px-14 pt-[calc(var(--du)*9+env(safe-area-inset-top))] pb-8 text-[#fff7ec] [--catalog-search-height:max(39px,calc(var(--du)*29))]";

const ACTION_GROUP_CLASS =
  "flex shrink-0 items-center gap-[6px]";

const ACTION_SIZE = "size-[clamp(28px,calc(var(--du)*23),33px)]";

const ROUND_ICON_CLASS =
  `relative flex ${ACTION_SIZE} items-center justify-center rounded-full border border-[#d8ac66]/65 bg-[#35123e]/45 text-[#fff7ec] after:absolute after:-inset-x-[2px] after:top-1/2 after:h-[44px] after:-translate-y-1/2 [&>svg]:size-[clamp(14px,calc(var(--du)*12),17px)]`;

const PRESS_CLASS =
  "transition-[background-color,transform] duration-150 ease-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-surface active:scale-[.95] motion-reduce:transition-none";

export async function GreetingHeader({ showNotificationAlerts = false }: { showNotificationAlerts?: boolean }) {
  const user = await getCurrentUser();

  return (
    <CollapsibleSearchHeader className={HEADER_CLASS} search={<CatalogSearch />}>
      <div className="flex items-center justify-between gap-12">
        <Link href={ROUTES.home} aria-label="Clothing Store home" className={`shrink-0 ${PRESS_CLASS}`}>
          <BrandLogo isPriority sizes="(min-width: 480px) 127px, 26.5vw" className="h-35" />
        </Link>
        <div className={ACTION_GROUP_CLASS}>
          <WishlistLink className={`${ROUND_ICON_CLASS} ${PRESS_CLASS} hover:bg-surface/10`} />
          <NotificationBell userId={user?.id} showAlerts={showNotificationAlerts} className={`${ROUND_ICON_CLASS} ${PRESS_CLASS} hover:bg-surface/10`} />
          <Link href={ROUTES.cart} className={`${ROUND_ICON_CLASS} ${PRESS_CLASS} hover:bg-surface/10`}>
            <span className="sr-only">Cart</span>
            <CartIcon className="size-14" />
            <CartCountBadge className="-top-2 -right-2 h-12! min-w-12! bg-[#edc447] px-3! text-[#38113e] ring-0!" />
          </Link>
          <Link
            href={user ? ROUTES.account : ROUTES.login}
            aria-label={user ? `Profile, ${user.name}` : "Log in"}
            className={`${ROUND_ICON_CLASS} ${PRESS_CLASS} bg-[#fff9ee]!`}
          >
            {user && user.avatar.src !== "/icons/icon-512.png" ? (
              <Image src={user.avatar.src} alt="" fill unoptimized className="rounded-full object-cover object-top" />
            ) : (
              <span aria-hidden="true" className="font-display text-[clamp(13px,calc(var(--du)*12),17px)] font-semibold tracking-[-0.12em] text-[#421748]">RK</span>
            )}
          </Link>
        </div>
      </div>
    </CollapsibleSearchHeader>
  );
}

export function GreetingHeaderSkeleton() {
  return (
    <div className={`sticky-app-header shadow-[0_6px_16px_-6px_#42174880] ${HEADER_CLASS}`}>
      <div className="flex items-center justify-between">
        <Skeleton className="h-35 w-89 rounded-field bg-surface/15!" />
        <div className={ACTION_GROUP_CLASS}>
          {[0, 1, 2, 3].map((key) => <Skeleton key={key} className={`${ACTION_SIZE} rounded-full bg-surface/15!`} />)}
        </div>
      </div>
      <Skeleton className="mt-8 h-[var(--catalog-search-height)] rounded-full bg-surface/15!" />
    </div>
  );
}

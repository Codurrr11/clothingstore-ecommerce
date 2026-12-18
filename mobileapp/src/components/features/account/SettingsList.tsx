"use client";

import { appPath } from "@/lib/app-path";
import { ChevronRight, FileText, Headset, Heart, LogOut, type LucideIcon, MapPin, Package, ScanFace, UserRound } from "lucide-react";
import Link from "next/link";
import { useState } from "react";
import { ROUTES } from "@/lib/constants";
import { storeRequest } from "@/lib/store-request";

const SETTINGS: { title: string; links: { label: string; href: string; icon: LucideIcon }[] }[] = [
  { title: "Account", links: [
    { label: "Personal Information", href: ROUTES.profileInfo, icon: UserRound },
    { label: "Saved Addresses", href: ROUTES.addresses, icon: MapPin },
  ] },
  { title: "Shopping", links: [
    { label: "My Orders", href: ROUTES.orders, icon: Package },
    { label: "My Wishlist", href: ROUTES.wishlist, icon: Heart },
    { label: "My Try-On Photos", href: ROUTES.tryOnGallery, icon: ScanFace },
  ] },
  { title: "Support", links: [
    { label: "Help Center", href: ROUTES.help, icon: Headset },
    { label: "Terms and Conditions", href: ROUTES.terms, icon: FileText },
  ] },
];

export function SettingsList() {
  const [loggingOut, setLoggingOut] = useState(false);
  const [logoutError, setLogoutError] = useState(false);

  async function logOut() {
    setLoggingOut(true);
    setLogoutError(false);
    try {
      await storeRequest("logout", {});
      window.location.replace(appPath(ROUTES.login));
    } catch {
      setLogoutError(true);
      setLoggingOut(false);
    }
  }
  return (
    <section aria-labelledby="settings" className="mt-18">
      <h2 id="settings" className="font-display text-display-sm font-semibold text-store-plum-ink">
        Settings
      </h2>
      <div className="mt-10 grid gap-11">
        {SETTINGS.map(({ title, links }) => (
          <div key={title}>
            <h3 className="mb-5 px-3 text-caption font-semibold text-maroon">{title}</h3>
            <ul className="divide-y divide-line rounded-card border border-gold-trim/35 bg-surface shadow-soft">
              {links.map(({ label, href, icon: Icon }) => (
                <li key={href} className="first:rounded-t-card last:rounded-b-card">
                  <Link href={href} className="group flex min-h-[44px] items-center gap-8 rounded-[inherit] px-10 py-6 hover:bg-mist focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary">
                    <span className="grid size-26 shrink-0 place-items-center rounded-field bg-grain-cream text-store-plum-ink">
                      <Icon strokeWidth={1.75} aria-hidden="true" className="size-14" />
                    </span>
                    <span className="min-w-0 flex-1 text-label font-semibold">{label}</span>
                    <ChevronRight strokeWidth={1.75} aria-hidden="true" className="size-13 shrink-0 text-maroon/70 motion-safe:transition-transform motion-safe:group-hover:translate-x-1" />
                  </Link>
                </li>
              ))}
            </ul>
          </div>
        ))}
      </div>
      <button type="button" onClick={logOut} disabled={loggingOut} className="mt-11 flex min-h-[44px] w-full items-center justify-center gap-6 rounded-card border border-danger/25 bg-surface px-10 text-label font-semibold text-danger hover:bg-danger/5 focus-visible:outline-2 focus-visible:outline-offset-2 disabled:opacity-60">
        <LogOut aria-hidden="true" className="size-14" />
        {loggingOut ? "Logging out…" : "Log out"}
      </button>
      {logoutError && <p role="alert" className="mt-6 text-caption text-danger">Could not log out. Please try again.</p>}
      <p className="mt-10 text-center text-caption text-ink-muted">Design By <span className="font-semibold text-store-plum-ink">Shineing.digital</span></p>
    </section>
  );
}

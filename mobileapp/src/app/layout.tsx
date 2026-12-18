import { appPath } from "@/lib/app-path";
import type { Metadata, Viewport } from "next";
import { Playfair_Display, Inter } from "next/font/google";
import type { ReactNode } from "react";
import { AppToaster } from "@/components/providers/AppToaster";
import { BrandingProvider } from "@/components/providers/BrandingProvider";
import { getStoreContent } from "@/services/store-content";
import "./globals.css";

const inter = Inter({
  subsets: ["latin"],
  weight: ["400", "500", "600", "700"],
  variable: "--font-inter",
  display: "swap",
});

const playfair = Playfair_Display({
  subsets: ["latin"],
  weight: ["500", "600"],
  variable: "--font-playfair",
  display: "swap",
});

export const dynamic = "force-dynamic";

export async function generateMetadata(): Promise<Metadata> {
  const content = await getStoreContent().catch(() => null);
  return {
    title: "Clothing Store",
    description: content?.about.body || "Shop sarees from Clothing Store.",
    icons: {
      icon: { url: appPath(content?.favicon || "/icons/icon-512.png") },
      apple: { url: appPath("/icons/apple-touch-icon.png"), sizes: "180x180" },
    },
  };
}

export const viewport: Viewport = {
  width: "device-width",
  initialScale: 1,
  viewportFit: "cover",
  themeColor: "#32103d",
};

type RootLayoutProps = {
  children: ReactNode;
};

export default async function RootLayout({ children }: RootLayoutProps) {
  const content = await getStoreContent().catch(() => null);
  return (
    <html lang="en" className={`${inter.variable} ${playfair.variable}`}>
      <body className="bg-surface font-sans text-ink antialiased">
        <BrandingProvider logo={content?.logo ?? ""}>
          <div className="mx-auto min-h-dvh max-w-(--app-max-w) overflow-x-clip bg-app-glow">{children}</div>
        </BrandingProvider>
        <AppToaster />
      </body>
    </html>
  );
}

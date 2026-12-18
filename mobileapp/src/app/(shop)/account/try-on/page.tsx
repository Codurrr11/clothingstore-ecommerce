import Link from "next/link";
import { redirect } from "next/navigation";
import { TryOnGallery } from "@/components/features/account/TryOnGallery";
import { DetailHeader } from "@/components/layout/DetailHeader";
import { ROUTES } from "@/lib/constants";
import { getCatalogData } from "@/services/catalog-data";
import { getAccountData } from "@/services/user";

type Gallery = {
  items: { id: number; product_id?: number | string | null; product_title: string }[];
  hasMore: boolean;
};

export default async function TryOnGalleryPage({ searchParams }: { searchParams: Promise<{ page?: string }> }) {
  const page = Math.max(0, Math.min(10000, Math.trunc(Number((await searchParams).page) || 0)));
  const gallery = await getAccountData<Gallery>("gallery", { page: String(page) });
  if (!gallery) redirect(`${ROUTES.login}?next=${encodeURIComponent(ROUTES.tryOnGallery)}`);
  const catalog = gallery.items.length ? await getCatalogData().catch(() => null) : null;
  const slugById = new Map<string, string>();
  const slugByTitle = new Map<string, string | null>();
  for (const product of catalog?.products ?? []) {
    slugById.set(product.id, product.slug);
    const title = product.title.trim();
    slugByTitle.set(title, slugByTitle.has(title) ? null : product.slug);
  }
  const photos = gallery.items.map(({ id, product_id, product_title }) => {
    const slug = product_id == null
      ? slugByTitle.get(product_title.trim())
      : slugById.get(String(product_id));
    return { id, product_title, productHref: slug ? ROUTES.product(slug) : undefined };
  });
  return (
    <main className="pb-24">
      <DetailHeader title="My Try-On Photos" fallbackHref={ROUTES.account} compact />
      <div className="px-14 pt-16">
        {photos.length > 0 ? <TryOnGallery items={photos} /> : <p className="text-body text-ink-muted">Your saved try-on photos will appear here.</p>}
        <nav aria-label="Gallery pages" className="mt-12 flex justify-between text-label">
          {page > 0 && <Link href={`${ROUTES.tryOnGallery}?page=${page - 1}`}>Previous</Link>}
          {gallery.hasMore && <Link href={`${ROUTES.tryOnGallery}?page=${page + 1}`} className="ml-auto">Next</Link>}
        </nav>
      </div>
    </main>
  );
}

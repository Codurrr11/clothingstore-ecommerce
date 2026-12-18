import { Star } from "lucide-react";
import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import { ProductActions } from "@/components/features/product/ProductActions";
import { ProductDescription } from "@/components/features/product/ProductDescription";
import { ProductGuide } from "@/components/features/product/ProductGuide";
import { ProductHero } from "@/components/features/product/ProductHero";
import { getProductReviews, ProductReviews } from "@/components/features/product/ProductReviews";
import { ProductTryOn } from "@/components/features/product/ProductTryOn";
import { RetailProductBenefits, RetailProductDetails } from "@/components/features/product/RetailProductDetails";
import { ROUTES } from "@/lib/constants";
import { formatRating } from "@/lib/format";
import { getProductBySlug } from "@/services/products";

type ProductPageProps = {
  params: Promise<{ slug: string }>;
};

const COLLECTION_LABEL_CLASS = "text-[length:calc(var(--du)*8)] font-semibold tracking-[.06em] text-maroon uppercase";

export const dynamic = "force-dynamic";

export async function generateMetadata({ params }: ProductPageProps): Promise<Metadata> {
  const product = await getProductBySlug((await params).slug);
  return { title: product ? `${product.title} | Clothing Store` : "Clothing Store" };
}

export default async function ProductPage({ params }: ProductPageProps) {
  const product = await getProductBySlug((await params).slug);
  if (!product) {
    notFound();
  }

  const { retail } = product;
  const specs = ([
    ["Blouse", product.specifications?.blouse],
    ["Length", product.specifications?.length],
    ["Washing", product.specifications?.care],
    ["Color", product.colors.join(", ")],
    ["Border", product.specifications?.border],
    ["Weave", product.specifications?.weave],
    ["Fabric", retail ? undefined : product.fabric],
  ] as const).filter(([, value]) => Boolean(value));
  const reviews = await getProductReviews(product.id);
  const reviewCount = reviews?.count ?? product.reviewCount;
  const rating = reviews?.rating ?? product.rating;
  const reviewSummary = reviewCount > 0
    ? `${formatRating(rating)} · ${reviewCount} ${reviewCount === 1 ? "review" : "reviews"}`
    : "No reviews yet";

  return (
    <main className="pb-160">
      <ProductHero productId={product.id} images={product.images} title={product.title} />
      <div className="mx-auto w-[95%] animate-rise pt-18 motion-reduce:animate-none">
        <section aria-labelledby="product-title" className="overflow-hidden rounded-panel border border-line bg-surface shadow-soft">
          <div className="px-14 pt-14 pb-12">
            <div className="flex flex-wrap items-center justify-between gap-x-8 gap-y-4 text-chip">
              {retail ? (
                <Link href={ROUTES.collection(product.mainCategory, product.category)} className={`${COLLECTION_LABEL_CLASS} hover:underline focus-visible:outline-2`}>
                  {retail.collectionName}
                </Link>
              ) : <p className={COLLECTION_LABEL_CLASS}>{product.fabric} Collection</p>}
              {product.sku && <p className="rounded-full bg-mist px-7 py-3 text-ink-muted">SKU {product.sku}</p>}
            </div>
            <h1 id="product-title" className="mt-7 font-display text-[length:calc(var(--text-display-lg)*0.9)] leading-[var(--text-display-lg--line-height)] text-pretty">{product.title}</h1>
            <div className="mt-9 flex flex-wrap items-center gap-x-9 gap-y-5 text-caption">
              <p className="flex items-center gap-4 text-ink-muted">
                <Star aria-hidden="true" className="size-13 shrink-0 fill-star text-star" />
                <a href="#product-reviews" className="underline underline-offset-3" aria-label={`View ratings and reviews. ${reviewSummary}`}>{reviewSummary}</a>
              </p>
              <p className={product.stock > 0
                ? "flex items-center gap-3 rounded-full bg-success/10 px-7 py-3 text-chip font-semibold text-success-ink"
                : "flex items-center gap-3 rounded-full bg-mist px-7 py-3 text-chip font-semibold text-maroon"}>
                <span aria-hidden="true" className="size-5 rounded-full bg-current" />
                {product.stock > 0 ? "In stock" : "Out of stock"}
              </p>
              {retail && product.stock > 0 && <p className="text-chip text-ink-muted">Ships within 24 hrs</p>}
            </div>
            {product.colors.length > 0 && (
              <p className="mt-8 flex items-center gap-6 text-caption">
                {product.palette.length > 0 && (
                  <span aria-hidden="true" className="flex size-15 shrink-0 overflow-hidden rounded-full border border-ink/10">
                    {product.palette.map((colour) => <span key={colour} className="flex-1" style={{ backgroundColor: colour }} />)}
                  </span>
                )}
                <span><span className="text-ink-muted">Colour </span><span className="font-semibold">{product.colors.join(", ")}</span></span>
              </p>
            )}
          </div>
        </section>
        {retail && <RetailProductBenefits retailUrl={retail.url} />}
        <section aria-labelledby="specifications" className="mt-18 overflow-hidden rounded-card border border-line bg-surface">
          <div className="flex items-center justify-between gap-8 border-b border-line bg-mist px-11 py-9">
            <h2 id="specifications" className="text-caption font-semibold tracking-widest text-maroon uppercase">Specifications</h2>
            <p className="text-micro text-ink-muted">{specs.length} details</p>
          </div>
          <dl className="divide-y divide-line">
            {specs.map(([label, value]) => (
              <div key={label} className="grid grid-cols-[minmax(0,1fr)_minmax(0,2fr)] text-caption">
                <dt className="bg-mist/60 px-11 py-8 text-micro font-semibold tracking-wide text-ink-muted uppercase">{label}</dt>
                <dd className="px-10 py-8 font-medium">{value}</dd>
              </div>
            ))}
          </dl>
        </section>
        <ProductTryOn key={product.id} productId={product.id} productSlug={product.slug} productTitle={product.title} productPhoto={product.images[0]?.src} />
        <ProductDescription product={product} />
        <ProductGuide specifications={product.specifications} />
        <ProductReviews product={product} summary={reviews} />
        {retail && <RetailProductDetails retail={retail} />}
      </div>
      <ProductActions product={product} />
    </main>
  );
}

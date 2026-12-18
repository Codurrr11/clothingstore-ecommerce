import { MessageSquare, ShieldCheck, Star } from "lucide-react";
import { ROUTES } from "@/lib/constants";
import { formatRating } from "@/lib/format";
import { storeEndpoint } from "@/lib/store-backend";
import type { Product } from "@/types/catalog";
import { ProductReviewForm } from "./ProductReviewForm";

const STARS = [5, 4, 3, 2, 1] as const;

type ReviewSummary = {
  rating: number;
  count: number;
  breakdown: Record<number, number>;
  reviews: { id: string; name: string; city: string; date: string; rating: number; text: string }[];
};

export async function getProductReviews(id: string): Promise<ReviewSummary | null> {
  const url = storeEndpoint("reviews");
  url.searchParams.set("id", id);
  try {
    const response = await fetch(url, { next: { revalidate: 30 }, signal: AbortSignal.timeout(5000) });
    return response.ok ? await response.json() : null;
  } catch {
    return null;
  }
}

function ReviewStars({ rating }: { rating: number }) {
  return (
    <span aria-hidden="true" className="flex justify-center gap-2">
      {[...STARS].reverse().map((star) => (
        <Star key={star} className={star <= Math.round(rating) ? "size-12 fill-star text-star" : "size-12 text-ink-muted"} />
      ))}
    </span>
  );
}

export function ProductReviews({ product, summary }: { product: Product; summary: ReviewSummary | null }) {
  const count = summary?.count ?? product.reviewCount;
  const rating = summary?.rating ?? product.rating;

  return (
    <section id="product-reviews" aria-labelledby="product-reviews-title" className="mt-18 scroll-mt-12 space-y-9">
      <h2 id="product-reviews-title" className="font-display text-title font-semibold text-maroon">Ratings &amp; Reviews</h2>
      <div className="grid grid-cols-[minmax(0,1fr)_minmax(0,1.25fr)] items-center gap-10 rounded-card border border-line bg-surface p-12 shadow-soft">
        <div className="space-y-5 text-center">
          <p className="font-display text-display-lg font-semibold text-maroon" aria-label={count ? `${formatRating(rating)} out of 5 stars` : "Unrated"}>{count ? formatRating(rating) : "–"}</p>
          <ReviewStars rating={rating} />
          <p className="text-caption text-ink-muted">{count} verified {count === 1 ? "review" : "reviews"}</p>
        </div>
        {summary && (
          <ul aria-label="Rating breakdown" className="space-y-4 border-l border-line pl-10 text-micro text-ink-muted">
            {STARS.map((star) => {
              const total = summary.breakdown[star] ?? 0;
              return (
                <li key={star} className="flex items-center gap-5">
                  <span className="shrink-0">{star} {star === 1 ? "star" : "stars"}</span>
                  <span aria-hidden="true" className="h-4 flex-1 overflow-hidden rounded-full bg-line">
                    <span className="block h-full rounded-full bg-maroon" style={{ width: `${count ? total / count * 100 : 0}%` }} />
                  </span>
                  <span className="min-w-12 text-right tabular-nums">{total}</span>
                </li>
              );
            })}
          </ul>
        )}
      </div>
      <div className="pt-5">
        <h3 className="font-display text-title font-semibold text-maroon">Customer feedback</h3>
        {!summary ? <p className="mt-8 rounded-card border border-line bg-surface p-12 text-caption text-ink-muted">Reviews are temporarily unavailable.</p> : count === 0 ? (
          <p className="mt-8 flex items-center gap-7 rounded-card border border-line bg-surface p-12 text-caption text-ink-muted"><MessageSquare aria-hidden="true" className="size-14" /> No reviews yet for this saree.</p>
        ) : (
          <ul className="mt-8 grid gap-8">
            {summary.reviews.map((review) => {
              const initials = review.name.trim().split(/\s+/).slice(0, 2).map((word) => Array.from(word)[0]).join("");
              return (
                <li key={review.id} className="rounded-card border border-gold-trim/45 bg-surface px-12 pt-11 pb-10 shadow-soft">
                  <div className="flex flex-wrap items-center justify-between gap-x-8 gap-y-6">
                    <div className="flex min-w-0 flex-1 items-center gap-7">
                      <span aria-hidden="true" className="grid size-29 shrink-0 place-items-center rounded-full border border-gold-trim/50 bg-grain-cream font-display text-caption font-semibold text-maroon uppercase">{initials}</span>
                      <div className="min-w-0">
                        <h4 className="text-label font-semibold wrap-anywhere">{review.name}</h4>
                        <p className="text-micro text-ink-muted">{[review.city, review.date].filter(Boolean).join(" · ")}</p>
                      </div>
                    </div>
                    <span role="img" aria-label={`${review.rating} out of 5 stars`} className="shrink-0 rounded-full border border-gold-trim/35 bg-mist px-6 py-4"><ReviewStars rating={review.rating} /></span>
                  </div>
                  <p className="mt-8 border-t border-line pt-7 text-caption wrap-anywhere whitespace-pre-line">{review.text}</p>
                  <p className="mt-7 inline-flex items-center gap-3 rounded-full bg-success/10 px-5 py-3 text-micro font-semibold text-success-ink"><ShieldCheck aria-hidden="true" className="size-11 shrink-0" /> Verified buyer</p>
                </li>
              );
            })}
          </ul>
        )}
      </div>
      <ProductReviewForm key={product.id} productId={product.id} returnPath={`${ROUTES.product(product.slug)}#product-reviews`} />
    </section>
  );
}

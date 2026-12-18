"use client";

import { PenLine, ShieldCheck, Star } from "lucide-react";
import { type FormEvent, useState } from "react";
import { Button } from "@/components/ui/Button";
import { ROUTES } from "@/lib/constants";
import { storeRequest } from "@/lib/store-request";

type Eligibility = { can_review: true; csrf_token: string } | { can_review: false; reason: string; message: string };

export function ProductReviewForm({ productId, returnPath }: { productId: string; returnPath: string }) {
  const [eligibility, setEligibility] = useState<Eligibility>();
  const [pending, setPending] = useState(false);
  const [rating, setRating] = useState(5);
  const [message, setMessage] = useState("");
  const loginUrl = `${ROUTES.login}?next=${encodeURIComponent(returnPath)}`;

  async function checkEligibility() {
    setPending(true);
    setMessage("");
    try {
      setEligibility(await storeRequest<Eligibility>(`review-eligibility?id=${encodeURIComponent(productId)}`));
    } catch (error) {
      setMessage(error instanceof Error ? error.message : "Could not check review eligibility.");
    } finally {
      setPending(false);
    }
  }

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (!eligibility?.can_review || pending) return;
    const text = String(new FormData(event.currentTarget).get("review") ?? "").trim();
    if (text.length < 10) {
      setMessage("Please write at least 10 characters.");
      return;
    }
    setPending(true);
    setMessage("");
    try {
      await storeRequest(`review?id=${encodeURIComponent(productId)}`, { rating, text, csrf: eligibility.csrf_token });
      setEligibility({ can_review: false, reason: "already_pending", message: "Your review was submitted and is awaiting approval." });
    } catch (error) {
      setMessage(error instanceof Error ? error.message : "Could not submit your review.");
    } finally {
      setPending(false);
    }
  }

  return (
    <div className="rounded-card border border-gold-trim/55 bg-grain-cream p-12 text-center">
      <h3 className="font-display text-title font-semibold">Write a review</h3>
      {eligibility?.can_review ? (
        <form onSubmit={submit} className="mt-7 space-y-8 text-left">
          <fieldset disabled={pending}>
            <legend className="text-label font-semibold">Your rating</legend>
            <div className="mt-4 flex gap-4">
              {[1, 2, 3, 4, 5].map((star) => (
                <label key={star} className="relative grid min-h-[36px] min-w-[36px] cursor-pointer place-items-center rounded-full focus-within:outline-2">
                  <input type="radio" name="rating" value={star} checked={rating === star} onChange={() => setRating(star)} className="sr-only" aria-label={`${star} ${star === 1 ? "star" : "stars"}`} />
                  <Star aria-hidden="true" className={star <= rating ? "size-17 fill-star text-star" : "size-17 text-ink-muted"} />
                </label>
              ))}
            </div>
          </fieldset>
          <label className="block text-label font-semibold">
            Your review
            <textarea name="review" rows={4} minLength={10} maxLength={3000} required readOnly={pending} className="mt-4 block w-full rounded-field border border-line bg-surface p-8 text-body font-normal" />
          </label>
          <div className="flex items-center gap-8">
            <Button type="submit" className="gap-4" isDisabled={pending}>{pending ? "Submitting…" : "Submit review"}</Button>
            <button type="button" className="text-label font-semibold text-maroon underline" disabled={pending} onClick={() => { setEligibility(undefined); setRating(5); setMessage(""); }}>Cancel</button>
          </div>
        </form>
      ) : eligibility ? (
        <div className="mt-7 space-y-7">
          <p role="status" className="text-caption text-ink-muted">{eligibility.message}</p>
          {eligibility.reason === "not_logged_in" && <Button href={loginUrl}>Sign in to review</Button>}
        </div>
      ) : (
        <div className="mt-7 space-y-7">
          <p className="flex items-center justify-center gap-4 text-caption text-ink-muted"><ShieldCheck aria-hidden="true" className="size-13 shrink-0" /> Available after your order is delivered.</p>
          <Button className="gap-5" onClick={checkEligibility} isDisabled={pending}><PenLine aria-hidden="true" className="size-14" /> {pending ? "Checking…" : "Post a review"}</Button>
        </div>
      )}
      {message && <p role="alert" className="mt-6 text-caption text-danger">{message}</p>}
    </div>
  );
}

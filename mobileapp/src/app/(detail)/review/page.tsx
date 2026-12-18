import type { Metadata } from "next";
import { redirect } from "next/navigation";
import { ProductReviewForm } from "@/components/features/product/ProductReviewForm";
import { DetailHeader } from "@/components/layout/DetailHeader";
import { Button } from "@/components/ui/Button";
import { ROUTES } from "@/lib/constants";
import { getAccountData } from "@/services/user";
import type { Order, OrderItem } from "@/types/catalog";

export const metadata: Metadata = {
  title: "Review your order | Clothing Store",
};

type ReviewPageProps = {
  searchParams: Promise<{ order?: string | string[] }>;
};

export default async function ReviewPage({ searchParams }: ReviewPageProps) {
  const { order } = await searchParams;
  if (typeof order !== "string" || !order) redirect(ROUTES.orders);

  const returnPath = ROUTES.review(order);
  const orders = await getAccountData<Order[]>("orders", { id: order });
  if (!orders) redirect(`${ROUTES.login}?next=${encodeURIComponent(returnPath)}`);

  const purchase = orders.find(({ id }) => id === order);
  const reviewable = new Map<string, OrderItem>();
  if (purchase?.status === "delivered" && !purchase.closed) {
    for (const item of purchase.items) {
      if (/^[1-9][0-9]*$/.test(item.productId)) reviewable.set(item.productId, item);
    }
  }

  return (
    <main className="min-h-dvh">
      <DetailHeader title="Review your order" fallbackHref={ROUTES.orders} hasCartLink={false} />
      <div className="space-y-12 px-14 pt-12 pb-24">
        {reviewable.size > 0 ? (
          <ul className="grid gap-12">
            {[...reviewable.values()].map((item) => (
              <li key={item.productId} className="space-y-5">
                <h2 className="font-display text-title font-semibold">{item.title}</h2>
                <ProductReviewForm productId={item.productId} returnPath={returnPath} />
              </li>
            ))}
          </ul>
        ) : (
          <p className="rounded-card border border-line bg-surface p-12 text-label">
            {purchase ? "Reviews are available for eligible items after delivery." : "We could not find that order on your account."}
          </p>
        )}
        <Button href={ROUTES.orders} variant="light" className="w-full">Back to my orders</Button>
      </div>
    </main>
  );
}

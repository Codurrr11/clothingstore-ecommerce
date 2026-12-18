import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { ListingScreen } from "@/components/features/listing/ListingScreen";
import { ALL_CATEGORY_SLUG } from "@/lib/constants";
import { getMainCategories } from "@/services/categories";

type CategoryPageProps = {
  params: Promise<{ category: string }>;
};

export const dynamic = "force-dynamic";

export async function generateMetadata({ params }: CategoryPageProps): Promise<Metadata> {
  const { category } = await params;
  const categories = await getMainCategories();
  const name =
    category === ALL_CATEGORY_SLUG
      ? "All Sarees"
      : categories.find(({ slug }) => slug === category)?.name;
  return { title: name ? `${name} | Clothing Store` : "Clothing Store" };
}

export default async function CategoryPage({ params }: CategoryPageProps) {
  const { category } = await params;
  const categories = await getMainCategories();

  if (category !== ALL_CATEGORY_SLUG && !categories.some(({ slug }) => slug === category)) {
    notFound();
  }

  return <ListingScreen key={category} activeSlug={category} categories={categories} />;
}

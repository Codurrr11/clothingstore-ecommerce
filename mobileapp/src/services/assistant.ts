import { ASSISTANT_PRODUCT_LIMIT } from "@/lib/constants";
import { getCatalogData, type CatalogData } from "./catalog-data";
import type { AssistantIntent, AssistantReply, Product } from "@/types/catalog";

const INTENT_KEYWORDS: { intent: AssistantIntent; words: string[] }[] = [
  { intent: "track", words: ["track", "order", "where", "status"] },
  { intent: "delivery", words: ["delivery", "shipping", "cost", "charge"] },
  { intent: "discounts", words: ["discount", "offer", "sale", "coupon"] },
  { intent: "fabrics", words: ["fabric", "material", "types"] },
  { intent: "trending", words: ["trending", "popular", "top-rated", "top rated", "best"] },
  { intent: "recommend", words: ["recommend", "suggest", "wedding", "festive", "party", "style"] },
];

function detectIntent(message: string): AssistantIntent {
  const text = message.toLowerCase();
  return INTENT_KEYWORDS.find(({ words }) => words.some((word) => text.includes(word)))?.intent ?? "fallback";
}

function pickProducts(message: string, intent: AssistantIntent, products: Product[]): Product[] {
  const text = message.toLowerCase();
  const inStock = products.filter(({ stock, discount }) => stock > 0 && (intent !== "discounts" || discount > 0));
  const occasion = (["wedding", "festive", "party", "casual"] as const).find((name) => text.includes(name));
  const matches = occasion ? inStock.filter((product) => product.occasion === occasion) : inStock;
  const scoped = text.includes("silk") ? matches.filter(({ fabric }) => fabric.toLowerCase().includes("silk")) : matches;
  const ranked =
    intent === "trending" ? [...scoped].sort((a, b) => b.rating - a.rating || b.reviewCount - a.reviewCount) : scoped;
  return ranked.slice(0, ASSISTANT_PRODUCT_LIMIT);
}

function buildText(intent: AssistantIntent, { products, categories }: CatalogData): string {
  switch (intent) {
    case "track":
      return "Here is your latest order. Tap it to see where it is right now.";
    case "delivery":
      return "Delivery is free. Your order total and applicable GST are shown at checkout.";
    case "discounts": {
      const best = Math.max(0, ...products.map(({ discount }) => discount));
      return best > 0 ? `Browse sarees currently discounted by up to ${best}% off the MRP.` : "Enter a coupon at checkout to see whether it applies to your order.";
    }
    case "fabrics":
      return `Browse ${categories
        .flatMap(({ subCategories }) => subCategories.map(({ name }) => name))
        .slice(0, 8)
        .join(", ")} and more. Open Categories to see them all.`;
    case "trending":
      return "These are the sarees shoppers are loving right now.";
    case "recommend":
      return "Here are a few picks I think you will love.";
    case "fallback":
      return "I can help you track an order, find sarees for an occasion, or answer questions about delivery and offers. Try one of those!";
  }
}

export async function getAssistantReply(message: string): Promise<AssistantReply> {
  const catalog = await getCatalogData();
  const intent = detectIntent(message);
  const showsProducts = intent === "trending" || intent === "recommend" || intent === "discounts";
  return { intent, text: buildText(intent, catalog), products: showsProducts ? pickProducts(message, intent, catalog.products) : [] };
}

import type { StaticImageData } from "next/image";
import ivorySaree from "@/assets/products/ivory-parrot-saree.webp";
import lemonSaree from "@/assets/products/lemon-printed-saree.webp";
import mustardSaree from "@/assets/products/mustard-silk-saree.webp";
import orangeSaree from "@/assets/products/orange-leaf-saree.webp";
import patolaSaree from "@/assets/products/patola-saree-back.webp";
import purpleSaree from "@/assets/products/purple-leaf-saree.webp";
import kanchiPattuModel from "@/assets/products/rkc69136-ai-model-v2.webp";
import kanchiPattuFlat from "@/assets/products/rkc69136-ai-static-v2.webp";
import kanchiPattuFront from "@/assets/products/rkc69136-original-1.webp";
import kanchiPattuDetail from "@/assets/products/rkc69136-original-2.webp";
import kanchiPattuBorder from "@/assets/products/rkc69136-original-3.webp";
import pinkKanthaModel from "@/assets/products/rkc69278-ai-model-v2.webp";
import pinkKanthaFlat from "@/assets/products/rkc69278-ai-static-v2.webp";
import pinkKanthaFront from "@/assets/products/rkc69278-original-1.webp";
import pinkKanthaDetail from "@/assets/products/rkc69278-original-2.webp";
import pinkKanthaBorder from "@/assets/products/rkc69278-original-3.webp";
import blueSaree from "@/assets/products/royal-blue-floral-saree.webp";
import leheriyaSaree from "@/assets/products/yellow-leheriya-saree.webp";
import { kanchiPattuRetail } from "@/mocks/kanchi-pattu-retail";
import { toSlug } from "@/lib/slug";
import type {
  Collection,
  MainCategory,
  Occasion,
  Product,
  ProductImage,
  SubCategory,
  User,
} from "@/types/catalog";

const PRICE_START = 1499;
const PRICE_STEP = 137;
const PRICE_SPREAD = 7000;
const MRP_MARKUP = 1.3;
/** Spreads each collection through the All feed instead of listing them one after another. */
const FEED_SHUFFLE_STEP = 47;

type MainCategorySeed = Omit<MainCategory, "id" | "subCategories"> & {
  /** Saree counts per collection, taken from the live desktop site. */
  collections: { name: string; count: number }[];
};

const MAIN_CATEGORY_SEEDS: MainCategorySeed[] = [
  {
    slug: "fabric",
    name: "Fabric",
    subCategoryTitle: "Find Your Fabric",
    collections: [
      { name: "Georgette", count: 5 },
      { name: "Tussar Silk", count: 5 },
      { name: "Ikkat", count: 5 },
      { name: "Dupion Silk", count: 1 },
      { name: "Tissue Silk", count: 5 },
      { name: "Organza", count: 5 },
      { name: "Dola Silk", count: 5 },
      { name: "Chanderi", count: 5 },
      { name: "Cotton", count: 5 },
      { name: "Patola Sarees", count: 2 },
      { name: "Bhagalpuri Silk", count: 5 },
      { name: "Kota", count: 5 },
      { name: "Linen", count: 5 },
      { name: "Maheswari Silk", count: 3 },
      { name: "Soft Silks", count: 5 },
      { name: "Chapa Silk", count: 5 },
      { name: "Bandini Sarees", count: 4 },
    ],
  },
  {
    slug: "handloom-sarees",
    name: "Handloom Sarees",
    subCategoryTitle: "Find Your Handloom",
    collections: [
      { name: "Kollam Sarees", count: 5 },
      { name: "Mangalgiri Sico", count: 5 },
      { name: "Bengali Cotton", count: 2 },
      { name: "Uppada Sico", count: 1 },
    ],
  },
  {
    slug: "office-wear",
    name: "Office Wear",
    subCategoryTitle: "Find Your Office Look",
    collections: [
      { name: "Chiffon", count: 5 },
      { name: "Georgette", count: 5 },
    ],
  },
  {
    slug: "featured",
    name: "Featured",
    subCategoryTitle: "Find Your Favourite",
    collections: [
      { name: "Fancy Sarees", count: 5 },
      { name: "Pattu Sarees", count: 5 },
      { name: "Work Sarees", count: 5 },
    ],
  },
];

function toSubCategory(name: string): SubCategory {
  const slug = toSlug(name);
  return { id: slug, slug, name };
}

export const mockMainCategories: MainCategory[] = MAIN_CATEGORY_SEEDS.map(
  ({ collections, ...main }) => ({
    ...main,
    id: main.slug,
    subCategories: collections.map(({ name }) => toSubCategory(name)),
  }),
);

const OCCASION_CYCLE: Occasion[] = ["festive", "wedding", "party", "casual"];

function toProductImage(image: StaticImageData): ProductImage {
  return { src: image.src, blurDataUrl: image.blurDataURL };
}

const kanchiPattuSaree: Product = {
  id: "rkc69136",
  sku: "RKC69136",
  retail: kanchiPattuRetail,
  slug: "kanchi-pattu-allover-scut-border-orange-with-pink-saree",
  title: "Kanchi Pattu AllOver Scut Border Orange With Pink Saree",
  images: [kanchiPattuModel, kanchiPattuFlat, kanchiPattuFront, kanchiPattuDetail, kanchiPattuBorder].map(toProductImage),
  price: 6090,
  mrp: 7919,
  discount: 23,
  fabric: "Kanchi Pattu",
  colors: ["Orange With Pink"],
  palette: ["#ec7a2c", "#e86a97"],
  occasion: "wedding",
  rating: 0,
  reviewCount: 0,
  // The listing shows availability and a purchase limit of 10, without an inventory count.
  stock: 10,
  mainCategory: "featured",
  category: "pattu-sarees",
  description: "An orange and pink Kanchi Pattu saree with a motif across the body and a cut border. Its festive colours suit weddings, engagements, pujas and celebrations.",
  specifications: {
    blouse: "0.8 m attached, unstitched",
    length: "6.3 m including the 0.8 m blouse piece",
    care: "Dry wash only",
    border: "All-over design with cut border",
    weave: "All-over design with cut border",
    careInstructions: "Dry wash only. Fold in cotton or muslin and refold from time to time. Iron on low heat through a cotton cloth and avoid sunlight, perfume and moisture.",
    heritage: "Kanchipuram, Tamil Nadu, is known for silk sarees with bold contrast borders worn at South Indian weddings.",
  },
};

const deepPinkKanthaSaree: Product = {
  id: "rkc69278",
  sku: "RKC69278",
  retail: {
    url: "https://clothingstore.in/party-wear-jute-kantha-galaxy-stone-work-deep-pink-with-green-saree",
    collectionName: "Work Sarees",
    collectionUrl: "https://clothingstore.in/work-sarees",
    relatedProducts: [],
  },
  slug: "party-wear-jute-kantha-galaxy-stone-work-deep-pink-with-green-saree",
  title: "Party Wear Jute Kantha Galaxy Stone Work Deep Pink With Green Saree",
  images: [pinkKanthaModel, pinkKanthaFlat, pinkKanthaFront, pinkKanthaDetail, pinkKanthaBorder].map(toProductImage),
  price: 1240,
  mrp: 1619,
  discount: 23,
  fabric: "Jute",
  colors: ["Deep Pink With Green"],
  palette: ["#e86a97", "#2f8a4a"],
  occasion: "party",
  rating: 0,
  reviewCount: 0,
  stock: 10,
  mainCategory: "featured",
  category: "work-sarees",
  description: "Deep pink and green jute with Kantha detailing and galaxy stone work that catches the light.\n\nWear it for a party, reception, sangeet or festive evening, paired with a designer blouse and statement jewellery.",
  specifications: {
    blouse: "0.8 m attached, unstitched",
    length: "6.3 m including the 0.8 m blouse piece",
    care: "Dry wash only",
    weave: "Kantha with galaxy stone work",
    careInstructions: "Dry wash only. Keep flat or loosely folded in muslin. Iron the reverse side on low heat, away from embroidery, stones and prints.",
    heritage: "Kantha is a hand-stitching tradition from Bengal. On this saree, stone work complements the embroidery.",
  },
};

/** Each photo with its short colour (for titles), full colour name (for filters) and swatch shades. */
const LOOKS: {
  color: string;
  colourName: string;
  palette: string[];
  image: ProductImage;
}[] = [
  {
    color: "Purple",
    colourName: "Purple With Gold",
    palette: ["#5b2a6e", "#c9a24a"],
    image: toProductImage(purpleSaree),
  },
  // This photo has a transparent background, so a blur preview would show through it.
  {
    color: "Red",
    colourName: "Red With Black",
    palette: ["#a3202b", "#1e1a1a"],
    image: { src: patolaSaree.src },
  },
  {
    color: "Orange",
    colourName: "Orange With Gold",
    palette: ["#e8692a", "#d4a64a"],
    image: toProductImage(orangeSaree),
  },
  {
    color: "Ivory",
    colourName: "Ivory With Pink",
    palette: ["#f3eee4", "#e0407a"],
    image: toProductImage(ivorySaree),
  },
  {
    color: "Royal Blue",
    colourName: "Royal Blue With Yellow",
    palette: ["#1f4fbf", "#f2d93b"],
    image: toProductImage(blueSaree),
  },
  {
    color: "Yellow",
    colourName: "Yellow With Red",
    palette: ["#f4c02e", "#d63a3a"],
    image: toProductImage(leheriyaSaree),
  },
  {
    color: "Lemon",
    colourName: "Lemon With Teal",
    palette: ["#f2e83a", "#1e8a8a"],
    image: toProductImage(lemonSaree),
  },
  {
    color: "Mustard",
    colourName: "Mustard With Brown",
    palette: ["#e7b521", "#5a2e1e"],
    image: toProductImage(mustardSaree),
  },
];

const unsortedProducts = MAIN_CATEGORY_SEEDS.flatMap(
  ({ slug: mainCategory, collections }) =>
    collections.flatMap(({ name, count }, collectionIndex) =>
      Array.from({ length: count }, (_, position) => ({
        mainCategory,
        subCategory: toSubCategory(name),
        lookIndex: (collectionIndex + position) % LOOKS.length,
      })),
    ),
);

/** Gallery photos per saree: its own look first, then two others, until real product shots arrive. */
const GALLERY_OFFSETS = [0, 1, 3];

const generatedProducts: Product[] = unsortedProducts
  .map(({ mainCategory, subCategory, lookIndex }, index) => {
    const look = LOOKS[lookIndex];
    const titleWord = subCategory.name.replace(" Sarees", "");
    const price = PRICE_START + ((index * PRICE_STEP) % PRICE_SPREAD);
    const mrp = Math.round(price * MRP_MARKUP);
    const title = `${look.color} ${titleWord} Saree`;

    return {
      id: `p${index + 1}`,
      slug: `${title.toLowerCase().replaceAll(" ", "-")}-${index + 1}`,
      title,
      images: GALLERY_OFFSETS.map((offset) => LOOKS[(lookIndex + offset) % LOOKS.length].image),
      price,
      mrp,
      discount: Math.round(((mrp - price) / mrp) * 100),
      fabric: titleWord,
      colors: [look.colourName],
      palette: look.palette,
      occasion: OCCASION_CYCLE[index % OCCASION_CYCLE.length],
      rating: 3.8 + (index % 12) / 10,
      reviewCount: (index * 53) % 900,
      stock: index % 17 === 0 ? 0 : (index % 9) + 1,
      mainCategory,
      category: subCategory.slug,
      description: `Drape yourself in this ${look.color.toLowerCase()} ${titleWord} saree, woven for an easy, graceful fall and a soft feel all day. It comes with a matching unstitched blouse piece and works beautifully for ${OCCASION_CYCLE[index % OCCASION_CYCLE.length]} occasions. Dry clean only to keep the colour and zari looking new.`,
      specifications: { blouse: "Matching, unstitched", care: "Dry clean only" },
    };
  })
  .sort(
    (a, b) =>
      ((Number(a.id.slice(1)) * FEED_SHUFFLE_STEP) % unsortedProducts.length) -
      ((Number(b.id.slice(1)) * FEED_SHUFFLE_STEP) % unsortedProducts.length),
  );

export const mockProducts: Product[] = [...generatedProducts, kanchiPattuSaree, deepPinkKanthaSaree];

export const mockUser: User = {
  id: "u1",
  name: "Priya Sharma",
  email: "priya.sharma@example.com",
  phone: "9876543210",
  gender: "female",
  avatar: toProductImage(ivorySaree),
  isVerified: true,
  stats: { totalOrders: 24, inProgress: 2 },
};

export const mockCollections: Collection[] = mockMainCategories.flatMap(
  (main) =>
    main.subCategories.map((sub) => {
      const products = mockProducts.filter(
        ({ mainCategory, category }) =>
          mainCategory === main.slug && category === sub.slug,
      );
      const reviewCount = products.reduce(
        (total, { reviewCount: count }) => total + count,
        0,
      );
      const rating =
        products.reduce((total, { rating: score }) => total + score, 0) /
        products.length;
      return {
        id: `${main.slug}-${sub.slug}`,
        slug: sub.slug,
        name: sub.name,
        mainSlug: main.slug,
        mainName: main.name,
        image: products[0].images[0],
        productCount: products.length,
        rating: Math.round(rating * 10) / 10,
        reviewCount,
      };
    }),
);

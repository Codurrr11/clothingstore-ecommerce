export type ProductImage = {
  src: string;
  blurDataUrl?: string;
};

export type SubCategory = {
  id: string;
  slug: string;
  name: string;
};

export type MainCategory = {
  id: string;
  slug: string;
  name: string;
  subCategoryTitle: string;
  subCategories: SubCategory[];
};

export type Occasion = "festive" | "wedding" | "party" | "casual";

export type Product = {
  id: string;
  sku?: string;
  retail?: {
    url: string;
    collectionName: string;
    collectionUrl: string;
    relatedProducts: {
      slug: string;
      title: string;
      image: ProductImage;
      price: number;
      mrp: number;
    }[];
  };
  slug: string;
  title: string;
  images: ProductImage[];
  price: number;
  mrp: number;
  gstRate?: number;
  discount: number;
  fabric: string;
  colors: string[];
  palette: string[];
  occasion: Occasion | null;
  rating: number;
  reviewCount: number;
  stock: number;
  allowsPreorder?: boolean;
  mainCategory: string;
  category: string;
  categoryMemberships?: { main: string; category: string }[];
  description: string;
  specifications?: {
    blouse?: string;
    length?: string;
    care?: string;
    border?: string;
    weave?: string;
    careInstructions?: string;
    heritage?: string;
  };
};

export type SortKey = "new" | "trending" | "price-asc" | "price-desc";

/** Category ids are a main slug ("fabric") or a main and sub pair ("fabric.georgette"). */
export type ProductFilters = {
  main?: string;
  cats?: string[];
  q?: string;
  occasion?: Occasion;
  fabrics?: string[];
  colours?: string[];
  minPrice?: number;
  maxPrice?: number;
};

export type FacetOption = {
  id: string;
  label: string;
  count: number;
  swatch?: string[];
};

export type CategoryFacet = FacetOption & {
  children: FacetOption[];
};

export type ProductFacets = {
  categories: CategoryFacet[];
  fabrics: FacetOption[];
  colours: FacetOption[];
};

export type HomeShelf = {
  id: string;
  title: string;
  subtitle: string;
  href: string;
  layout: "cards" | "instagram";
  products: Product[];
};

export type ProductPage = {
  items: Product[];
  nextCursor: string | null;
  total: number;
};

export type UserStats = {
  totalOrders: number;
  inProgress: number;
};

export type Gender = "female" | "male" | "other";

export type ProfileDetails = {
  name: string;
  email: string;
  phone: string;
  gender: Gender;
};

export type User = ProfileDetails & {
  id: string;
  avatar: ProductImage;
  isVerified: boolean;
  stats: UserStats;
};

/** A sub-category shown as a shoppable collection on Home and Categories. */
export type Collection = {
  id: string;
  slug: string;
  name: string;
  mainSlug: string;
  mainName: string;
  image: ProductImage;
  productCount: number;
  rating: number;
  reviewCount: number;
  description?: string;
  featured?: boolean;
};

export type CollectionSort = "top" | "az";

export type Address = {
  fullName: string;
  phone: string;
  line1: string;
  city: string;
  state: string;
  pincode: string;
};

export type AddressLabel = "home" | "work" | "other";

export type SavedAddress = Address & {
  id: string;
  label: AddressLabel;
  isDefault?: boolean;
};

export type OrderItem = {
  id?: string;
  productId: string;
  slug: string;
  title: string;
  fabric: string;
  image: ProductImage;
  price: number;
  quantity: number;
};

export type OrderCoupon = {
  code: string;
  discount: number;
};

export type Order = {
  id: string;
  items: OrderItem[];
  total: number;
  walletPaidInPaise?: number;
  codDueInPaise?: number;
  subtotal?: number;
  tax?: number;
  delivery?: number;
  coupon?: OrderCoupon;
  address: Address;
  placedAt: string;
  status: OrderStage;
  updatedAt: string;
  statusLabel?: string;
  closed?: boolean;
};

export type OrderStage = "confirmed" | "processing" | "shipped" | "out-for-delivery" | "delivered";

export type NotificationKind = "order" | "offer" | "account";

export type AppNotification = {
  id: string;
  kind: NotificationKind;
  title: string;
  body: string;
  createdAt: string;
  href: string;
  isRead: boolean;
  stage?: OrderStage;
};

export type AssistantIntent = "track" | "trending" | "recommend" | "delivery" | "discounts" | "fabrics" | "fallback";

export type AssistantReply = {
  intent: AssistantIntent;
  text: string;
  products: Product[];
};


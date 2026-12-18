import type {
  AddressLabel,
  CollectionSort,
  Gender,
  NotificationKind,
  Occasion,
  OrderStage,
  ProductFilters,
  SortKey,
} from "@/types/catalog";

export const ROUTES = {
  home: "/",
  onboarding: "/onboarding",
  categories: "/categories",
  orders: "/orders",
  wishlist: "/wishlist",
  cart: "/cart",
  account: "/account",
  notifications: "/notifications",
  orderSuccess: "/order-success",
  profileInfo: "/account/personal-information",
  addresses: "/account/addresses",
  wallet: "/account/wallet",
  terms: "/terms",
  help: "/help",
  tryOnGallery: "/account/try-on",
  login: "/login",
  signup: "/signup",
  assistant: "/assistant",
  checkoutAddress: "/checkout/address",
  track: (orderId: string): string => `/orders/${orderId}/track`,
  review: (orderId?: string): string => (orderId ? `/review?order=${encodeURIComponent(orderId)}` : "/review"),
  category: (slug: string): string => `/c/${slug}`,
  collection: (mainSlug: string, subSlug: string): string => mainSlug === subSlug ? `/c/${mainSlug}` : `/c/${mainSlug}?cats=${mainSlug}.${subSlug}`,
  product: (slug: string): string => `/product/${slug}`,
} as const;

/** The listing page slug that shows every saree instead of one main category. */
export const ALL_CATEGORY_SLUG = "all";

export const ONBOARDED_COOKIE = "rk_onboarded";
export const ONE_YEAR_SECONDS = 60 * 60 * 24 * 365;

export const PRODUCT_PAGE_SIZE = 12;
export const LIST_STALE_MS = 60_000;
export const SEARCH_DEBOUNCE_MS = 300;

export const DESIGN_FRAME_WIDTH = 337;
export const APP_MAX_WIDTH = 480;

export const DEFAULT_SORT: SortKey = "new";

export const SORT_OPTIONS: { id: SortKey; label: string }[] = [
  { id: "new", label: "New" },
  { id: "trending", label: "Popular" },
  { id: "price-asc", label: "Price: Low to High" },
  { id: "price-desc", label: "Price: High to Low" },
];


export const OCCASIONS: { id: Occasion; label: string }[] = [
  { id: "festive", label: "Festive" },
  { id: "wedding", label: "Wedding" },
  { id: "party", label: "Party" },
  { id: "casual", label: "Casual" },
];

/** The price slider runs from min to max; a top value of max means "and above". */
export const PRICE_FILTER = { min: 0, max: 6500, step: 250 };

export const BUDGET_PRICE = 1999;

export const HOME_FEED_PARAM = "feed";
export const COLLECTION_MAIN_PARAM = "main";
export const COLLECTION_SORT_PARAM = "sort";

export const HOME_FEEDS: { id: string; label: string; filters: ProductFilters; sort: SortKey }[] = [
  { id: "all", label: "All", filters: {}, sort: "new" },
  { id: "trending", label: "Trending", filters: {}, sort: "trending" },
  { id: "festive", label: "Festive", filters: { occasion: "festive" }, sort: "new" },
  { id: "wedding", label: "Wedding", filters: { occasion: "wedding" }, sort: "new" },
  { id: "budget", label: "Under ₹2,000", filters: { maxPrice: BUDGET_PRICE }, sort: "new" },
];

export const COLLECTION_SORTS: { id: CollectionSort; label: string }[] = [
  { id: "top", label: "Top Seller" },
  { id: "az", label: "A to Z" },
];


export const MAX_CART_QUANTITY = 5;
export const CASH_ON_DELIVERY_LIMIT = 15_000;

export const STORE_REQUEST_LIMIT_BYTES = 64 * 1024;
export const PROFILE_PHOTO_REQUEST_LIMIT_BYTES = 3 * 1024 * 1024;
export const TRY_ON_REQUEST_LIMIT_BYTES = 12 * 1024 * 1024;
export const STORE_MEDIA_TIMEOUT_MS = 10_000;
export const STORE_REQUEST_TIMEOUT_MS = 25_000;
export const TRY_ON_REQUEST_TIMEOUT_MS = 115_000;
/** At or below this many pieces, shoppers are told how many are left. */
export const LOW_STOCK_THRESHOLD = 5;

export const ADDRESS_LABELS: { id: AddressLabel; label: string }[] = [
  { id: "home", label: "Home" },
  { id: "work", label: "Work" },
  { id: "other", label: "Other" },
];

export const GENDERS: { id: Gender; label: string }[] = [
  { id: "female", label: "Female" },
  { id: "male", label: "Male" },
  { id: "other", label: "Other" },
];

export const ORDER_FILTERS: { id: "all" | "active" | "delivered"; label: string }[] = [
  { id: "all", label: "All" },
  { id: "active", label: "Active" },
  { id: "delivered", label: "Delivered" },
];

export const UNDO_TOAST_MS = 5000;

export const STORE_ORIGIN = "S-30 II Floor Paliwal Complex Gumanpura";
export const ESTIMATED_DELIVERY_DAYS = 4;
export const ASSISTANT_PRODUCT_LIMIT = 4;


export const ORDER_STAGES: { id: OrderStage; label: string }[] = [
  { id: "confirmed", label: "Confirmed" },
  { id: "processing", label: "Processing" },
  { id: "shipped", label: "Shipped" },
  { id: "out-for-delivery", label: "Out for delivery" },
  { id: "delivered", label: "Delivered" },
];

export const ASSISTANT_SUGGESTIONS = [
  "Track my order",
  "Show me trending sarees",
  "How much does delivery cost?",
  "Recommend sarees for a wedding",
  "Which fabrics do you have?",
  "Show top-rated silk sarees",
  "Do you offer any discounts?",
];

export const FEATURED_SUGGESTION = "Recommend sarees for a wedding";

export const FILTER_PREVIEW_COUNT = 8;

export const NOTIFICATION_FILTERS: { id: "all" | NotificationKind; label: string }[] = [
  { id: "all", label: "All" },
  { id: "order", label: "Orders" },
  { id: "offer", label: "Offers" },
  { id: "account", label: "Account" },
];

export const SHELF_PRODUCT_LIMIT = 10;
export const INSTAGRAM_TILE_LIMIT = 8;
export const INSTAGRAM_HANDLE = "@clothingstore";

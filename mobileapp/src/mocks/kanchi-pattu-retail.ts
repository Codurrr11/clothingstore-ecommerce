import purpleKanchi from "@/assets/products/rkc69134-ai-model-v2.webp";
import redKantha from "@/assets/products/rkc69275-ai-model-v2.webp";
import purpleKantha from "@/assets/products/rkc69276-ai-model-v2.webp";
import snuffKantha from "@/assets/products/rkc69277-ai-model-v2.webp";
import pinkKantha from "@/assets/products/rkc69278-ai-model-v2.webp";
import greenKantha from "@/assets/products/rkc69279-ai-model-v2.webp";
import magentaPattu from "@/assets/products/rkig21797-ai-model-v2.webp";
import greenPattu from "@/assets/products/rkig21798-ai-model-v2.webp";
import { toSlug } from "@/lib/slug";
import type { Product } from "@/types/catalog";

export const kanchiPattuRetail: NonNullable<Product["retail"]> = {
  url: "https://clothingstore.in/kanchi-pattu-allover-scut-border-orange-with-pink-saree",
  collectionName: "Pattu Sarees",
  collectionUrl: "https://clothingstore.in/pattu-sarees",
  relatedProducts: [
    ...([
      ["Red With Green", redKantha],
      ["Purple With Maroon", purpleKantha],
      ["Snuff With Maroon", snuffKantha],
      ["Deep Pink With Green", pinkKantha],
      ["Rama Green With Maroon", greenKantha],
    ] as const).map(([colour, photo]) => {
      const title = `Party Wear Jute Kantha Galaxy Stone Work ${colour} Saree`;
      return { slug: toSlug(title), title, image: { src: photo.src }, price: 1240, mrp: 1619 };
    }),
    {
      slug: "kanchi-pattu-allover-scut-border-deep-purple-with-mehandigreen-saree",
      title: "Kanchi Pattu AllOver Scut Border Deep Purple With MehandiGreen Saree",
      image: { src: purpleKanchi.src },
      price: 6090,
      mrp: 7919,
    },
    {
      slug: "fancy-pattu-gold-zari-border-and-butta-magenta-pink-with-navy-blue-saree",
      title: "Fancy Pattu Gold Zari Border And Butta Magenta Pink With Navy Blue Saree",
      image: { src: magentaPattu.src },
      price: 1210,
      mrp: 1579,
    },
    {
      slug: "fancy-pattu-gold-zari-kanchi-border-and-butta-peacock-green-with-purple-saree",
      title: "Fancy Pattu Gold Zari Kanchi Border And Butta Peacock Green With Purple Saree",
      image: { src: greenPattu.src },
      price: 1210,
      mrp: 1579,
    },
  ],
};

import { BriefcaseBusiness, LayoutGrid, type LucideIcon, Scissors, Spool, Star, Tag } from "lucide-react";

const ICON_BY_MAIN_CATEGORY: Record<string, LucideIcon> = {
  all: LayoutGrid,
  fabric: Scissors,
  "handloom-sarees": Spool,
  "office-wear": BriefcaseBusiness,
  featured: Star,
};

export function getMainCategoryIcon(slug: string): LucideIcon {
  return ICON_BY_MAIN_CATEGORY[slug] ?? Tag;
}

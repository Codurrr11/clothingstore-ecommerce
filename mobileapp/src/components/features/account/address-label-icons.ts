import { Briefcase, House, type LucideIcon, MapPin } from "lucide-react";
import type { AddressLabel } from "@/types/catalog";

export const ADDRESS_LABEL_ICONS: Record<AddressLabel, LucideIcon> = { home: House, work: Briefcase, other: MapPin };

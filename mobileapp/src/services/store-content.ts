import { cache } from "react";
import { fetchStoreData } from "@/lib/store-backend";

export type StoreContent = {
  logo: string;
  favicon: string;
  banners: string[];
  about: { title: string; body: string };
  faqs: { id: number; question: string; answer: string }[];
  policies: { slug: string; title: string; body: string }[];
  contact: {
    phone: string;
    email: string;
    hours: string;
    address: string;
    callText: string;
    emailText: string;
    instagram: string;
    whatsapp: string;
  };
};

export const getStoreContent = cache(() => fetchStoreData<StoreContent>("content"));

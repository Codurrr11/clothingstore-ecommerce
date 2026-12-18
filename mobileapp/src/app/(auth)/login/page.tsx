import type { Metadata } from "next";
import { LoginScreen } from "@/components/features/auth/LoginScreen";
import { ROUTES } from "@/lib/constants";

export const metadata: Metadata = {
  title: "Log in | Clothing Store",
};

export default async function LoginPage({ searchParams }: { searchParams: Promise<{ next?: string }> }) {
  const { next } = await searchParams;
  const safeNext = typeof next === "string" && /^\/(?!\/)[^\\\u0000-\u0020]*$/.test(next) ? next : ROUTES.account;
  return <LoginScreen next={safeNext} />;
}

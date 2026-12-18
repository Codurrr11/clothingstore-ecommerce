import type { Metadata } from "next";
import { SignUpScreen } from "@/components/features/auth/SignUpScreen";

export const metadata: Metadata = {
  title: "Create account | Clothing Store",
};

export default function SignUpPage() {
  return <SignUpScreen />;
}

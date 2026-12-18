import { z } from "zod";

const PHONE_PATTERN = /^[6-9]\d{9}$/;
const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

export const addressSchema = z.object({
  fullName: z.string().trim().min(2, "Enter your full name"),
  phone: z.string().trim().regex(PHONE_PATTERN, "Enter a valid 10-digit mobile number"),
  line1: z.string().trim().min(6, "Enter your house number and street"),
  city: z.string().trim().min(2, "Enter your city"),
  state: z.string().trim().min(2, "Enter your state"),
  pincode: z.string().trim().regex(/^\d{6}$/, "Enter a valid 6-digit pincode"),
});

export type AddressFormValues = z.infer<typeof addressSchema>;

export const signInSchema = z.object({
  identifier: z
    .string()
    .trim()
    .refine((value) => PHONE_PATTERN.test(value) || EMAIL_PATTERN.test(value), "Enter a valid email or mobile number"),
  password: z.string().min(6, "Password must be at least 6 characters"),
  remember: z.boolean(),
});

export type SignInFormValues = z.infer<typeof signInSchema>;

export const signUpSchema = z.object({
  name: z.string().trim().min(2, "Enter your full name"),
  phone: z.string().trim().regex(PHONE_PATTERN, "Enter a valid 10-digit mobile number"),
  email: z.string().trim().regex(EMAIL_PATTERN, "Enter a valid email address"),
  password: z.string().min(8, "Use at least 8 characters"),
  hasAcceptedTerms: z.boolean().refine((value) => value, "Please accept the terms to continue"),
});

export type SignUpFormValues = z.infer<typeof signUpSchema>;

export const profileSchema = z.object({
  name: z.string().trim().min(2, "Enter your full name"),
  email: z.string().trim().regex(EMAIL_PATTERN, "Enter a valid email address"),
  phone: z.string().trim().regex(PHONE_PATTERN, "Enter a valid 10-digit mobile number"),
  gender: z.enum(["female", "male", "other"]),
});

export type ProfileFormValues = z.infer<typeof profileSchema>;

export const savedAddressSchema = addressSchema.extend({
  label: z.enum(["home", "work", "other"]),
  isDefault: z.boolean(),
});

export type SavedAddressFormValues = z.infer<typeof savedAddressSchema>;

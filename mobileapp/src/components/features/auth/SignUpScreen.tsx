"use client";

import { appPath } from "@/lib/app-path";
import { zodResolver } from "@hookform/resolvers/zod";
import Link from "next/link";
import { useState } from "react";
import { useForm } from "react-hook-form";
import { Button } from "@/components/ui/Button";
import { PasswordField } from "@/components/ui/PasswordField";
import { TextField } from "@/components/ui/TextField";
import { ROUTES } from "@/lib/constants";
import { type SignUpFormValues, signUpSchema } from "@/lib/schemas";
import { signUp } from "@/services/auth";
import { AUTH_INPUT_CLASS, AUTH_LINK_CLASS, AUTH_PRIMARY_CLASS } from "./auth-classes";
import { AuthShell } from "./AuthShell";
import { FirebaseAccess } from "./FirebaseAccess";

const EMPTY_VALUES: SignUpFormValues = { name: "", phone: "", email: "", password: "", hasAcceptedTerms: false };

export function SignUpScreen() {
  const [hasFailed, setHasFailed] = useState(false);
  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<SignUpFormValues>({ resolver: zodResolver(signUpSchema), defaultValues: EMPTY_VALUES });

  async function onSubmit({ name, phone, email, password }: SignUpFormValues) {
    setHasFailed(false);
    try {
      await signUp({ name, phone, email, password });
      window.location.replace(appPath(ROUTES.account));
    } catch {
      setHasFailed(true);
    }
  }

  return (
    <AuthShell
      title="Create your account"
      subtitle="Save the sarees you love and keep all your orders in one place."
      footer={
        <p className="text-center text-[14px] text-auth-muted">
          Already have an account?{" "}
          <Link href={ROUTES.login} className={AUTH_LINK_CLASS}>
            Sign in
          </Link>
        </p>
      }
    >
      <form onSubmit={handleSubmit(onSubmit)} noValidate className="flex flex-col gap-[13px]">
        <TextField
          label="Full name"
          autoComplete="name"
          placeholder="Priya Sharma"
          inputClassName={AUTH_INPUT_CLASS}
          error={errors.name?.message}
          {...register("name")}
        />
        <TextField
          label="Mobile number"
          type="tel"
          inputMode="numeric"
          autoComplete="tel-national"
          maxLength={10}
          placeholder="98xxxxxxxx"
          inputClassName={AUTH_INPUT_CLASS}
          error={errors.phone?.message}
          {...register("phone")}
        />
        <TextField
          label="Email"
          type="email"
          autoComplete="email"
          placeholder="you@example.com"
          inputClassName={AUTH_INPUT_CLASS}
          error={errors.email?.message}
          {...register("email")}
        />
        <PasswordField
          label="Password"
          autoComplete="new-password"
          placeholder="At least 8 characters"
          inputClassName={AUTH_INPUT_CLASS}
          error={errors.password?.message}
          {...register("password")}
        />
        <div>
          <label className="flex items-start gap-8 text-caption text-ink-muted">
            <input
              type="checkbox"
              aria-invalid={errors.hasAcceptedTerms ? true : undefined}
              className="mt-2 size-[16px] shrink-0 accent-auth-control"
              {...register("hasAcceptedTerms")}
            />
            <span>
              I agree to the{" "}
              <Link href={ROUTES.terms} className={AUTH_LINK_CLASS}>
                Terms &amp; Conditions
              </Link>
            </span>
          </label>
          {errors.hasAcceptedTerms && (
            <p className="mt-4 text-chip text-danger">{errors.hasAcceptedTerms.message}</p>
          )}
        </div>
        {hasFailed && (
          <p role="alert" className="text-center text-caption text-danger">
            We could not create your account. Please try again.
          </p>
        )}
        <Button type="submit" isDisabled={isSubmitting} className={AUTH_PRIMARY_CLASS}>
          {isSubmitting ? "Creating account…" : "Create account"}
        </Button>
      </form>
      <FirebaseAccess mode="register" next={ROUTES.account} />
    </AuthShell>
  );
}

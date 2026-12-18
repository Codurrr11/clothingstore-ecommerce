"use client";

import { appPath } from "@/lib/app-path";
import { zodResolver } from "@hookform/resolvers/zod";
import Image from "@/components/shared/AppImage";
import Link from "next/link";
import { useState } from "react";
import { useForm } from "react-hook-form";
import { Button } from "@/components/ui/Button";
import { PasswordField } from "@/components/ui/PasswordField";
import { TextField } from "@/components/ui/TextField";
import { ROUTES } from "@/lib/constants";
import { type SignInFormValues, signInSchema } from "@/lib/schemas";
import { signIn, signInWithGoogle } from "@/services/auth";
import { AUTH_INPUT_CLASS, AUTH_LINK_CLASS, AUTH_PRIMARY_CLASS } from "./auth-classes";
import { AuthShell } from "./AuthShell";
import { FirebaseAccess } from "./FirebaseAccess";

function googleErrorMessage(error: unknown): string {
  const code = typeof error === "object" && error && "code" in error ? error.code : undefined;
  if (code === "auth/popup-closed-by-user" || code === "auth/cancelled-popup-request") return "Google sign-in was cancelled.";
  if (code === "auth/popup-blocked") return "Allow pop-ups for this page and try again.";
  if (code === "auth/network-request-failed") return "Check your connection and retry Google sign-in.";
  if (code === "auth/unauthorized-domain") return "Open Clothing Store at its registered Wi-Fi address and try again.";
  return error instanceof Error ? error.message : "Google sign-in could not be completed.";
}

export function LoginScreen({ next }: { next: string }) {
  const [error, setError] = useState("");
  const [googlePending, setGooglePending] = useState(false);
  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<SignInFormValues>({
    resolver: zodResolver(signInSchema),
    defaultValues: { identifier: "", password: "", remember: true },
  });

  async function onSubmit({ identifier, password, remember }: SignInFormValues) {
    setError("");
    try {
      await signIn({ identifier, password, remember });
      window.location.replace(appPath(next));
    } catch (error) {
      setError(error instanceof Error ? error.message : "Could not log in.");
    }
  }

  async function onGoogleSignIn() {
    setError("");
    setGooglePending(true);
    try {
      await signInWithGoogle();
      window.location.replace(appPath(next));
    } catch (error) {
      setError(googleErrorMessage(error));
    } finally {
      setGooglePending(false);
    }
  }

  return (
    <AuthShell
      title="Good to see you"
      subtitle="Sign in to see your saved sarees and track your orders."
      footer={
        <p className="text-center text-[14px] text-auth-muted">
          New here?{" "}
          <Link href={ROUTES.signup} className={AUTH_LINK_CLASS}>
            Create an account
          </Link>
        </p>
      }
    >
      <button
        type="button"
        onClick={onGoogleSignIn}
        disabled={isSubmitting || googlePending}
        aria-busy={googlePending}
        className="flex h-[49px] w-full items-center justify-center gap-[10px] rounded-full border border-[#747775] bg-white px-[12px] text-[14px] font-medium text-[#1f1f1f] transition-colors enabled:hover:bg-[#f8f9fa] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-auth-focus disabled:opacity-65"
      >
        <Image src="/icons/google-g.png" alt="" width={18} height={18} loading="eager" className="shrink-0 object-contain" />
        {googlePending ? "Connecting to Google…" : "Continue with Google"}
      </button>
      <div className="my-[17px] flex items-center gap-[12px] text-[12px] text-auth-divider-ink">
        <span aria-hidden="true" className="h-px flex-1 bg-auth-divider" />
        or sign in with a password
        <span aria-hidden="true" className="h-px flex-1 bg-auth-divider" />
      </div>
      <form onSubmit={handleSubmit(onSubmit)} noValidate className="flex flex-col gap-[13px]">
        <TextField
          label="Email or mobile number"
          autoComplete="username"
          placeholder="Enter your email or mobile number"
          inputClassName={AUTH_INPUT_CLASS}
          error={errors.identifier?.message}
          {...register("identifier")}
        />
        <PasswordField
          label="Password"
          autoComplete="current-password"
          placeholder="Enter your password"
          inputClassName={AUTH_INPUT_CLASS}
          error={errors.password?.message}
          {...register("password")}
        />
        <label className="flex min-h-[24px] items-center gap-[9px] text-[13px] text-auth-muted">
          <input type="checkbox" className="size-[16px] accent-auth-control" {...register("remember")} />
          Keep me signed in
        </label>
        <Button type="submit" isDisabled={isSubmitting || googlePending} className={AUTH_PRIMARY_CLASS}>
          {isSubmitting ? "Signing in…" : "Sign in"}
        </Button>
      </form>
      {error && <p role="alert" className="mt-[12px] text-[13px] text-danger">{error}</p>}
      <FirebaseAccess mode="phone" next={next} />
    </AuthShell>
  );
}

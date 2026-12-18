"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { UserRound } from "lucide-react";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { Controller, useForm } from "react-hook-form";
import { toast } from "sonner";
import { ChoiceChips } from "@/components/shared/ChoiceChips";
import { Button } from "@/components/ui/Button";
import { TextField } from "@/components/ui/TextField";
import { showAppAlert } from "@/lib/app-alert";
import { GENDERS } from "@/lib/constants";
import { type ProfileFormValues, profileSchema } from "@/lib/schemas";
import { StoreError, storeRequest } from "@/lib/store-request";
import type { ProfileDetails, User } from "@/types/catalog";

type PersonalInfoFormProps = {
  user: User;
};

export function PersonalInfoForm({ user }: PersonalInfoFormProps) {
  const router = useRouter();
  const [hasFailed, setHasFailed] = useState(false);
  const hasEmail = !user.email.endsWith("@otp.invalid");
  const serverDetails: ProfileFormValues = { name: user.name, email: user.email, phone: user.phone.replace(/\D/g, "").slice(-10), gender: user.gender };

  const {
    control,
    register,
    handleSubmit,
    reset,
    setError,
    setFocus,
    formState: { errors, isSubmitting, isDirty },
  } = useForm<ProfileFormValues>({
    resolver: zodResolver(profileSchema),
    defaultValues: serverDetails,
  });

  async function onSubmit(values: ProfileFormValues) {
    setHasFailed(false);
    try {
      const saved = await storeRequest<ProfileDetails>("profile", values);
      reset(saved);
      toast("Your details are saved");
      router.refresh();
    } catch (error) {
      if (!(error instanceof StoreError) || error.code !== "profile_phone_in_use") {
        setHasFailed(true);
        return;
      }

      setError("phone", { type: "server", message: error.message });
      await showAppAlert({ title: "Mobile number already used", text: "Enter a different mobile number to save your profile.", confirmButtonText: "Edit number" });
      setFocus("phone");
    }
  }

  return (
    <form onSubmit={handleSubmit(onSubmit)} noValidate aria-labelledby="personal-details-title" className="rounded-card border border-line bg-surface p-14 shadow-soft">
      <h2 id="personal-details-title" className="flex items-center gap-6 font-display text-title font-semibold text-maroon">
        <UserRound aria-hidden="true" className="size-16" /> Contact details
      </h2>
      <div className="mt-11 flex flex-col gap-10">
        <TextField label="Full name" autoComplete="name" error={errors.name?.message} {...register("name")} />
        {hasEmail && <TextField
          label="Email address"
          type="email"
          autoComplete="email"
          readOnly
          error={errors.email?.message}
          {...register("email")}
        />}
        <TextField
          label="Mobile number"
          type="tel"
          inputMode="numeric"
          maxLength={10}
          autoComplete="tel-national"
          error={errors.phone?.message}
          {...register("phone")}
        />
        <Controller
          control={control}
          name="gender"
          render={({ field }) => (
            <ChoiceChips label="Gender" options={GENDERS} value={field.value} onChange={field.onChange} />
          )}
        />
      </div>

      {hasFailed && (
        <p role="alert" className="mt-16 text-center text-caption text-danger">
          We could not save your details. Please try again.
        </p>
      )}
      <div className="mt-13 flex justify-center">
        <Button type="submit" isDisabled={!isDirty || isSubmitting} className="h-[calc(var(--du)*36.8)]! w-4/5 px-4!">
          {isSubmitting ? "Saving…" : "Save changes"}
        </Button>
      </div>
    </form>
  );
}

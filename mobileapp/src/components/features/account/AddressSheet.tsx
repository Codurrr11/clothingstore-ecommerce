"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { useState } from "react";
import { Controller, useForm } from "react-hook-form";
import { toast } from "sonner";
import { AddressFields } from "@/components/features/checkout/AddressFields";
import { ChoiceChips } from "@/components/shared/ChoiceChips";
import { BottomSheet } from "@/components/ui/BottomSheet";
import { Button } from "@/components/ui/Button";
import { ADDRESS_LABELS } from "@/lib/constants";
import { type SavedAddressFormValues, savedAddressSchema } from "@/lib/schemas";
import { storeRequest } from "@/lib/store-request";
import type { SavedAddress } from "@/types/catalog";

type AddressSheetProps = {
  address?: SavedAddress;
  isDefault: boolean;
  onClose: () => void;
  onSaved?: () => void;
};

const EMPTY_VALUES: SavedAddressFormValues = {
  fullName: "",
  phone: "",
  line1: "",
  city: "",
  state: "",
  pincode: "",
  label: "home",
  isDefault: false,
};

export function AddressSheet({ address, isDefault, onClose, onSaved }: AddressSheetProps) {
  const [hasFailed, setHasFailed] = useState(false);
  const {
    control,
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<SavedAddressFormValues>({
    resolver: zodResolver(savedAddressSchema),
    defaultValues: { ...(address ?? EMPTY_VALUES), isDefault },
  });

  async function onSubmit(values: SavedAddressFormValues) {
    setHasFailed(false);
    try {
      await storeRequest("address", { ...values, operation: "save", id: address?.id });
      onSaved?.();
      toast(address ? "Address updated" : "Address added");
      onClose();
    } catch {
      setHasFailed(true);
    }
  }

  return (
    <BottomSheet title={address ? "Edit address" : "New address"} onClose={onClose}>
      <form onSubmit={handleSubmit(onSubmit)} noValidate className="flex flex-col gap-14">
        <Controller
          control={control}
          name="label"
          render={({ field }) => (
            <ChoiceChips label="Save as" options={ADDRESS_LABELS} value={field.value} onChange={field.onChange} />
          )}
        />
        <AddressFields register={register} errors={errors} />
        <label className="flex items-center gap-8 text-label">
          <input type="checkbox" className="size-16 accent-primary" {...register("isDefault")} />
          Make this my default address
        </label>
        {hasFailed && (
          <p role="alert" className="text-center text-caption text-danger">
            We could not save this address. Please try again.
          </p>
        )}
        <Button type="submit" isDisabled={isSubmitting} className="w-full">
          {isSubmitting ? "Saving…" : "Save address"}
        </Button>
      </form>
    </BottomSheet>
  );
}

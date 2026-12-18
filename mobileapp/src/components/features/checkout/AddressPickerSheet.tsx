"use client";

import { Plus } from "lucide-react";
import { ADDRESS_LABEL_ICONS } from "@/components/features/account/address-label-icons";
import { BottomSheet } from "@/components/ui/BottomSheet";
import { ADDRESS_LABELS } from "@/lib/constants";
import { cn } from "@/lib/cn";
import type { SavedAddress } from "@/types/catalog";

type AddressPickerSheetProps = {
  addresses: SavedAddress[];
  selectedId: string;
  onSelect: (id: string) => void;
  onAddNew: () => void;
  onClose: () => void;
};

export function AddressPickerSheet({ addresses, selectedId, onSelect, onAddNew, onClose }: AddressPickerSheetProps) {
  return (
    <BottomSheet title="Choose delivery address" onClose={onClose}>
      <fieldset className="flex flex-col gap-8">
        <legend className="sr-only">Saved addresses</legend>
        {addresses.map((address) => {
          const Icon = ADDRESS_LABEL_ICONS[address.label];
          const isSelected = address.id === selectedId;
          return (
            <label
              key={address.id}
              className={cn(
                "flex cursor-pointer items-start gap-10 rounded-card border p-12 transition-colors duration-150 ease-brand has-focus-visible:outline-2 has-focus-visible:outline-primary",
                isSelected ? "border-primary bg-mist" : "border-line bg-surface",
              )}
            >
              <input
                type="radio"
                name="delivery-address"
                checked={isSelected}
                onChange={() => onSelect(address.id)}
                className="mt-2 size-16 shrink-0 accent-primary"
              />
              <div className="min-w-0 flex-1">
                <p className="flex items-center gap-6 text-label font-semibold">
                  <Icon strokeWidth={1.75} aria-hidden="true" className="size-14" />
                  {address.id.startsWith("order-") ? "Previous order" : ADDRESS_LABELS.find(({ id }) => id === address.label)?.label}
                </p>
                <p className="mt-4 text-label font-medium">{address.fullName}</p>
                <p className="mt-2 text-caption text-ink-muted">
                  {address.line1}, {address.city}, {address.state} {address.pincode}
                </p>
              </div>
            </label>
          );
        })}
      </fieldset>
      <button
        type="button"
        onClick={onAddNew}
        className="mt-12 flex h-46 w-full items-center justify-center gap-8 rounded-full border border-dashed border-ink-muted text-label font-semibold transition-transform duration-150 ease-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary active:scale-[.97] motion-reduce:transition-none"
      >
        <Plus strokeWidth={2} aria-hidden="true" className="size-16" />
        Add new address
      </button>
    </BottomSheet>
  );
}

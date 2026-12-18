import { Check, Pencil, Phone, Trash2 } from "lucide-react";
import { memo } from "react";
import { cn } from "@/lib/cn";
import { ADDRESS_LABELS } from "@/lib/constants";
import type { SavedAddress } from "@/types/catalog";
import { ADDRESS_LABEL_ICONS } from "./address-label-icons";

type AddressCardProps = {
  address: SavedAddress;
  isDefault: boolean;
  onEdit: (address: SavedAddress) => void;
  onDelete: (address: SavedAddress) => void;
  onMakeDefault: (id: string) => void;
};

const ACTION_BUTTON =
  "inline-flex min-h-[44px] items-center justify-center gap-4 rounded-full px-7 text-chip font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-collection-focus";

export const AddressCard = memo(function AddressCard({
  address,
  isDefault,
  onEdit,
  onDelete,
  onMakeDefault,
}: AddressCardProps) {
  const Icon = ADDRESS_LABEL_ICONS[address.label];
  const labelText = ADDRESS_LABELS.find(({ id }) => id === address.label)?.label;
  const phone = address.phone.trim();

  return (
    <li className={cn("animate-rise overflow-hidden rounded-card border bg-surface shadow-soft motion-reduce:animate-none", isDefault ? "border-gold-trim/60" : "border-line")}>
      <div className="px-10 pt-10 pb-9">
        <div className="flex flex-wrap items-center gap-6">
          <span className="grid size-28 shrink-0 place-items-center rounded-field bg-collection-cream text-store-plum-ink">
            <Icon strokeWidth={1.75} aria-hidden="true" className="size-15" />
          </span>
          <h2 className="font-display text-title font-semibold text-store-plum-ink">{labelText}</h2>
          {isDefault && (
            <span className="ml-auto inline-flex items-center gap-3 rounded-full border border-gold-trim/45 bg-collection-cream px-6 py-3 text-micro font-semibold text-collection-label">
              <Check aria-hidden="true" className="size-10" /> Default
            </span>
          )}
        </div>
        <p className="mt-7 text-label font-semibold wrap-anywhere text-ink">{address.fullName}</p>
        <p className="mt-3 text-caption leading-snug wrap-anywhere text-ink-muted">
          <span className="block">{address.line1}</span>
          <span className="block">{address.city}, {address.state} {address.pincode}</span>
        </p>
        {phone && (
          <p className="mt-6 flex items-center gap-5 text-caption text-ink-muted tabular-nums">
            <Phone strokeWidth={1.75} aria-hidden="true" className="size-12 shrink-0 text-store-plum-ink" />
            {/^[0-9]{10}$/.test(phone) ? `+91 ${phone}` : phone}
          </p>
        )}
      </div>
      <div className="flex flex-wrap items-center justify-end gap-4 border-t border-line bg-mist/55 px-6 py-3">
        {!isDefault && (
          <button type="button" onClick={() => onMakeDefault(address.id)} className={cn(ACTION_BUTTON, "mr-auto text-store-plum-ink hover:bg-collection-cream")}>
            Set as default
          </button>
        )}
        <button type="button" onClick={() => onEdit(address)} aria-label={`Edit ${labelText} address`} className={cn(ACTION_BUTTON, "border border-line bg-surface text-store-plum-ink hover:bg-collection-cream")}>
          <Pencil strokeWidth={1.75} aria-hidden="true" className="size-13" /> Edit
        </button>
        <button type="button" onClick={() => onDelete(address)} aria-label={`Delete ${labelText} address`} className={cn(ACTION_BUTTON, "min-w-[44px] bg-danger/8 text-danger hover:bg-danger/15")}>
          <Trash2 strokeWidth={1.75} aria-hidden="true" className="size-14" />
        </button>
      </div>
    </li>
  );
});

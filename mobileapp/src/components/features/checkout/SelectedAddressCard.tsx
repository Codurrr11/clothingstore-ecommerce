import { ADDRESS_LABEL_ICONS } from "@/components/features/account/address-label-icons";
import { ADDRESS_LABELS } from "@/lib/constants";
import type { SavedAddress } from "@/types/catalog";

type SelectedAddressCardProps = {
  address: SavedAddress;
  onChange: () => void;
  onEdit: () => void;
};

/** The address this order ships to, with a shortcut to pick another or add a new one. */
export function SelectedAddressCard({ address, onChange, onEdit }: SelectedAddressCardProps) {
  const Icon = ADDRESS_LABEL_ICONS[address.label];
  const labelText = ADDRESS_LABELS.find(({ id }) => id === address.label)?.label;

  return (
    <div className="rounded-field border border-gold-trim/55 bg-grain-cream p-10">
      <div className="flex items-start gap-10">
        <span className="flex size-36 shrink-0 items-center justify-center rounded-field border border-line bg-surface">
          <Icon strokeWidth={1.75} aria-hidden="true" className="size-17" />
        </span>
        <div className="min-w-0 flex-1">
          <p className="text-label font-semibold">{address.id.startsWith("order-") ? "Previous order address" : `Deliver to ${labelText}`}</p>
          <p className="mt-4 text-label font-medium">{address.fullName}</p>
          <p className="mt-2 text-caption text-ink-muted">
            {address.line1}, {address.city}, {address.state} {address.pincode}
          </p>
          <p className="mt-2 text-caption text-ink-muted">+91 {address.phone}</p>
        </div>
      </div>
      <div className="mt-8 flex flex-wrap items-center justify-between gap-x-8 gap-y-3 border-t border-line pt-6">
        <button type="button" onClick={onEdit} className="min-h-[36px] text-caption font-semibold text-maroon underline underline-offset-3">Edit for this order</button>
        <button
          type="button"
          onClick={onChange}
          aria-label="Change delivery address"
          className="min-h-[36px] shrink-0 rounded-full border border-gold-trim bg-surface px-10 text-caption font-semibold text-maroon focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
        >
          Change
        </button>
      </div>
    </div>
  );
}

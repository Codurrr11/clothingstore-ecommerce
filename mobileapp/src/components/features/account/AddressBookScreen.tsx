"use client";

import { MapPinPlus, Plus } from "lucide-react";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { toast } from "sonner";
import { DetailHeader } from "@/components/layout/DetailHeader";
import { BottomNav } from "@/components/layout/BottomNav";
import { EmptyState } from "@/components/shared/EmptyState";
import { showAppAlert } from "@/lib/app-alert";
import { ROUTES } from "@/lib/constants";
import { storeRequest } from "@/lib/store-request";
import type { SavedAddress } from "@/types/catalog";
import { AddressCard } from "./AddressCard";
import { AddressSheet } from "./AddressSheet";

type SheetState = { isOpen: false } | { isOpen: true; address?: SavedAddress };

export function AddressBookScreen({ addresses }: { addresses: SavedAddress[] }) {
  const router = useRouter();
  const defaultId = addresses.find(({ isDefault }) => isDefault)?.id;
  const [sheet, setSheet] = useState<SheetState>({ isOpen: false });
  const addAddressButton = (
    <button
      type="button"
      onClick={() => setSheet({ isOpen: true })}
      className="inline-flex min-h-[44px] w-full items-center justify-center gap-6 rounded-full border border-gold-trim/65 bg-store-plum px-12 text-label font-semibold text-surface shadow-soft transition-colors hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-collection-focus"
    >
      <Plus strokeWidth={2} aria-hidden="true" className="size-15 text-collection-line" />
      Add new address
    </button>
  );

  async function changeAddress(operation: "delete" | "default", id: string) {
    if (operation === "delete" && !await showAppAlert({
      title: "Remove this address?",
      text: "This address will be removed from your saved addresses.",
      confirmButtonText: "Remove address",
      confirmRemoval: true,
    })) return;
    try {
      await storeRequest("address", { operation, id });
      router.refresh();
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Could not update the address.");
    }
  }

  function renderContent() {
    if (addresses.length === 0) {
      return (
        <EmptyState
          icon={MapPinPlus}
          title="No saved addresses"
          message="Save an address once and checkout becomes a single tap."
        >
          {addAddressButton}
        </EmptyState>
      );
    }
    return (
      <div className="flex flex-col gap-12">
        <ul className="flex flex-col gap-10">
          {addresses.map((address) => (
            <AddressCard
              key={address.id}
              address={address}
              isDefault={address.id === defaultId}
              onEdit={(address) => setSheet({ isOpen: true, address })}
              onDelete={({ id }) => void changeAddress("delete", id)}
              onMakeDefault={(id) => void changeAddress("default", id)}
            />
          ))}
        </ul>
        {addAddressButton}
      </div>
    );
  }

  return (
    <main className="design-scale min-h-dvh pb-110 [--shop-nav-bottom:max(6px,env(safe-area-inset-bottom))] [--shop-nav-height:clamp(52px,calc(var(--du)*41),58px)]">
      <DetailHeader title="Saved Addresses" fallbackHref={ROUTES.account} compact />
      <div className="mt-18 px-14">{renderContent()}</div>
      {sheet.isOpen && (
        <AddressSheet
          key={sheet.address?.id ?? "new"}
          address={sheet.address}
          isDefault={sheet.address ? sheet.address.id === defaultId : addresses.length === 0}
          onSaved={() => router.refresh()}
          onClose={() => setSheet({ isOpen: false })}
        />
      )}
      <BottomNav />
    </main>
  );
}

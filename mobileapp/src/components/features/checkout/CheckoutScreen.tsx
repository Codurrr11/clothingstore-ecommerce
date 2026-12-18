"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import { ChevronDown, MapPin, ShoppingBag, Tag, Wallet } from "lucide-react";
import { useRouter } from "next/navigation";
import { type FormEvent, useMemo, useRef, useState } from "react";
import { useForm } from "react-hook-form";
import { CartSkeleton } from "@/components/features/cart/CartSkeleton";
import { DetailHeader } from "@/components/layout/DetailHeader";
import { EmptyState } from "@/components/shared/EmptyState";
import { ErrorState } from "@/components/shared/ErrorState";
import { Button } from "@/components/ui/Button";
import { TextField } from "@/components/ui/TextField";
import { useCartLines } from "@/hooks/useCartLines";
import { CASH_ON_DELIVERY_LIMIT, ROUTES } from "@/lib/constants";
import { formatPrice } from "@/lib/format";
import { type AddressFormValues, addressSchema } from "@/lib/schemas";
import { getCheckoutQuote, placeOrder } from "@/services/orders";
import { useCartStore } from "@/store/cart";
import type { Address, SavedAddress } from "@/types/catalog";
import { AddressFields } from "./AddressFields";
import { AddressPickerSheet } from "./AddressPickerSheet";
import { SelectedAddressCard } from "./SelectedAddressCard";

const EMPTY_ADDRESS: AddressFormValues = { fullName: "", phone: "", line1: "", city: "", state: "", pincode: "" };
const CHECKOUT_CARD = "rounded-card border border-line bg-surface p-12 shadow-soft";

function toAddress({ fullName, phone, line1, city, state, pincode }: Address): Address {
  return { fullName, phone, line1, city, state, pincode };
}

export function CheckoutScreen({ addresses, requiresEmail }: { addresses: SavedAddress[]; requiresEmail: boolean }) {
  const router = useRouter();
  const { lines, isLoading, isEmpty, isError, refetch } = useCartLines();
  const queryClient = useQueryClient();
  const clearCart = useCartStore(({ clear }) => clear);
  const [shouldSaveAddress, setShouldSaveAddress] = useState(true);
  const [error, setError] = useState("");
  const [receiptEmail, setReceiptEmail] = useState("");
  const [receiptError, setReceiptError] = useState("");
  const [couponDraft, setCouponDraft] = useState("");
  const [couponCode, setCouponCode] = useState("");
  const [useWallet, setUseWallet] = useState(true);
  const lastAttempt = useRef<{ key: string; id: string } | null>(null);
  const placing = useRef(false);
  const [isPlaced, setIsPlaced] = useState(false);
  const [isPlacing, setIsPlacing] = useState(false);
  const [selectedId, setSelectedId] = useState<string | null>(addresses[0]?.id ?? null);
  const [pickerOpen, setPickerOpen] = useState(false);
  const selectedAddress = addresses.find(({ id }) => id === selectedId);

  const {
    register,
    handleSubmit,
    getValues,
    reset,
    setValue,
    formState: { errors },
  } = useForm<AddressFormValues>({ resolver: zodResolver(addressSchema), defaultValues: EMPTY_ADDRESS });

  const available = useMemo(() => lines.filter(({ product }) => product.stock > 0), [lines]);
  const items = useMemo(() => available.map(({ product, quantity }) => ({ productId: product.id, quantity })), [available]);
  const quote = useQuery({
    queryKey: ["checkout-quote", items, couponCode, useWallet],
    queryFn: () => getCheckoutQuote(items, couponCode, useWallet),
    enabled: !isLoading && items.length > 0,
    retry: false,
  });

  async function placeOrderTo(address: Address, isNewAddress: boolean) {
    if (placing.current || !quote.data?.codAvailable) return;
    const email = receiptEmail.trim();
    if (requiresEmail && (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) || /@otp\.invalid$/i.test(email))) {
      setReceiptError("Enter a valid email address for your receipt.");
      document.getElementById("checkout-receipt-email")?.focus();
      return;
    }
    placing.current = true;
    setError("");
    setIsPlacing(true);
    try {
      const input = { items, address: toAddress(address), useWallet, couponCode, saveAddress: isNewAddress && shouldSaveAddress, receiptEmail: requiresEmail ? email : undefined };
      const key = JSON.stringify(input);
      if (lastAttempt.current?.key !== key) {
        const id = Array.from(crypto.getRandomValues(new Uint8Array(16)), (byte) => byte.toString(16).padStart(2, "0")).join("");
        lastAttempt.current = { key, id };
      }
      const order = await placeOrder({ ...input, totalInPaise: Math.round(quote.data.total * 100), walletInPaise: quote.data.walletInPaise, attempt: lastAttempt.current.id });
      if (!order.order_number) throw new Error("Your order may already be saved. Try again to retrieve its confirmation.");
      setIsPlaced(true);
      void queryClient.invalidateQueries({ queryKey: ["order-history"] });
      void queryClient.invalidateQueries({ queryKey: ["notifications"] });
      clearCart();
      router.replace(`${ROUTES.orderSuccess}?order=${encodeURIComponent(order.order_number)}`);
    } catch (error) {
      setError(error instanceof Error ? error.message : "Could not place your order.");
      void quote.refetch();
      placing.current = false;
      setIsPlacing(false);
    }
  }

  function handlePlaceOrder(event: FormEvent<HTMLFormElement>) {
    if (selectedAddress) {
      event.preventDefault();
      void placeOrderTo(selectedAddress, false);
      return;
    }
    void handleSubmit((address) => placeOrderTo(address, true))(event);
  }

  function renderAddress() {
    if (selectedAddress) {
      return <SelectedAddressCard address={selectedAddress} onChange={() => setPickerOpen(true)} onEdit={() => {
        reset(toAddress(selectedAddress));
        setSelectedId(null);
      }} />;
    }
    return (
      <>
        <AddressFields register={register} errors={errors} grouped location={{
          read: () => ({ city: getValues("city"), state: getValues("state") }),
          write: (field, value) => setValue(field, value, { shouldDirty: true, shouldValidate: value !== "" }),
        }} />
        <label className="mt-12 flex items-center gap-8 border-t border-line pt-10 text-label">
          <input
            type="checkbox"
            checked={shouldSaveAddress}
            onChange={({ target }) => setShouldSaveAddress(target.checked)}
            className="size-16 accent-primary"
          />
          Save this address for next time
        </label>
        {addresses.length > 0 && <button type="button" onClick={() => setPickerOpen(true)} className="mt-7 min-h-[36px] text-caption font-semibold text-maroon underline underline-offset-3">Choose a saved address</button>}
      </>
    );
  }

  function renderContent() {
    if (isLoading || isPlaced) {
      return <CartSkeleton />;
    }
    if (isEmpty || (!isError && available.length === 0)) {
      return (
        <EmptyState icon={ShoppingBag} title="Nothing to ship yet" message="Add a saree to your cart to check out.">
          <Button href={ROUTES.home}>Start shopping</Button>
        </EmptyState>
      );
    }
    if (isError) {
      return <ErrorState onRetry={refetch} />;
    }
    return (
      <form onSubmit={handlePlaceOrder} noValidate className="grid gap-10 pb-[calc(var(--du)*90+env(safe-area-inset-bottom))]">
        <section className={CHECKOUT_CARD} aria-labelledby="checkout-address-title">
          <h2 id="checkout-address-title" className="flex items-center gap-6 font-display text-title font-semibold text-maroon"><MapPin aria-hidden="true" className="size-16" /> Delivery address</h2>
          <div className="mt-10">{renderAddress()}</div>
          {requiresEmail && <TextField id="checkout-receipt-email" className="mt-12" label="Email for your receipt" type="email" autoComplete="email" maxLength={190} error={receiptError || undefined} value={receiptEmail} onChange={(event) => { setReceiptEmail(event.target.value); setReceiptError(""); }} />}
        </section>
        <details className={`${CHECKOUT_CARD} group`}>
          <summary className="flex cursor-pointer list-none items-center gap-7 text-label font-semibold [&::-webkit-details-marker]:hidden">
            <Tag aria-hidden="true" className="size-15 text-maroon" />
            <span className="min-w-0 flex-1">{quote.data && quote.data.discount > 0 ? `Coupon applied · −${formatPrice(quote.data.discount)}` : "Coupon code"}</span>
            <ChevronDown aria-hidden="true" className="size-15 shrink-0 text-maroon group-open:rotate-180" />
          </summary>
          <div className="mt-8 flex items-end gap-6">
            <TextField className="min-w-0 flex-1" label="Enter code" autoComplete="off" value={couponDraft} maxLength={64} onChange={(event) => setCouponDraft(event.target.value)} onKeyDown={(event) => {
              if (event.key !== "Enter") return;
              event.preventDefault();
              setCouponCode(couponDraft.trim());
            }} />
            <button type="button" onClick={() => setCouponCode(couponDraft.trim())} className="h-42 rounded-field bg-store-plum px-10 text-caption font-semibold text-white">Apply</button>
            {couponCode && <button type="button" onClick={() => { setCouponCode(""); setCouponDraft(""); }} className="h-42 text-caption font-semibold text-maroon underline">Remove</button>}
          </div>
        </details>
        <section className={CHECKOUT_CARD} aria-labelledby="checkout-payment-title">
          <h2 id="checkout-payment-title" className="font-display text-title font-semibold text-maroon">Payment summary</h2>
          {!quote.data && quote.isFetching && <p role="status" className="mt-7 text-caption text-ink-muted">Calculating total…</p>}
          {quote.data && <dl className="mt-7 grid gap-4 text-caption">
            <div className="flex justify-between gap-6"><dt className="text-ink-muted">GST</dt><dd>{formatPrice(quote.data.tax)}</dd></div>
            <div className="flex justify-between gap-6"><dt className="text-ink-muted">Delivery</dt><dd className="text-success-ink">Free</dd></div>
            {quote.data.discount > 0 && <div className="flex justify-between gap-6"><dt className="text-ink-muted">Coupon discount</dt><dd className="text-success-ink">−{formatPrice(quote.data.discount)}</dd></div>}
            <div className="flex justify-between gap-6 border-t border-line pt-6 font-semibold"><dt>Order total</dt><dd>{formatPrice(quote.data.total)}</dd></div>
          </dl>}
          {quote.data && quote.data.balanceInPaise > 0 && (
            <label className="mt-8 flex cursor-pointer items-center gap-8 rounded-field border border-gold-trim/60 bg-grain-cream p-9">
              <Wallet aria-hidden="true" className="size-17 shrink-0 text-maroon" />
              <span className="min-w-0 flex-1">
                <span className="block text-label font-semibold">Use RK Wallet</span>
                <span className="block text-caption text-ink-muted">{formatPrice(quote.data.balanceInPaise / 100)} available</span>
              </span>
              <input type="checkbox" className="size-16 shrink-0 accent-primary" checked={useWallet} disabled={isPlacing} onChange={(event) => setUseWallet(event.target.checked)} />
            </label>
          )}
        </section>

        <div className="fixed inset-x-0 bottom-0 z-40 mx-auto max-w-(--app-max-w) rounded-t-card border-t border-gold-trim/55 bg-surface px-14 pt-10 pb-[calc(var(--du)*10+env(safe-area-inset-bottom))] shadow-bar">
          {(error || quote.error || quote.data?.codAvailable === false) && (
            <p role="alert" className="mb-8 text-center text-caption text-danger">
              {error || quote.error?.message || `The amount due on delivery must be ${formatPrice(CASH_ON_DELIVERY_LIMIT)} or less.`}
            </p>
          )}
          <div className="flex items-center justify-between gap-12">
            <div>
              <p className="text-micro text-ink-muted">{quote.data?.dueInPaise === 0 ? "Amount due" : "Cash on delivery"}</p>
              <p className="font-display text-display-sm leading-none">{quote.data ? formatPrice(quote.data.dueInPaise / 100) : "—"}</p>
              {!!quote.data?.walletInPaise && <p className="mt-3 text-micro text-success-ink">Wallet −{formatPrice(quote.data.walletInPaise / 100)}</p>}
            </div>
            <Button type="submit" isDisabled={isPlacing || quote.isFetching || !quote.data?.codAvailable} className="flex-1">
              {isPlacing ? "Placing order…" : "Place order"}
            </Button>
          </div>
        </div>
      </form>
    );
  }

  return (
    <main>
      <DetailHeader title="Shipping Address" fallbackHref={ROUTES.cart} />
      <div className="mx-auto mt-12 w-[95%]">{renderContent()}</div>
      {pickerOpen && addresses.length > 0 && (
        <AddressPickerSheet
          addresses={addresses}
          selectedId={selectedId ?? ""}
          onSelect={(id) => {
            setSelectedId(id);
            setPickerOpen(false);
          }}
          onAddNew={() => { reset(EMPTY_ADDRESS); setSelectedId(null); setPickerOpen(false); }}
          onClose={() => setPickerOpen(false)}
        />
      )}
    </main>
  );
}

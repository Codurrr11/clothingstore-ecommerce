"use client";

import { Landmark, Wallet } from "lucide-react";
import Link from "next/link";
import { useState } from "react";
import { Button } from "@/components/ui/Button";
import { ROUTES } from "@/lib/constants";
import { formatDate, formatPrice } from "@/lib/format";
import { storeRequest } from "@/lib/store-request";
import { getSession } from "@/services/auth";

export type WalletData = {
  balanceInPaise: number;
  hasBank: boolean;
  destination: "wallet" | "bank";
  activity: { id: string; kind: string; amountInPaise: number; date: string; orderNumber: string | null }[];
  bankRefunds: { id: string; amountInPaise: number; status: string; orderNumber: string }[];
};

const LABELS: Record<string, string> = { order_payment: "Order payment", order_refund: "Wallet refund", admin_credit: "Wallet credit", admin_debit: "Wallet debit" };

export function WalletScreen({ initialWallet }: { initialWallet: WalletData }) {
  const [wallet, setWallet] = useState(initialWallet);
  const [destination, setDestination] = useState(wallet.destination);
  const [pending, setPending] = useState(false);
  const [notice, setNotice] = useState("");
  const [error, setError] = useState("");

  async function save() {
    setPending(true);
    setNotice("");
    setError("");
    try {
      const { csrf } = await getSession();
      const saved = await storeRequest<WalletData>("wallet", { destination, csrf });
      setWallet(saved);
      setDestination(saved.destination);
      setNotice("Refund preference saved.");
    } catch (failure) {
      setError(failure instanceof Error ? failure.message : "Could not save your refund preference.");
    } finally {
      setPending(false);
    }
  }

  return (
    <div className="mx-auto grid w-[95%] gap-12 pt-12 pb-[calc(var(--du)*24+env(safe-area-inset-bottom))]">
      <section className="rounded-panel bg-store-plum p-16 text-white shadow-soft" aria-labelledby="wallet-balance-title">
        <h2 id="wallet-balance-title" className="flex items-center gap-6 text-label"><Wallet aria-hidden="true" className="size-16 text-gold-trim" /> Available balance</h2>
        <p className="mt-6 font-display text-display-lg tabular-nums">{formatPrice(wallet.balanceInPaise / 100)}</p>
        <p className="mt-6 text-caption text-white/85">Automatically applied at checkout. You can turn it off before placing your order.</p>
      </section>
      <section className="rounded-card border border-line bg-surface p-14 shadow-soft" aria-labelledby="wallet-refund-title">
        <h2 id="wallet-refund-title" className="font-display text-title font-semibold text-maroon">Refund preference</h2>
        <p className="mt-5 text-caption text-ink-muted">Choose where you prefer to receive eligible refunds. Wallet payments return to RK Wallet.</p>
        <fieldset disabled={pending} className="mt-9 grid gap-6">
          <legend className="sr-only">Refund destination</legend>
          {([{ id: "wallet", label: "RK Wallet", Icon: Wallet }, { id: "bank", label: "Bank account", Icon: Landmark }] as const).map(({ id, label, Icon }) => (
            <label key={id} className="flex items-center gap-6 rounded-field border border-line bg-mist p-8 text-label font-medium has-checked:border-gold-trim">
              <Icon aria-hidden="true" className="size-15 shrink-0 text-store-plum-ink" />
              <span className="flex-1">{label}</span>
              <input type="radio" name="refund-destination" value={id} checked={destination === id} disabled={id === "bank" && !wallet.hasBank} onChange={() => setDestination(id)} className="size-15 accent-primary" />
            </label>
          ))}
        </fieldset>
        {!wallet.hasBank && <Link href={`${ROUTES.profileInfo}#refund-details-title`} className="mt-7 inline-block text-caption font-semibold text-maroon underline">Add a bank account</Link>}
        <Button onClick={save} isDisabled={pending || destination === wallet.destination} className="mt-10 w-full">{pending ? "Saving…" : "Save preference"}</Button>
        {notice && <p role="status" className="mt-6 text-caption text-success-ink">{notice}</p>}
        {error && <p role="alert" className="mt-6 text-caption text-danger">{error}</p>}
      </section>
      {wallet.bankRefunds.length > 0 && (
        <section className="rounded-card border border-line bg-surface p-14" aria-labelledby="bank-refund-title">
          <h2 id="bank-refund-title" className="font-display text-title font-semibold text-maroon">Bank refunds</h2>
          <ul className="mt-5 divide-y divide-line">
            {wallet.bankRefunds.map((refund) => <li key={refund.id} className="flex justify-between gap-6 py-8 text-caption"><span>#{refund.orderNumber} · {refund.status}</span><span className="shrink-0 font-semibold">{formatPrice(refund.amountInPaise / 100)}</span></li>)}
          </ul>
        </section>
      )}
      <section className="rounded-card border border-line bg-surface p-14" aria-labelledby="wallet-activity-title">
        <h2 id="wallet-activity-title" className="font-display text-title font-semibold text-maroon">Wallet activity</h2>
        {wallet.activity.length ? (
          <ul className="mt-5 divide-y divide-line">
            {wallet.activity.map((entry) => (
              <li key={entry.id} className="flex items-start justify-between gap-7 py-8">
                <div><p className="text-label font-semibold">{LABELS[entry.kind] ?? "Wallet adjustment"}</p><p className="text-micro text-ink-muted">{formatDate(entry.date)}{entry.orderNumber && ` · #${entry.orderNumber}`}</p></div>
                <span className={entry.amountInPaise > 0 ? "shrink-0 text-label font-semibold text-success-ink" : "shrink-0 text-label font-semibold"}>{entry.amountInPaise > 0 ? "+" : "−"}{formatPrice(Math.abs(entry.amountInPaise) / 100)}</span>
              </li>
            ))}
          </ul>
        ) : <p className="mt-7 text-caption text-ink-muted">No wallet activity yet.</p>}
      </section>
    </div>
  );
}

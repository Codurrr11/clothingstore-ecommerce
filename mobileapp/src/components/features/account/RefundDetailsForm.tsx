"use client";

import { ChevronDown, Landmark, ShieldCheck, Smartphone } from "lucide-react";
import { type FormEvent, useState } from "react";
import { Button } from "@/components/ui/Button";
import { TextField } from "@/components/ui/TextField";
import { cn } from "@/lib/cn";
import { storeRequest } from "@/lib/store-request";
import { getSession } from "@/services/auth";

export type RefundDetails = {
  bank: { lastFour: string; ifsc: string } | null;
  upi: { masked: string } | null;
};

const METHODS = [
  { id: "bank", label: "Bank account", Icon: Landmark },
  { id: "upi", label: "UPI ID", Icon: Smartphone },
] as const;

type RefundMethod = keyof RefundDetails;

export function RefundDetailsForm({ initialDetails }: { initialDetails: RefundDetails | null }) {
  const [details, setDetails] = useState(initialDetails);
  const [open, setOpen] = useState<RefundMethod | null>(null);
  const [pending, setPending] = useState(false);
  const [error, setError] = useState("");
  const [message, setMessage] = useState("");

  async function retry() {
    setPending(true);
    setError("");
    try {
      setDetails(await storeRequest<RefundDetails>("refund-details"));
    } catch {
      setError("Could not load your refund details. Try again.");
    } finally {
      setPending(false);
    }
  }

  async function save(method: RefundMethod, fields: object, status: string) {
    if (pending) return;
    setPending(true);
    setError("");
    setMessage("");
    try {
      const { csrf } = await getSession();
      const saved = await storeRequest<RefundDetails>("refund-details", { ...fields, method, csrf });
      setDetails(saved);
      setOpen(null);
      setMessage(status);
    } catch (failure) {
      setError(failure instanceof Error ? failure.message : "Could not update your refund details.");
    } finally {
      setPending(false);
    }
  }

  function submit(event: FormEvent<HTMLFormElement>, method: RefundMethod, label: string) {
    event.preventDefault();
    const fields = Object.fromEntries(new FormData(event.currentTarget));
    void save(method, fields, `${label} saved.`);
  }

  return (
    <section aria-labelledby="refund-details-title" className="rounded-card border border-line bg-surface p-14 shadow-soft">
      <h2 id="refund-details-title" className="flex items-center gap-6 font-display text-title font-semibold text-maroon">
        <ShieldCheck aria-hidden="true" className="size-16" /> Refund details
      </h2>
      <p className="mt-5 text-caption text-ink-muted">Save a bank account for eligible refunds. Choose your preferred destination in RK Wallet.</p>
      {details ? (
        <div className="mt-10 grid gap-7">
          {METHODS.map(({ id, label, Icon }) => {
            const savedLabel = id === "bank"
              ? details.bank && `•••• ${details.bank.lastFour} · ${details.bank.ifsc}`
              : details.upi?.masked;
            const expanded = open === id;
            return (
              <div key={id} className="overflow-hidden rounded-field border border-line">
                <button type="button" aria-controls={`refund-${id}`} aria-expanded={expanded} disabled={pending} onClick={() => { setOpen(expanded ? null : id); setError(""); setMessage(""); }} className="flex w-full items-center gap-7 bg-mist p-8 text-left focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary">
                  <span className="grid size-28 shrink-0 place-items-center rounded-full bg-white text-store-plum-ink"><Icon aria-hidden="true" className="size-15" /></span>
                  <span className="min-w-0 flex-1">
                    <span className="block text-label font-semibold">{label}</span>
                    <span className="block text-micro wrap-anywhere text-ink-muted">{savedLabel || "Add details"}</span>
                  </span>
                  <ChevronDown aria-hidden="true" className={cn("size-15 shrink-0 text-store-plum-ink", expanded && "rotate-180")} />
                </button>
                <div id={`refund-${id}`} hidden={!expanded}>
                  {expanded && (
                    <form autoComplete="off" onSubmit={(event) => submit(event, id, label)} className="grid gap-8 p-9">
                      {id === "bank" ? (
                        <>
                          <TextField label="Account holder name" name="name" minLength={2} maxLength={150} required readOnly={pending} />
                          <TextField label="Account number" name="account" type="text" inputMode="numeric" pattern="[0-9]{6,20}" maxLength={20} required readOnly={pending} />
                          <TextField label="IFSC code" name="ifsc" autoCapitalize="characters" spellCheck={false} maxLength={11} pattern="[A-Za-z]{4}0[A-Za-z0-9]{6}" required readOnly={pending} />
                        </>
                      ) : (
                        <TextField label="UPI ID" name="upi" placeholder="name@bank" autoCapitalize="none" spellCheck={false} maxLength={150} required readOnly={pending} />
                      )}
                      <div className="flex flex-wrap items-center gap-7">
                        <Button type="submit" isDisabled={pending} className="h-[calc(var(--du)*36.8)]! w-110 px-4!">
                          {pending ? "Updating…" : "Save details"}
                        </Button>
                        {savedLabel && <button type="button" onClick={() => void save(id, { remove: true }, `${label} removed.`)} disabled={pending} className="px-4 py-7 text-caption font-medium text-maroon underline underline-offset-3">Remove</button>}
                      </div>
                    </form>
                  )}
                </div>
              </div>
            );
          })}
        </div>
      ) : <Button className="mt-8" variant="light" onClick={retry} isDisabled={pending}>{pending ? "Loading…" : "Reload refund details"}</Button>}
      {message && <p role="status" className="mt-7 text-caption text-success-ink">{message}</p>}
      {error && <p role="alert" className="mt-7 text-caption text-danger">{error}</p>}
    </section>
  );
}

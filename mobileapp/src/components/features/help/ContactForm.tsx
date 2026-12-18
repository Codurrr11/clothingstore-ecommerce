"use client";

import { appPath } from "@/lib/app-path";
import { useState } from "react";
import { useEffect, useRef } from "react";
import { ArrowUpRight, X } from "lucide-react";
import { toast } from "sonner";

const SUBJECTS = [
  "Order support",
  "Product enquiry",
  "Delivery",
  "Return or refund",
  "Payment",
  "Other",
];

type ContactResult = { success?: boolean; message?: string };

const fieldClassName = "mt-5 min-h-40 w-full rounded-field border border-line bg-surface px-11 py-9 text-body text-ink outline-none transition-colors placeholder:text-ink-muted/65 focus:border-gold-trim focus:ring-2 focus:ring-gold-trim/20";

export function OpenContactFormButton({ className }: { className: string }) {
  return (
    <button
      type="button"
      onClick={() => window.dispatchEvent(new Event("rk:open-contact-form"))}
      className={className}
    >
      Send an enquiry
      <ArrowUpRight aria-hidden="true" className="size-14" />
    </button>
  );
}

export function ContactForm() {
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [isOpen, setIsOpen] = useState(false);
  const sectionRef = useRef<HTMLElement>(null);

  useEffect(() => {
    function openForm() {
      setIsOpen(true);
      window.setTimeout(() => sectionRef.current?.scrollIntoView({ behavior: "smooth", block: "start" }), 0);
    }
    window.addEventListener("rk:open-contact-form", openForm);
    return () => window.removeEventListener("rk:open-contact-form", openForm);
  }, []);

  async function handleSubmit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (isSubmitting) return;
    setIsSubmitting(true);

    const form = event.currentTarget;
    const values = new FormData(form);
    const payload = Object.fromEntries(values.entries());

    try {
      const response = await fetch(appPath("/api/contact"), {
        method: "POST",
        headers: { "Content-Type": "application/json", "X-RK-Mobile": "1" },
        body: JSON.stringify(payload),
      });
      let result: ContactResult = {};
      try {
        result = await response.json() as ContactResult;
      } catch {
        throw new Error("We could not send your message. Please try again.");
      }
      if (!response.ok || result.success !== true) {
        throw new Error(result.message || "We could not send your message. Please try again.");
      }
      form.reset();
      toast.success(result.message || "Your message was sent. Our team will get back to you.");
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "We could not send your message. Please try again.");
    } finally {
      setIsSubmitting(false);
    }
  }

  return (
    <section ref={sectionRef} id="contact-form" aria-labelledby="contact-form-title" className="scroll-mt-16 rounded-panel border border-line bg-surface p-14 shadow-soft">
      <div className="mb-14 flex items-start justify-between gap-8">
        <div>
          <p className="text-chip font-semibold uppercase tracking-[0.14em] text-maroon">PERSONAL ASSISTANCE</p>
          <h2 id="contact-form-title" className="mt-3 font-display text-display-sm">Send us a message</h2>
          <p className="mt-5 text-body text-ink-muted">Share your question and our team will help you out.</p>
        </div>
        {isOpen && (
          <button type="button" aria-label="Close enquiry form" onClick={() => setIsOpen(false)} className="grid size-30 shrink-0 place-items-center rounded-full border border-line bg-mist text-store-plum-ink">
            <X aria-hidden="true" className="size-15" />
          </button>
        )}
      </div>

      {!isOpen ? (
        <button type="button" onClick={() => setIsOpen(true)} className="flex min-h-42 w-full items-center justify-center gap-7 rounded-full border border-gold-trim/70 bg-store-plum px-14 text-label font-semibold text-surface shadow-soft transition-transform hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-store-plum active:scale-[.98]">
          Open enquiry form
          <ArrowUpRight aria-hidden="true" className="size-14" />
        </button>
      ) : (
      <form className="space-y-11" onSubmit={handleSubmit}>
        <div>
          <label htmlFor="contact-full-name" className="text-label font-semibold text-ink">Full name</label>
          <input id="contact-full-name" name="name" type="text" autoComplete="name" maxLength={150} required placeholder="Enter your full name" className={fieldClassName} />
        </div>

        <div className="grid grid-cols-2 gap-9">
          <div className="min-w-0">
            <label htmlFor="contact-mobile" className="text-label font-semibold text-ink">Mobile number</label>
            <input id="contact-mobile" name="phone" type="tel" inputMode="tel" autoComplete="tel" maxLength={40} required placeholder="+91 00000 00000" className={fieldClassName} />
          </div>
          <div className="min-w-0">
            <label htmlFor="contact-email" className="text-label font-semibold text-ink">Email address</label>
            <input id="contact-email" name="email" type="email" autoComplete="email" maxLength={190} required placeholder="you@example.com" className={fieldClassName} />
          </div>
        </div>

        <div>
          <label htmlFor="contact-order-id" className="text-label font-semibold text-ink">Order ID <span className="font-normal text-ink-muted">(optional)</span></label>
          <input id="contact-order-id" name="orderId" type="text" autoComplete="off" maxLength={100} placeholder="e.g. RK12345" className={fieldClassName} />
        </div>

        <div>
          <label htmlFor="contact-subject" className="text-label font-semibold text-ink">Subject</label>
          <select id="contact-subject" name="subject" required defaultValue="" className={`${fieldClassName} appearance-none`}>
            <option value="" disabled>Select a subject</option>
            {SUBJECTS.map((subject) => <option key={subject} value={subject}>{subject}</option>)}
          </select>
        </div>

        <div>
          <label htmlFor="contact-message" className="text-label font-semibold text-ink">Message</label>
          <textarea id="contact-message" name="message" required maxLength={5000} rows={5} placeholder="Tell us how we can help..." className={`${fieldClassName} min-h-120 resize-y`} />
        </div>

        <button type="submit" disabled={isSubmitting} className="flex min-h-42 w-full items-center justify-center rounded-full border border-gold-trim/70 bg-store-plum px-14 text-label font-semibold text-surface shadow-soft transition-transform hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-store-plum active:scale-[.98] disabled:cursor-wait disabled:opacity-65">
          {isSubmitting ? "Sending…" : "Send message"}
        </button>
      </form>
      )}
    </section>
  );
}

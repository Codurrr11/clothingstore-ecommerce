import { ArrowUpRight, Clock3, Headset, Mail, MapPin, MessageCircle, Phone } from "lucide-react";
import { DetailHeader } from "@/components/layout/DetailHeader";
import { ContactForm, OpenContactFormButton } from "@/components/features/help/ContactForm";
import { ROUTES } from "@/lib/constants";
import { getStoreContent } from "@/services/store-content";

export default async function HelpPage() {
  const { contact, about, faqs } = await getStoreContent();
  const phoneHref = `tel:${contact.phone.replace(/[^+\d]/g, "")}`;
  const whatsappDigits = contact.whatsapp.replace(/\D/g, "");
  const whatsappHref = contact.whatsapp.startsWith("http")
    ? contact.whatsapp
    : whatsappDigits ? `https://wa.me/${whatsappDigits}` : "";

  return (
    <main className="min-h-dvh pb-30">
      <DetailHeader title="Help Center" fallbackHref={ROUTES.account} compact />
      <div className="space-y-20 px-14 pt-14">
        <section className="relative overflow-hidden rounded-panel bg-store-plum px-16 py-20 text-surface shadow-soft">
          <div aria-hidden="true" className="pointer-events-none absolute -top-36 -right-24 size-160 rounded-full border border-gold-trim/35" />
          <div aria-hidden="true" className="pointer-events-none absolute -top-16 -right-5 size-100 rounded-full border border-gold-trim/25" />
          <span className="inline-flex items-center gap-6 rounded-full border border-gold-trim/45 bg-white/10 px-10 py-5 text-chip font-semibold text-[#f2d68e]">
            <Headset aria-hidden="true" className="size-14" />
            WE ARE HERE TO HELP
          </span>
          <h1 className="mt-12 max-w-[270px] font-display text-display-md leading-tight">How can we help you?</h1>
          <p className="mt-7 max-w-[290px] text-body text-white/75">Questions about an order, delivery, or a saree? Reach our team using any option below.</p>
          <OpenContactFormButton className="mt-16 inline-flex min-h-38 items-center justify-center gap-7 rounded-full border border-gold-trim/70 bg-[#f2d68e] px-15 text-label font-semibold text-store-plum-ink shadow-soft transition-transform active:scale-[.97]" />
        </section>

        <section aria-labelledby="contact-title" className="space-y-10">
          <div>
            <p className="text-chip font-semibold uppercase tracking-[0.14em] text-maroon">GET IN TOUCH</p>
            <h2 id="contact-title" className="mt-3 font-display text-display-sm">Contact Clothing Store</h2>
          </div>
          <div className="grid grid-cols-2 gap-9">
            <a href={phoneHref} className="group flex min-h-92 flex-col justify-between rounded-card border border-line bg-surface p-13 shadow-soft transition-colors hover:border-gold-trim/70">
              <span className="grid size-32 place-items-center rounded-full bg-cream text-store-plum-ink"><Phone aria-hidden="true" className="size-15" /></span>
              <span className="min-w-0">
                <span className="block text-caption font-medium text-ink-muted">Call our team</span>
                <span className="mt-3 block truncate text-label font-semibold text-store-plum-ink">{contact.phone}</span>
              </span>
            </a>
            <a href={`mailto:${contact.email}`} className="group flex min-h-92 flex-col justify-between rounded-card border border-line bg-surface p-13 shadow-soft transition-colors hover:border-gold-trim/70">
              <span className="grid size-32 place-items-center rounded-full bg-cream text-store-plum-ink"><Mail aria-hidden="true" className="size-15" /></span>
              <span className="min-w-0">
                <span className="block text-caption font-medium text-ink-muted">Email our team</span>
                <span className="mt-3 block truncate text-label font-semibold text-store-plum-ink">{contact.email}</span>
              </span>
            </a>
            {whatsappHref && (
              <a href={whatsappHref} target="_blank" rel="noreferrer" className="group col-span-2 flex min-h-68 items-center gap-11 rounded-card border border-[#cfe4d2] bg-[#f1f8f1] px-13 py-10 transition-colors hover:border-[#8fbe98] hover:bg-[#edf7ee]">
                <span className="grid size-38 shrink-0 place-items-center rounded-full bg-[#dff0e1] text-[#287441]"><MessageCircle aria-hidden="true" className="size-18" /></span>
                <span className="min-w-0 flex-1">
                  <span className="block text-label font-semibold text-[#205d35]">Chat with us on WhatsApp</span>
                  <span className="mt-2 block text-caption text-ink-muted">Quick help from our team</span>
                </span>
                <span className="grid size-30 shrink-0 place-items-center rounded-full bg-white/80 text-[#287441]"><ArrowUpRight aria-hidden="true" className="size-15" /></span>
              </a>
            )}
          </div>
          <div className="grid grid-cols-2 gap-9">
            <div className="col-span-2 flex items-start gap-11 rounded-card border border-line bg-mist/75 p-13">
              <span className="grid size-32 shrink-0 place-items-center rounded-full bg-surface text-maroon shadow-soft"><MapPin aria-hidden="true" className="size-16" /></span>
              <div className="min-w-0">
                <p className="text-caption font-semibold uppercase tracking-[0.1em] text-ink-muted">Visit our store</p>
                <p className="mt-4 text-body leading-relaxed text-ink">{contact.address}</p>
              </div>
            </div>
            <div className="col-span-2 flex items-start gap-11 rounded-card border border-line bg-surface p-13 shadow-soft">
              <span className="grid size-32 shrink-0 place-items-center rounded-full bg-cream text-maroon"><Clock3 aria-hidden="true" className="size-16" /></span>
              <div className="min-w-0 flex-1">
                <div className="flex flex-wrap items-center justify-between gap-7">
                  <p className="text-label font-semibold text-ink">Support hours</p>
                  <span className="rounded-full bg-[#edf4e9] px-9 py-4 text-caption font-semibold text-[#35633b]">Open daily</span>
                </div>
                <p className="mt-4 text-body text-store-plum-ink">{contact.hours}</p>
                {(contact.callText || contact.emailText) && (
                  <div className="mt-10 space-y-6 border-t border-line pt-9 text-caption leading-relaxed text-ink-muted">
                    {contact.callText && <p>{contact.callText}</p>}
                    {contact.emailText && <p>{contact.emailText}</p>}
                  </div>
                )}
              </div>
            </div>
          </div>
        </section>

        <ContactForm />

        {about.title && (
          <section className="rounded-card border border-line bg-surface p-14 shadow-soft">
            <p className="text-chip font-semibold uppercase tracking-[0.14em] text-maroon">ABOUT US</p>
            <h2 className="mt-4 font-display text-display-sm">{about.title}</h2>
            <p className="mt-8 whitespace-pre-line text-body leading-relaxed text-ink-muted">{about.body}</p>
          </section>
        )}
        {faqs.length > 0 && (
          <section className="space-y-10">
            <div>
              <p className="text-chip font-semibold uppercase tracking-[0.14em] text-maroon">NEED AN ANSWER?</p>
              <h2 className="mt-3 font-display text-display-sm">Frequently asked questions</h2>
            </div>
            <div className="space-y-8">
              {faqs.map(({ id, question, answer }) => (
                <details key={id} className="group rounded-card border border-line bg-surface px-13 py-12 shadow-soft open:border-gold-trim/55">
                  <summary className="flex cursor-pointer list-none items-center justify-between gap-8 text-label font-semibold text-ink marker:hidden [&::-webkit-details-marker]:hidden">
                    {question}
                    <span aria-hidden="true" className="grid size-24 shrink-0 place-items-center rounded-full bg-mist text-store-plum-ink transition-transform group-open:rotate-45">+</span>
                  </summary>
                  <p className="mt-10 border-t border-line pt-10 whitespace-pre-line text-body leading-relaxed text-ink-muted">{answer}</p>
                </details>
              ))}
            </div>
          </section>
        )}
      </div>
    </main>
  );
}

"use client";

import { appPath } from "@/lib/app-path";
import { ArrowRight, Check, Download, Images, LoaderCircle, RotateCcw, ScanFace, Sparkles, Upload, UserRound, X, ZoomIn, ZoomOut } from "lucide-react";
import Image from "@/components/shared/AppImage";
import Link from "next/link";
import { type FormEvent, useEffect, useRef, useState } from "react";
import { ROUTES } from "@/lib/constants";
import { getSession } from "@/services/auth";
import styles from "./ProductTryOn.module.css";

const DIALOG_ID = "product-try-on";
const PHOTO_TYPES = ["image/jpeg", "image/png", "image/webp"];
const PHOTO_ERROR = "Choose a JPG, PNG or WebP photo up to 5 MB.";
const PHOTO_EXAMPLES = ["Clear, front-facing photo", "Avoid side profiles", "Avoid sunglasses", "Avoid low light"];

type ProductTryOnProps = {
  productId: string;
  productSlug: string;
  productTitle: string;
  productPhoto?: string;
};

function openTryOn() {
  const dialog = document.getElementById(DIALOG_ID);
  if (dialog instanceof HTMLDialogElement && !dialog.open) {
    dialog.showModal();
  }
}

export function ProductTryOnGalleryButton() {
  return (
    <button
      type="button"
      aria-haspopup="dialog"
      aria-controls={DIALOG_ID}
      onClick={openTryOn}
      className="pointer-events-auto relative inline-flex h-28 items-center gap-4 justify-self-start rounded-full border border-surface/80 bg-grain-maroon px-8 text-chip font-semibold whitespace-nowrap text-surface shadow-soft after:absolute after:inset-x-0 after:top-1/2 after:h-[44px] after:-translate-y-1/2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-surface"
    >
      <Sparkles aria-hidden="true" className="size-11 shrink-0 text-gold-trim" />
      AI Try-On
    </button>
  );
}

export function ProductTryOn({ productId, productSlug, productTitle, productPhoto }: ProductTryOnProps) {
  const [pending, setPending] = useState(false);
  const [access, setAccess] = useState<"checking" | "signed-out" | "form">("checking");
  const [message, setMessage] = useState("");
  const [photoPreview, setPhotoPreview] = useState("");
  const [image, setImage] = useState("");
  const [downloadUrl, setDownloadUrl] = useState("");
  const [zoomed, setZoomed] = useState(false);
  const sessionCheck = useRef(0);
  const fileInput = useRef<HTMLInputElement>(null);
  useEffect(() => () => { if (image) URL.revokeObjectURL(image); }, [image]);
  useEffect(() => () => { if (photoPreview) URL.revokeObjectURL(photoPreview); }, [photoPreview]);

  async function checkAccess() {
    const check = ++sessionCheck.current;
    setAccess("checking");
    const session = await getSession().catch(() => null);
    if (check === sessionCheck.current) setAccess(session && !session.user ? "signed-out" : "form");
  }

  function choosePhoto(input: HTMLInputElement) {
    const photo = input.files?.[0];
    if (!photo) return;
    if ((photo.type && !PHOTO_TYPES.includes(photo.type)) || !photo.size || photo.size > 5 * 1024 * 1024) {
      input.value = "";
      setPhotoPreview("");
      setMessage(PHOTO_ERROR);
      return;
    }
    setMessage("");
    setPhotoPreview(URL.createObjectURL(photo));
  }

  function startOver() {
    setImage("");
    setDownloadUrl("");
    setZoomed(false);
    setMessage("");
    setPhotoPreview("");
    requestAnimationFrame(() => fileInput.current?.focus());
  }

  async function generate(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (pending) return;
    const body = new FormData(event.currentTarget);
    setMessage("");
    setPending(true);
    try {
      const session = await getSession();
      if (!session.user) {
        setAccess("signed-out");
        setPhotoPreview("");
        return;
      }
      body.set("csrf_token", session.csrf);
      body.set("product_id", productId);
      const response = await fetch(appPath("/api/store/try-on"), { method: "POST", headers: { "X-RK-Mobile": "1" }, body });
      if (!response.ok) {
        const failure = await response.json().catch(() => null);
        throw new Error(failure?.message || "Could not create your try-on photo. Please try again.");
      }
      setImage(URL.createObjectURL(await response.blob()));
      const galleryId = response.headers.get("X-Try-On-Gallery-Id");
      setDownloadUrl(galleryId && /^[1-9]\d{0,19}$/.test(galleryId) ? appPath(`/api/store/try-on-image?id=${galleryId}&download=1`) : "");
      setPhotoPreview("");
      setMessage(response.headers.get("X-Try-On-Saved") === "1" ? "Saved in My Try-On Photos." : "Your preview is ready. You can download it here.");
    } catch (error) {
      setMessage(error instanceof Error ? error.message : "Could not create your try-on photo.");
    } finally {
      setPending(false);
    }
  }

  return (
    <>
      <button
        type="button"
        aria-haspopup="dialog"
        aria-controls={DIALOG_ID}
        onClick={openTryOn}
        className="mt-18 flex w-full items-center gap-10 rounded-card border border-line bg-grain-cream p-10 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
      >
        <span className="relative grid size-40 shrink-0 place-items-center rounded-field bg-maroon-deep text-accent">
          <ScanFace aria-hidden="true" className="size-21" />
          <Sparkles aria-hidden="true" className="absolute top-2 right-2 size-11 text-accent" />
        </span>
        <span className="min-w-0 flex-1">
          <span className="block font-display text-display-sm">Try this saree on</span>
          <span className="mt-2 block text-caption text-ink-muted">
            See how this saree could look on you using your photo.
          </span>
        </span>
        <ArrowRight aria-hidden="true" className="size-16 shrink-0 text-maroon" />
      </button>
      <dialog
        id={DIALOG_ID}
        aria-labelledby="product-try-on-title"
        className={styles.dialog}
        onToggle={(event) => {
          if (event.newState === "open" && access !== "form" && !image) void checkAccess();
        }}
      >
        <header className={image ? styles.resultHeader : styles.header}>
          <div>
            <h2 id="product-try-on-title">Try this saree on</h2>
            {!image && <p>{access === "form" ? "Meta uses your photo to create a preview for your private Try Saree gallery." : "Your try-on previews are saved in your private gallery."}</p>}
          </div>
          <form method="dialog">
            <button type="submit" aria-label="Close try-on" className={styles.iconButton}>
              <X aria-hidden="true" size={18} />
            </button>
          </form>
        </header>
        <div className={styles.body}>
          {access === "checking" && <p role="status" className={styles.status}>Checking your account…</p>}
          {access === "signed-out" && (
            <Link href={`${ROUTES.login}?next=${encodeURIComponent(ROUTES.product(productSlug))}`} className={styles.primary}>
              Sign in to try on <ArrowRight aria-hidden="true" size={18} />
            </Link>
          )}
          {access === "form" && !image && (
            <form onSubmit={generate} className={styles.form}>
              <div className={styles.pair}>
                <figure className={styles.reference}>
                  <figcaption>Selected saree</figcaption>
                  <div className={styles.productPhoto}>
                    {productPhoto ? <Image src={productPhoto} alt={productTitle} fill sizes="(max-width: 480px) 36vw, 176px" /> : <Images aria-hidden="true" size={26} />}
                  </div>
                </figure>
                <div className={styles.picker}>
                  <label htmlFor="try-on-photo">Your photo</label>
                  <div className={photoPreview ? `${styles.upload} ${styles.hasPhoto}` : styles.upload}>
                    {photoPreview ? (
                      // eslint-disable-next-line @next/next/no-img-element -- Local file preview uses a blob URL.
                      <img src={photoPreview} alt="Your selected photo" />
                    ) : <span className={styles.portrait}><UserRound aria-hidden="true" size={29} strokeWidth={1.4} /></span>}
                    <span className={styles.pickAction}><Upload aria-hidden="true" size={15} /> {photoPreview ? "Change photo" : "Choose photo"}</span>
                    <small id="try-on-formats" className={photoPreview ? "sr-only" : undefined}>JPG, PNG or WebP · up to 5 MB</small>
                    <input ref={fileInput} id="try-on-photo" name="photo" type="file" accept={PHOTO_TYPES.join(",")} aria-describedby="try-on-formats try-on-photo-tip" onChange={(event) => choosePhoto(event.currentTarget)} required disabled={pending} />
                  </div>
                </div>
              </div>
              <aside className={styles.guide} aria-label="Photo tips">
                <p id="try-on-photo-tip"><Sparkles aria-hidden="true" size={17} /> Use a clear, front-facing photo.</p>
                <ul className={styles.examples} aria-label="Photo examples">
                  {PHOTO_EXAMPLES.map((example, index) => (
                    <li key={example} title={example}>
                      <span className="sr-only">{example}</span>
                      {index === 0 ? <Check aria-hidden="true" size={16} /> : <X aria-hidden="true" size={16} />}
                    </li>
                  ))}
                </ul>
              </aside>
              <button type="submit" disabled={pending} className={styles.primary}>
                {pending ? <><LoaderCircle aria-hidden="true" className="animate-spin motion-reduce:animate-none" size={18} /> Creating preview…</> : <>Generate preview <ArrowRight aria-hidden="true" size={18} /></>}
              </button>
            </form>
          )}
          {(pending || message) && <p role="status" className={styles.status}>{pending ? "Creating your saree try-on photo…" : message}</p>}
          {image && (
            <>
              <div className={styles.resultFrame}>
                <div className={zoomed ? `${styles.resultPhoto} ${styles.zoomed}` : styles.resultPhoto} tabIndex={zoomed ? 0 : undefined}>
                  {/* eslint-disable-next-line @next/next/no-img-element -- Generated image uses a blob URL. */}
                  <img src={image} alt="AI-generated preview of you wearing the selected saree" />
                </div>
                <button type="button" className={styles.iconButton} aria-label={zoomed ? "Zoom out" : "Zoom in"} onClick={() => setZoomed(!zoomed)}>
                  {zoomed ? <ZoomOut aria-hidden="true" size={19} /> : <ZoomIn aria-hidden="true" size={19} />}
                </button>
              </div>
              <div className={styles.resultActions}>
                <a href={downloadUrl || image} download={downloadUrl ? undefined : "clothingstore-try-on.png"} className={styles.primary}><Download aria-hidden="true" size={17} /> Download</a>
                <Link href={ROUTES.tryOnGallery}><Images aria-hidden="true" size={17} /> My gallery</Link>
                <button type="button" onClick={startOver}><RotateCcw aria-hidden="true" size={17} /> New photo</button>
              </div>
            </>
          )}
          {!image && access === "form" && <Link href={ROUTES.tryOnGallery} className={styles.gallery}><Images aria-hidden="true" size={16} /> My Try-On Photos</Link>}
        </div>
      </dialog>
    </>
  );
}

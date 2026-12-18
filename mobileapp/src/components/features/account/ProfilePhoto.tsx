"use client";

import { appPath } from "@/lib/app-path";
import { Camera } from "lucide-react";
import Image from "@/components/shared/AppImage";
import { useRouter } from "next/navigation";
import { useRef, useState } from "react";
import { getSession } from "@/services/auth";
import type { User } from "@/types/catalog";

const DEFAULT_AVATAR = "/icons/icon-512.png";
const PHOTO_TYPES = ["image/jpeg", "image/png", "image/webp"];

export function ProfilePhoto({ user }: { user: User }) {
  const router = useRouter();
  const input = useRef<HTMLInputElement>(null);
  const [photo, setPhoto] = useState(user.avatar.src);
  const [pending, setPending] = useState(false);
  const [error, setError] = useState("");
  const [message, setMessage] = useState("");
  const initials = user.name.trim().split(/\s+/).slice(0, 2).map((word) => Array.from(word)[0]).join("");

  async function save(file?: File) {
    if (pending) return;
    setError("");
    setMessage("");
    if (file && ((!PHOTO_TYPES.includes(file.type) && file.type) || !file.size || file.size > 2 * 1024 * 1024)) {
      setError("Choose a JPG, PNG or WebP photo up to 2 MB.");
      return;
    }
    setPending(true);
    try {
      const session = await getSession();
      const data = new FormData();
      data.set("csrf", session.csrf);
      if (file) data.set("photo", file);
      else data.set("remove", "1");
      const response = await fetch(appPath("/api/store/profile-photo"), { method: "POST", headers: { "X-RK-Mobile": "1" }, body: data });
      const result = await response.json();
      if (!response.ok) throw new Error(result.message);
      setPhoto(result.src);
      setMessage(file ? "Profile photo saved." : "Profile photo removed.");
      router.refresh();
    } catch (failure) {
      setError(failure instanceof Error ? failure.message : "Could not update your photo. Try again.");
    } finally {
      setPending(false);
    }
  }

  return (
    <section aria-labelledby="profile-photo-title" className="rounded-card border border-gold-trim/40 bg-store-plum p-14 text-white shadow-soft">
      <div className="flex items-center gap-12">
        <div className="relative grid size-56 shrink-0 place-items-center overflow-hidden rounded-full border border-gold-trim bg-surface font-display text-display-md text-store-plum-ink">
          {photo === DEFAULT_AVATAR ? <span aria-hidden="true" className="uppercase">{initials}</span> : <Image src={photo} alt="Your profile photo" fill unoptimized className="object-cover" />}
        </div>
        <div className="min-w-0">
          <h2 id="profile-photo-title" className="font-display text-display-sm wrap-anywhere">{user.name}</h2>
          <div className="mt-5 flex flex-wrap items-center gap-x-7 gap-y-4">
            <input ref={input} type="file" accept={PHOTO_TYPES.join(",")} hidden onChange={(event) => {
              const file = event.currentTarget.files?.[0];
              event.currentTarget.value = "";
              if (file) void save(file);
            }} />
            <button type="button" onClick={() => input.current?.click()} disabled={pending} className="inline-flex min-h-[36px] items-center gap-4 rounded-full bg-white px-9 text-caption font-semibold text-store-plum-ink disabled:opacity-65">
              <Camera aria-hidden="true" className="size-13" /> {pending ? "Updating…" : photo === DEFAULT_AVATAR ? "Add profile photo" : "Change photo"}
            </button>
            {photo !== DEFAULT_AVATAR && <button type="button" className="text-caption font-medium underline underline-offset-3 disabled:opacity-65" onClick={() => void save()} disabled={pending}>Remove photo</button>}
          </div>
        </div>
      </div>
      {error && <p role="alert" className="mt-6 text-caption text-rose-100">{error}</p>}
      {message && <p role="status" className="mt-6 text-caption text-white/85">{message}</p>}
    </section>
  );
}

"use client";

import { appPath } from "@/lib/app-path";
import Link from "next/link";
import { type FormEvent, useRef, useState } from "react";
import { Button } from "@/components/ui/Button";
import { TextField } from "@/components/ui/TextField";
import { ROUTES } from "@/lib/constants";
import { continueAsGuest, sendMobileCode } from "@/services/firebase-access";
import { AUTH_INPUT_CLASS, AUTH_LINK_CLASS, AUTH_PRIMARY_CLASS } from "./auth-classes";

type Mode = "phone" | "register" | "link";
type ConfirmCode = Awaited<ReturnType<typeof sendMobileCode>>;

function errorMessage(error: unknown) {
  const code = typeof error === "object" && error && "code" in error ? error.code : undefined;
  switch (code) {
    case "auth/invalid-verification-code": return "That code is incorrect. Try again.";
    case "auth/code-expired": case "auth/session-expired": return "The code expired. Request a new SMS.";
    case "auth/unauthorized-domain": case "auth/captcha-check-failed": return "SMS verification could not start on this address. Open the store on its authorized domain.";
    case "auth/billing-not-enabled": case "auth/quota-exceeded": return "SMS verification is temporarily unavailable.";
    case "auth/too-many-requests": return "Too many attempts. Wait a few minutes before trying again.";
    case "auth/operation-not-allowed": return "This sign-in method is unavailable in Firebase.";
    default: return error instanceof Error && !code ? error.message : "Could not complete sign-in. Try again.";
  }
}

export function FirebaseAccess({ mode, next }: { mode: Mode; next: string }) {
  const [showPhone, setShowPhone] = useState(mode === "link");
  const [mobile, setMobile] = useState("");
  const [name, setName] = useState("");
  const [code, setCode] = useState("");
  const [acceptedTerms, setAcceptedTerms] = useState(false);
  const [isCodeSent, setIsCodeSent] = useState(false);
  const [pending, setPending] = useState<"phone" | "guest" | null>(null);
  const [error, setError] = useState("");
  const captcha = useRef<HTMLDivElement>(null);
  const confirm = useRef<ConfirmCode | null>(null);
  const busy = useRef(false);

  async function run(action: "phone" | "guest", work: () => Promise<void>) {
    if (busy.current) return;
    busy.current = true;
    setPending(action);
    setError("");
    try {
      await work();
    } catch (error) {
      setError(errorMessage(error));
    } finally {
      busy.current = false;
      setPending(null);
    }
  }

  async function submitPhone(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    await run("phone", async () => {
      if (confirm.current) {
        if (!/^\d{6}$/.test(code)) throw new Error("Enter the six-digit SMS code.");
        await confirm.current(code, mode, name.trim(), acceptedTerms);
        window.location.replace(appPath(next));
        return;
      }
      if (!/^[6-9]\d{9}$/.test(mobile)) throw new Error("Enter a valid 10-digit Indian mobile number.");
      if (mode === "register" && (name.trim().length < 2 || !acceptedTerms)) {
        throw new Error("Enter your name and accept the store terms.");
      }
      if (!captcha.current) return;
      confirm.current = await sendMobileCode(`+91${mobile}`, captcha.current);
      setIsCodeSent(true);
    });
  }

  function resetCode() {
    confirm.current = null;
    setIsCodeSent(false);
    setCode("");
    setError("");
  }

  return (
    <div className={mode === "link" ? "" : "mt-[14px] space-y-[9px]"}>
      {mode !== "link" && (
        <button type="button" disabled={!!pending} aria-expanded={showPhone} onClick={() => setShowPhone(!showPhone)} className="min-h-[44px] w-full rounded-full border border-auth-option-line px-8 text-[14px] font-semibold text-auth-option focus-visible:outline-2">
          {mode === "register" ? "Register with mobile OTP" : "Sign in with mobile OTP"}
        </button>
      )}
      {showPhone && (
        <form noValidate onSubmit={submitPhone} className="space-y-[11px] rounded-[15px] bg-auth-field p-[12px]">
          {!isCodeSent && mode === "register" && (
            <TextField label="Full name" autoComplete="name" maxLength={150} value={name} onChange={(event) => setName(event.target.value)} inputClassName={AUTH_INPUT_CLASS} />
          )}
          {isCodeSent ? (
            <>
              <p role="status" className="text-[13px]">Code sent to +91 {mobile}.</p>
              <TextField key="code" label="SMS code" autoComplete="one-time-code" inputMode="numeric" maxLength={6} value={code} onChange={(event) => setCode(event.target.value.replace(/\D/g, ""))} inputClassName={AUTH_INPUT_CLASS} />
            </>
          ) : (
            <>
              <TextField key="phone" label="Indian mobile number (+91)" autoComplete="tel-national" type="tel" inputMode="numeric" maxLength={10} value={mobile} onChange={(event) => setMobile(event.target.value.replace(/\D/g, ""))} inputClassName={AUTH_INPUT_CLASS} />
              <p className="text-[12px] text-auth-muted">We’ll send a verification SMS. Google processes your number for verification.</p>
              {mode === "register" && <label className="flex gap-6 text-[13px]"><input type="checkbox" checked={acceptedTerms} onChange={(event) => setAcceptedTerms(event.target.checked)} /> <span>I accept the <Link href={ROUTES.terms} className={AUTH_LINK_CLASS}>store terms</Link>.</span></label>}
            </>
          )}
          <Button type="submit" isDisabled={!!pending} className={AUTH_PRIMARY_CLASS}>
            {pending === "phone" ? "Please wait…" : isCodeSent ? "Verify code" : "Send SMS code"}
          </Button>
          {isCodeSent && <button type="button" disabled={!!pending} className="min-h-[36px] text-[13px] font-semibold text-auth-option" onClick={resetCode}>Change number or resend</button>}
        </form>
      )}
      <div ref={captcha} />
      {mode !== "link" && (
        <button type="button" disabled={!!pending} className="min-h-[44px] w-full text-[14px] font-semibold text-auth-option underline-offset-4 hover:underline focus-visible:outline-2"
          onClick={() => void run("guest", async () => { await continueAsGuest(); window.location.replace(appPath(ROUTES.home)); })}>
          {pending === "guest" ? "Opening the store…" : "Continue as guest"}
        </button>
      )}
      {error && <p role="alert" className="text-[13px] text-danger">{error}</p>}
    </div>
  );
}

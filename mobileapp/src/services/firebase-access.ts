import { storeRequest } from "@/lib/store-request";
import { getSession } from "./auth";

type PhoneMode = "phone" | "register" | "link";

async function firebaseAccess() {
  const [appSdk, authSdk, session] = await Promise.all([
    import("firebase/app"), import("firebase/auth"), getSession(),
  ]);
  if (!session.firebase.apiKey) throw new Error("Firebase sign-in is unavailable.");
  const app = appSdk.getApps().find(({ name }) => name === "rk-firebase-access")
    ?? appSdk.initializeApp(session.firebase, "rk-firebase-access");
  const auth = authSdk.getAuth(app);
  await authSdk.setPersistence(auth, authSdk.inMemoryPersistence);
  return { auth, authSdk, session };
}

export async function continueAsGuest() {
  const { auth, authSdk, session } = await firebaseAccess();
  if (session.user || session.guest) return;
  const credential = await authSdk.signInAnonymously(auth);
  try {
    await storeRequest("firebase-session", {
      mode: "guest", csrf_token: session.csrf, id_token: await credential.user.getIdToken(),
    });
  } finally {
    await authSdk.signOut(auth).catch(() => undefined);
  }
}

export async function sendMobileCode(phone: string, captchaContainer: HTMLElement) {
  const { auth, authSdk, session } = await firebaseAccess();
  const verifier = new authSdk.RecaptchaVerifier(auth, captchaContainer, { size: "invisible" });
  try {
    const confirmation = await authSdk.signInWithPhoneNumber(auth, phone, verifier);
    let verified: Awaited<ReturnType<typeof confirmation.confirm>> | undefined;
    return async (code: string, mode: PhoneMode, name: string, acceptedTerms: boolean) => {
      verified ??= await confirmation.confirm(code);
      await storeRequest("firebase-session", {
        mode, name, accepted_terms: acceptedTerms, csrf_token: session.csrf, id_token: await verified.user.getIdToken(),
      });
      await authSdk.signOut(auth).catch(() => undefined);
    };
  } finally {
    verifier.clear();
  }
}

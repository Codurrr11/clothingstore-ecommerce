import type { FirebaseOptions } from "firebase/app";
import { storeRequest } from "@/lib/store-request";
import type { User } from "@/types/catalog";

export type StoreSession = { user: User | null; guest: boolean; csrf: string; firebase: FirebaseOptions };

export function getSession() {
  return storeRequest<StoreSession>("session");
}

export function signIn(input: { identifier: string; password: string; remember: boolean }) {
  return storeRequest("login", input);
}

export function signUp(input: Pick<User, "name" | "email" | "phone"> & { password: string }) {
  return storeRequest("signup", input);
}

function requestAndroidGoogleToken(signal: AbortSignal): Promise<string> {
  const requestId = Array.from(crypto.getRandomValues(new Uint8Array(16)), (byte) => byte.toString(16).padStart(2, "0")).join("");
  return new Promise((resolve, reject) => {
    function cleanup() {
      window.removeEventListener("rk-native-google", receive);
      signal.removeEventListener("abort", abort);
    }
    function abort() {
      cleanup();
      reject(signal.reason);
    }
    function receive(event: Event) {
      const result = (event as CustomEvent<{ requestId?: string; idToken?: string; error?: string }>).detail;
      if (result?.requestId !== requestId) return;
      cleanup();
      if (typeof result.idToken === "string" && result.idToken) resolve(result.idToken);
      else reject(new Error(result.error ?? "Google sign-in was cancelled."));
    }
    window.addEventListener("rk-native-google", receive);
    signal.addEventListener("abort", abort, { once: true });
    const target = new URL(window.location.href);
    target.searchParams.set("rk-native-google", requestId);
    window.location.assign(target);
  });
}

async function completeGoogleSignIn(native: boolean, signal: AbortSignal) {
  const [appSdk, authSdk, session, nativeToken] = await Promise.all([
    import("firebase/app"),
    import("firebase/auth"),
    getSession(),
    native ? requestAndroidGoogleToken(signal) : Promise.resolve(null),
  ]);
  signal.throwIfAborted();
  if (!session.firebase.apiKey) throw new Error("Google sign-in is unavailable.");
  const app = appSdk.getApps().find(({ name }) => name === "rk-mobile") ?? appSdk.initializeApp(session.firebase, "rk-mobile");
  const auth = authSdk.getAuth(app);
  await authSdk.setPersistence(auth, authSdk.inMemoryPersistence);
  signal.throwIfAborted();
  const result = nativeToken
    ? await authSdk.signInWithCredential(auth, authSdk.GoogleAuthProvider.credential(nativeToken))
    : await authSdk.signInWithPopup(auth, new authSdk.GoogleAuthProvider());
  try {
    signal.throwIfAborted();
    const firebaseToken = await result.user.getIdToken();
    signal.throwIfAborted();
    await storeRequest("google", { csrf_token: session.csrf, id_token: firebaseToken });
  } finally {
    void authSdk.signOut(auth).catch(() => undefined);
  }
}

export async function signInWithGoogle() {
  const agent = navigator.userAgent;
  const native = agent.includes("ClothingStoreAndroid/2");
  if (!native && agent.includes("; wv")) {
    throw new Error("Update Clothing Store for Google sign-in, or sign in with your password.");
  }

  const controller = new AbortController();
  let timer: ReturnType<typeof setTimeout> | undefined;
  try {
    await Promise.race([
      completeGoogleSignIn(native, controller.signal),
      new Promise<never>((_resolve, reject) => {
        timer = setTimeout(() => {
          const error = new Error("Google sign-in timed out. Please try again.");
          controller.abort(error);
          reject(error);
        }, 135_000);
      }),
    ]);
  } finally {
    clearTimeout(timer);
    controller.abort();
  }
}

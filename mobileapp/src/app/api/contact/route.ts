import { storeUrl } from "@/lib/store-backend";
import { STORE_REQUEST_TIMEOUT_MS } from "@/lib/constants";

type ContactInput = {
  name?: unknown;
  email?: unknown;
  phone?: unknown;
  orderId?: unknown;
  subject?: unknown;
  message?: unknown;
};

function text(value: unknown) {
  return typeof value === "string" ? value.trim() : "";
}

function jsonError(message: string, status: number) {
  return Response.json({ success: false, message }, { status });
}

export async function POST(request: Request) {
  const origin = request.headers.get("origin");
  const host = request.headers.get("host");
  const parsedOrigin = origin !== null && URL.canParse(origin) ? new URL(origin) : null;
  const allowedOrigin = origin === null || (parsedOrigin?.origin === origin && parsedOrigin.host === host && ["http:", "https:"].includes(parsedOrigin.protocol));
  if (request.headers.get("x-rk-mobile") !== "1" || !allowedOrigin) {
    return jsonError("Invalid app request.", 403);
  }

  let input: ContactInput;
  try {
    input = await request.json() as ContactInput;
  } catch {
    return jsonError("Please check the form and try again.", 400);
  }

  const name = text(input.name);
  const email = text(input.email);
  const phone = text(input.phone);
  const orderId = text(input.orderId);
  const subject = text(input.subject);
  const message = text(input.message);

  if (!name || !email || !phone || !subject || !message) {
    return jsonError("Please complete all required fields.", 400);
  }
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    return jsonError("Please enter a valid email address.", 400);
  }
  if (name.length > 150 || email.length > 190 || phone.length > 40 || orderId.length > 100 || subject.length > 190 || message.length > 5000) {
    return jsonError("Some details are too long. Please shorten them and try again.", 400);
  }

  const form = new URLSearchParams({
    contact_submit: "1",
    name,
    email,
    phone,
    subject,
    message: orderId ? `Order ID: ${orderId}\n\n${message}` : message,
  });

  try {
    const response = await fetch(storeUrl("contact.php"), {
      method: "POST",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded;charset=UTF-8",
        "X-Requested-With": "XMLHttpRequest",
      },
      body: form.toString(),
      redirect: "manual",
      cache: "no-store",
      signal: AbortSignal.timeout(STORE_REQUEST_TIMEOUT_MS),
    });
    let result: { success?: unknown; message?: unknown };
    try {
      result = await response.json() as { success?: unknown; message?: unknown };
    } catch {
      return jsonError("We could not send your message. Please try again or contact us by phone.", 502);
    }
    if (!response.ok || result.success !== true) {
      return jsonError(typeof result.message === "string" && result.message.trim() ? result.message : "We could not send your message. Please try again.", response.ok ? 400 : response.status);
    }
    return Response.json({ success: true, message: typeof result.message === "string" ? result.message : "Your message was sent. Our team will get back to you." });
  } catch {
    return jsonError("We could not send your message. Please try again or contact us by phone.", 502);
  }
}

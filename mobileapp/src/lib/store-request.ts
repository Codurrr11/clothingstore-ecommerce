import { appPath } from "@/lib/app-path";
export class StoreError extends Error {
  constructor(message: string, readonly status: number, readonly code?: string) {
    super(message);
  }
}

const STORE_ERROR_MESSAGE = "The store could not complete your request. Please try again.";

export async function storeRequest<T>(path: string, input?: object): Promise<T> {
  const response = await fetch(appPath(`/api/store/${path}`), input === undefined ? undefined : {
    method: "POST",
    headers: { "Content-Type": "application/json", "X-RK-Mobile": "1" },
    body: JSON.stringify(input),
  });
  let result: unknown;
  try {
    result = await response.json();
  } catch {
    throw new StoreError(STORE_ERROR_MESSAGE, response.status);
  }
  const details = result !== null && typeof result === "object" ? result as { success?: unknown; message?: unknown; code?: unknown } : null;
  if (!response.ok || !details || details.success === false) {
    const message = details?.message;
    throw new StoreError(
      typeof message === "string" && message.trim() ? message : STORE_ERROR_MESSAGE,
      response.status,
      typeof details?.code === "string" ? details.code : undefined,
    );
  }
  return result as T;
}

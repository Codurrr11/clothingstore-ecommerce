let sequence = 0;

/**
 * A unique id for client-made records (chat messages, saved addresses).
 * crypto.randomUUID only exists on HTTPS and localhost, so plain-HTTP testing on a phone needs this fallback.
 */
export function createId(): string {
  if (typeof crypto !== "undefined" && typeof crypto.randomUUID === "function") {
    return crypto.randomUUID();
  }
  sequence += 1;
  return `${Date.now().toString(36)}-${sequence.toString(36)}-${Math.random().toString(36).slice(2, 10)}`;
}

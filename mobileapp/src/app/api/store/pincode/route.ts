import { storeUrl } from "@/lib/store-backend";

export async function GET(request: Request) {
  const pin = new URL(request.url).searchParams.get("pin") ?? "";
  if (!/^[1-9][0-9]{5}$/.test(pin)) return Response.json({ message: "Enter a valid 6-digit PIN code." }, { status: 400 });

  const url = storeUrl("pincode-lookup.php");
  url.searchParams.set("pin", pin);
  try {
    const response = await fetch(url, { signal: AbortSignal.timeout(7000), cache: "no-store", redirect: "error" });
    if (response.ok) {
      const location = await response.json();
      if (location?.found === true && typeof location.city === "string" && typeof location.state === "string" && location.city.trim() && location.state.trim()) {
        return Response.json({ city: location.city.trim(), state: location.state.trim() }, {
          headers: { "Cache-Control": "public, max-age=86400" },
        });
      }
      if (location?.invalid === true) return Response.json({ message: "PIN code not found. Check the PIN or enter the city and state manually." }, { status: 404 });
    }
  } catch {
    // Checkout remains usable when the postal lookup is unavailable.
  }
  return Response.json({ message: "PIN lookup is unavailable. Enter the city and state manually." }, { status: 502 });
}

import { appPath } from "@/lib/app-path";
import { useEffect, useRef, useState } from "react";
import type { FieldErrors, UseFormRegister } from "react-hook-form";
import { TextField } from "@/components/ui/TextField";
import type { AddressFormValues } from "@/lib/schemas";

type AddressFieldsProps = {
  register: UseFormRegister<AddressFormValues>;
  errors: FieldErrors<AddressFormValues>;
  grouped?: boolean;
  location?: {
    read: () => Pick<AddressFormValues, "city" | "state">;
    write: (field: "city" | "state", value: string) => void;
  };
};

const LOCATION_FIELDS = ["city", "state"] as const;

export function AddressFields({ register, errors, grouped = false, location }: AddressFieldsProps) {
  const [lookupStatus, setLookupStatus] = useState("");
  const request = useRef<AbortController | null>(null);
  const filled = useRef<Partial<Pick<AddressFormValues, "city" | "state">>>({});
  const pinField = register("pincode");

  useEffect(() => () => request.current?.abort(), []);

  async function lookup(pin: string) {
    if (!location) return;
    request.current?.abort();
    const current = location.read();
    for (const field of LOCATION_FIELDS) {
      if (filled.current[field] && current[field] === filled.current[field]) location.write(field, "");
    }
    filled.current = {};
    setLookupStatus("");
    if (!/^[1-9][0-9]{5}$/.test(pin)) return;

    const before = location.read();
    const controller = new AbortController();
    request.current = controller;
    setLookupStatus("Looking up city and state…");
    try {
      const response = await fetch(appPath(`/api/store/pincode?pin=${pin}`), { signal: controller.signal });
      const result = await response.json();
      if (controller.signal.aborted) return;
      if (!response.ok) {
        setLookupStatus(result.message);
        return;
      }
      const latest = location.read();
      for (const field of LOCATION_FIELDS) {
        if (latest[field] !== before[field]) continue;
        location.write(field, result[field]);
        filled.current[field] = result[field];
      }
      setLookupStatus("");
    } catch {
      if (!controller.signal.aborted) setLookupStatus("PIN lookup is unavailable. Enter the city and state manually.");
    }
  }

  return (
    <div className="grid gap-12">
      <fieldset className={grouped ? "grid min-w-0 gap-10" : "grid min-w-0 gap-12"}>
        <legend className={grouped ? "mb-6 text-caption font-semibold text-maroon" : "sr-only"}>Contact</legend>
        <TextField
          label="Full name"
          autoComplete="name"
          placeholder="Priya Sharma"
          error={errors.fullName?.message}
          {...register("fullName")}
        />
        <TextField
          label="Mobile number"
          type="tel"
          inputMode="numeric"
          autoComplete="tel-national"
          placeholder="10-digit mobile number"
          maxLength={10}
          error={errors.phone?.message}
          {...register("phone")}
        />
      </fieldset>
      <fieldset className={grouped ? "grid min-w-0 gap-10" : "grid min-w-0 gap-12"}>
        <legend className={grouped ? "mb-6 text-caption font-semibold text-maroon" : "sr-only"}>Address</legend>
        <TextField
          label="House no., building and street"
          autoComplete="address-line1"
          placeholder="Flat 4B, Lotus Residency, Road No. 12"
          error={errors.line1?.message}
          {...register("line1")}
        />
        <div className={grouped ? "grid grid-cols-2 gap-7" : "grid grid-cols-2 gap-10"}>
          <TextField
            label="PIN code"
            inputMode="numeric"
            autoComplete="postal-code"
            placeholder="500034"
            maxLength={6}
            error={errors.pincode?.message}
            {...pinField}
            onChange={(event) => {
              const pin = event.currentTarget.value.trim();
              void pinField.onChange(event);
              void lookup(pin);
            }}
          />
          <TextField
            label="City"
            autoComplete="address-level2"
            placeholder="Kota"
            error={errors.city?.message}
            {...register("city")}
          />
        </div>
        {location && <p role="status" className={lookupStatus ? "text-caption text-ink-muted" : "sr-only"}>{lookupStatus}</p>}
        <TextField
          label="State"
          autoComplete="address-level1"
          placeholder="Rajasthan"
          error={errors.state?.message}
          {...register("state")}
        />
      </fieldset>
    </div>
  );
}

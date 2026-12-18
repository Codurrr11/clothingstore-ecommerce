import { toast } from "sonner";
import { cn } from "./cn";
import styles from "./app-alert.module.css";

type AlertOptions = {
  title: string;
  text: string;
  confirmButtonText: string;
  confirmRemoval?: boolean;
};

export async function showAppAlert({ title, text, confirmButtonText, confirmRemoval = false }: AlertOptions): Promise<boolean> {
  try {
    const { default: Swal } = await import("sweetalert2");
    if (Swal.isVisible()) return false;
    const result = await Swal.fire({
      icon: confirmRemoval ? "warning" : "error",
      iconHtml: "!",
      titleText: title,
      text,
      confirmButtonText,
      showCancelButton: confirmRemoval,
      cancelButtonText: "Cancel",
      focusCancel: confirmRemoval,
      reverseButtons: confirmRemoval,
      buttonsStyling: false,
      backdrop: "color-mix(in srgb, var(--color-store-plum-ink) 48%, transparent)",
      customClass: {
        container: styles.alertContainer,
        popup: styles.alertPopup,
        icon: styles.alertIcon,
        title: styles.alertTitle,
        htmlContainer: styles.alertText,
        actions: styles.alertActions,
        confirmButton: styles.alertButton,
        cancelButton: cn(styles.alertButton, styles.alertCancel),
      },
      heightAuto: false,
      returnFocus: confirmRemoval,
    });
    return result.isConfirmed;
  } catch {
    if (confirmRemoval) toast.error("Couldn’t open the confirmation. Please try again.");
    return false;
  }
}

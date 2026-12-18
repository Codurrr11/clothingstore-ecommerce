import { AppErrorPage } from "@/components/shared/AppErrorPage";

export default function NotFound() {
  return <AppErrorPage code={404} title="Page not found" message="Return home to find your next saree." />;
}

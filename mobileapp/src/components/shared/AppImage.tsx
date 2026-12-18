import Image, { type ImageProps } from "next/image";
import { appPath } from "@/lib/app-path";

export default function AppImage({ src, ...props }: ImageProps) {
  return <Image {...props} src={typeof src === "string" ? appPath(src) : src} />;
}

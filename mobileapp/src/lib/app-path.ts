export function appPath(path: string): string {
  const base = process.env.NEXT_PUBLIC_RK_BASE_PATH ?? "";
  return path.startsWith("/") && !path.startsWith("//") && path !== base && !path.startsWith(`${base}/`)
    ? `${base}${path}`
    : path;
}

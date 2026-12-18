import type { NextConfig } from "next";

const basePath = process.env.NEXT_PUBLIC_RK_BASE_PATH ?? "";

const nextConfig: NextConfig = {
  basePath,
  devIndicators: false,
  // Lets phones on the local network load dev scripts when testing via the machine's LAN IP.
  allowedDevOrigins: ["192.168.31.214", "192.168.*.*"],
  images: {
    localPatterns: [
      { pathname: `${basePath}/api/store/media` },
      { pathname: "/**", search: "" },
    ],
  },
};

export default nextConfig;

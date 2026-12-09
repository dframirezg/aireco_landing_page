import type { NextConfig } from "next";

const isStaticExport = process.env.GITHUB_PAGES === "true" || process.env.CPANEL_EXPORT === "true";

const nextConfig: NextConfig = {
  // GitHub Pages only serves static files. Keep the normal Vinext/Worker
  // output for local development and Sites, and export HTML only in its CI job.
  ...(isStaticExport
    ? {
        output: "export",
        images: { unoptimized: true },
      }
    : {}),
};

export default nextConfig;

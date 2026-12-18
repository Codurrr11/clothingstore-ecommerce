import { type NextRequest, NextResponse } from "next/server";
import { ONBOARDED_COOKIE, ONE_YEAR_SECONDS, ROUTES } from "@/lib/constants";
import { appPath } from "@/lib/app-path";

/** First-time visitors see onboarding once; everyone after that lands on Home. */
export function proxy(request: NextRequest): NextResponse {
  const isOnboarding = request.nextUrl.pathname === ROUTES.onboarding;

  if (!isOnboarding && !request.cookies.has(ONBOARDED_COOKIE)) {
    return NextResponse.redirect(new URL(appPath(ROUTES.onboarding), request.url));
  }

  const response = NextResponse.next();
  if (isOnboarding) {
    response.cookies.set(ONBOARDED_COOKIE, "1", { maxAge: ONE_YEAR_SECONDS, path: "/" });
  }
  return response;
}

export const config = {
  matcher: ["/", "/onboarding"],
};

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sanctum's EnsureFrontendRequestsAreStateful decides "is this a browser
 * request" by looking at Referer/Origin. A browser navigating via the
 * address bar sends neither → the stateful path is skipped → session
 * middleware never runs → auth:sanctum 401s → user is bounced to /login
 * even though a valid session cookie is sitting in the jar.
 *
 * This middleware plugs that hole: if the request looks like a first-party
 * browser navigation (Accept: text/html, same host as the app, and no
 * Referer/Origin), synthesize a same-origin Referer so Sanctum treats it
 * as stateful. Machine API clients (Accept: application/json) never hit
 * this path because their Accept header rules them out.
 *
 * Registered prepended to the `api` middleware group in bootstrap/app.php.
 */
class AcceptDirectBrowserNavigation
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->looksLikeDirectBrowserNavigation($request)) {
            $request->headers->set('referer', $request->getSchemeAndHttpHost().'/');
        }

        return $next($request);
    }

    private function looksLikeDirectBrowserNavigation(Request $request): bool
    {
        if ($request->headers->get('referer') || $request->headers->get('origin')) {
            return false;
        }

        $accept = (string) $request->headers->get('accept', '');
        if (! str_contains($accept, 'text/html')) {
            return false;
        }

        // Never auto-statefulize requests that explicitly present a bearer
        // token — those are API clients.
        if ($request->bearerToken()) {
            return false;
        }

        return true;
    }
}

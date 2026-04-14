<?php

namespace Modules\I18n\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\I18n\Models\Translation;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the active locale per FR-I18N-004 / FR-I18N-005.
 *
 * Resolution order:
 *   1. URL prefix  (/en/xxx  or  /zh-TW/xxx)
 *   2. Cookie      (locale=en)
 *   3. Accept-Language header
 *   4. Application default (Translation::DEFAULT_LOCALE)
 *
 * Unsupported locales at any step are silently skipped.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->resolveFromUrlPrefix($request)
            ?? $this->resolveFromCookie($request)
            ?? $this->resolveFromAcceptLanguage($request)
            ?? Translation::DEFAULT_LOCALE;

        app()->setLocale($locale);

        return $next($request);
    }

    /** Extract locale from the first path segment, e.g. /en/about → 'en'. */
    private function resolveFromUrlPrefix(Request $request): ?string
    {
        $segment = $request->segment(1);

        return $this->validate($segment);
    }

    private function resolveFromCookie(Request $request): ?string
    {
        return $this->validate($request->cookie('locale'));
    }

    /**
     * Parse the Accept-Language header and pick the first supported locale.
     * Handles tags like "zh-TW,zh;q=0.9,en;q=0.8".
     */
    private function resolveFromAcceptLanguage(Request $request): ?string
    {
        $header = $request->header('Accept-Language', '');

        foreach (explode(',', $header) as $part) {
            $tag = trim(explode(';', $part)[0]);
            if ($resolved = $this->validate($tag)) {
                return $resolved;
            }
        }

        return null;
    }

    /** Return the locale string when it is supported, null otherwise. */
    private function validate(?string $locale): ?string
    {
        if ($locale === null) {
            return null;
        }

        return in_array($locale, Translation::SUPPORTED_LOCALES, true) ? $locale : null;
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 瀏覽器打 /admin/orders 期望看 UI，不是 JSON。
 * 這個 middleware 在 api group 裡跑：
 *   - Accept: application/json → 放行（API client 拿 JSON）
 *   - Accept: text/html（瀏覽器）→ 302 到 /admin/panel/{resource}
 *
 * 只攔截有對應 /admin/panel/* Inertia 頁的路徑。
 */
class RedirectAdminBrowserToPanel
{
    private const PANEL_RESOURCES = [
        'orders', 'products', 'posts', 'bookings', 'services', 'providers',
        'settings', 'users', 'files', 'seo', 'workflows', 'notifications',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        // 只攔截 GET（不影響 POST/PUT/DELETE API 呼叫）
        if ($request->method() !== 'GET') {
            return $next($request);
        }

        // API client 明確要 JSON → 放行
        if ($request->wantsJson() || $request->expectsJson()) {
            return $next($request);
        }

        // X-Inertia 請求（SPA 內部 navigation）→ 放行
        if ($request->header('X-Inertia')) {
            return $next($request);
        }

        // 檢查 URI 是否匹配 /admin/{knownResource}
        $path = ltrim($request->path(), '/');
        foreach (self::PANEL_RESOURCES as $resource) {
            if ($path === 'admin/'.$resource) {
                return redirect('/admin/panel/'.$resource);
            }
        }

        return $next($request);
    }
}

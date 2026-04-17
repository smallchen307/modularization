<?php

use App\Core\ApiResponse;
use App\Core\DomainException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
        ]);

        // Sanctum SPA auth: when the request comes from a stateful domain
        // (localhost / APP_URL / config/sanctum.php list), the `api` group
        // gets EncryptCookies + StartSession + VerifyCsrf so `auth:sanctum`
        // can resolve the user via the web session instead of requiring an
        // Authorization bearer token.
        //
        // Without this line /admin/* routes (mounted via api group inside
        // each module's service provider) have no session → session login
        // never works → user is forever bounced back to /login.
        $middleware->statefulApi();

        // Direct browser navigations (address-bar typing, bookmarks) send
        // neither Referer nor Origin, so Sanctum's stateful detection
        // returns false and the session is skipped. This prepends a
        // middleware that synthesizes a same-origin Referer for browser
        // HTML requests without bearer tokens, so session auth works
        // whether the user clicks a link or types the URL.
        //
        // Also: /admin/orders in browser → redirect to /admin/panel/orders (UI).
        // API clients (Accept: application/json) pass through to JSON handler.
        $middleware->api(prepend: [
            \App\Http\Middleware\AcceptDirectBrowserNavigation::class,
            \App\Http\Middleware\RedirectAdminBrowserToPanel::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (DomainException $e, $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return ApiResponse::error($e->errorCode, $e->getMessage(), $e->httpStatus);
            }
        });

        $exceptions->render(function (ValidationException $e, $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return ApiResponse::validationError($e->errors(), $e->getMessage());
            }
        });

        $exceptions->render(function (ThrottleRequestsException $e, $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return ApiResponse::error('RATE_LIMITED', '請求過於頻繁，請稍後再試', 429);
            }
        });

        $exceptions->render(function (AuthenticationException $e, $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return ApiResponse::error('UNAUTHORIZED', '需登入', 401);
            }
        });

        $exceptions->render(function (NotFoundHttpException $e, $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return ApiResponse::error('RESOURCE_NOT_FOUND', '資源不存在', 404);
            }
        });

        $exceptions->render(function (HttpExceptionInterface $e, $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                $status = $e->getStatusCode();
                $code = match ($status) {
                    401 => 'UNAUTHORIZED',
                    403 => 'FORBIDDEN',
                    409 => 'CONFLICT',
                    422 => 'VALIDATION_FAILED',
                    429 => 'RATE_LIMITED',
                    default => 'HTTP_ERROR',
                };

                return ApiResponse::error($code, $e->getMessage() ?: 'Error', $status);
            }
        });
    })->create();

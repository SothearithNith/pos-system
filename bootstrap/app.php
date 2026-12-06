<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'abilities' => \Laravel\Sanctum\Http\Middleware\CheckAbilities::class,
            'ability' => \Laravel\Sanctum\Http\Middleware\CheckForAnyAbility::class,
        ]);
        $middleware->web(append: [\App\Http\Middleware\SetLocale::class]);
        // Prevent Laravel from redirecting API guests to a missing login route
        $middleware->redirectGuestsTo(
            fn(Request $request) => $request->is('api/*') ? null : '/login'
        );
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn(Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // One place that builds every error body: { status, message, ...extra }
        $error = fn(int $status, string $message, array $extra = []) => response()->json(
            array_merge(['status' => $status, 'message' => $message], $extra),
            $status
        );

        // 403: missing permission or role
        $exceptions->render(function (UnauthorizedException $e, Request $request) use ($error) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return $error(403, 'You do not have permission to perform this action.', [
                    'required' => $e->getRequiredPermissions(),   // remove this line to hide permission names
                ]);
            }
        });

        // 401: not logged in or token expired
        $exceptions->render(function (AuthenticationException $e, Request $request) use ($error) {
            if ($request->is('api/*')) {
                $token = $request->bearerToken();

                if ($token && str_contains($token, '|')) {
                    [$tokenId] = explode('|', $token, 2);

                    $accessToken = PersonalAccessToken::find($tokenId);

                    if ($accessToken && $accessToken->expires_at && $accessToken->expires_at->isPast()) {
                        return $error(401, 'Your access token has expired. Please refresh your token.');
                    }
                }

                return $error(401, 'Unauthenticated. Please login or refresh your token.');
            }
        });

        // 422: validation errors (keeps the same "errors" object)
        $exceptions->render(function (ValidationException $e, Request $request) use ($error) {
            if ($request->is('api/*')) {
                return $error(422, $e->getMessage(), ['errors' => $e->errors()]);
            }
        });

        // 404: missing model
        $exceptions->render(function (ModelNotFoundException $e, Request $request) use ($error) {
            if ($request->is('api/*')) {
                return $error(404, 'Resource not found.');
            }
        });

        // 404: missing route
        $exceptions->render(function (NotFoundHttpException $e, Request $request) use ($error) {
            if ($request->is('api/*')) {
                return $error(404, 'Route or resource not found.');
            }
        });

        // Any other HTTP error (405 method not allowed, 429 too many requests, abort(403, '...'))
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($error) {
            if ($request->is('api/*')) {
                $status = $e->getStatusCode();

                return $error($status, $e->getMessage() ?: (\Illuminate\Http\Response::$statusTexts[$status] ?? 'Error'));
            }
        });
    })
    ->create();

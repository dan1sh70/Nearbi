<?php

use App\Http\Middleware\EnsureShopVerified;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\TrackUtmVisits;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            TrackUtmVisits::class,
        ]);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'shop.verified' => EnsureShopVerified::class,
        ]);

        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('shopkeeper*')
            ? route('shopkeeper.login')
            : route('admin.login'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(function (Request $request, Throwable $e) {
            return $request->is('api/*') || $request->expectsJson();
        });

        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.validation_failed'),
                    'errors' => $e->errors(),
                ], $e->status);
            }
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.session_expired'),
                    'errors' => (object) [],
                ], 401);
            }
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                $status = $e->getStatusCode();
                $message = match ($status) {
                    401, 419 => __('messages.session_expired'),
                    403 => $e->getMessage() ?: __('messages.forbidden'),
                    404 => __('messages.not_found'),
                    429 => __('messages.too_many_requests'),
                    default => $status >= 500 ? __('messages.server_error') : ($e->getMessage() ?: __('messages.server_error')),
                };

                $payload = [
                    'success' => false,
                    'message' => $message,
                    'errors' => (object) [],
                ];

                if ($status >= 500) {
                    $ref = 'ERR-' . strtoupper(\Illuminate\Support\Str::random(8));
                    \Illuminate\Support\Facades\Log::error('HTTP 5xx exception', [
                        'reference' => $ref,
                        'status' => $status,
                        'exception' => $e->getMessage(),
                    ]);
                    $payload['reference'] = $ref;
                }

                return response()->json($payload, $status);
            }
        });

        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                $ref = 'ERR-' . strtoupper(\Illuminate\Support\Str::random(8));
                \Illuminate\Support\Facades\Log::error('Unhandled server exception', [
                    'reference' => $ref,
                    'exception' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => __('messages.server_error'),
                    'reference' => $ref,
                ], 500);
            }
        });
    })->create();
